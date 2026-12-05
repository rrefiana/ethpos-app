<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\StockCard;
use App\Models\StockTransfer;
use App\Models\Store;
use App\Models\StoreStock;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockTransferController extends Controller
{
    /**
     * Menampilkan produk dan satuan yang dapat diminta staf cabang dari Gudang Utama.
     */
    public function requestCreate(): View
    {
        $staff = request()->user();
        abort_unless($staff->isStoreStaff() && $staff->store?->type === 'branch', 403);

        $warehouse = $this->centralWarehouse();
        $products = Product::with('units')->orderBy('name')->get();

        return view('stock-transfers.request', compact('warehouse', 'products'));
    }

    /**
     * Menyimpan permintaan stok tanpa mengubah saldo aktif di kedua lokasi.
     */
    public function request(Request $request): RedirectResponse
    {
        $staff = $request->user();
        abort_unless($staff->isStoreStaff() && $staff->store?->type === 'branch', 403);

        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'product_unit_id' => ['required', 'integer', 'exists:product_units,id'],
            'qty' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'request_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $unit = ProductUnit::query()
            ->where('product_id', $data['product_id'])
            ->find($data['product_unit_id']);

        if (! $unit || $unit->conversion_value < 1) {
            throw ValidationException::withMessages([
                'product_unit_id' => 'Satuan tidak valid untuk produk yang dipilih.',
            ]);
        }

        $qty = (int) $data['qty'];
        if ($qty > intdiv(2147483647, $unit->conversion_value)) {
            throw ValidationException::withMessages([
                'qty' => 'Jumlah melebihi batas stok yang dapat dicatat.',
            ]);
        }

        StockTransfer::create([
            'transfer_code' => 'REQ-'.Str::upper((string) Str::uuid()),
            'from_store_id' => $this->centralWarehouse()->id,
            'to_store_id' => $staff->store_id,
            'product_id' => $data['product_id'],
            'product_unit_id' => $unit->id,
            'user_id' => $staff->id,
            'qty' => $qty,
            'total_pcs' => $qty * $unit->conversion_value,
            'transfer_date' => today(),
            'status' => 'pending',
            'request_notes' => $data['request_notes'] ?? null,
        ]);

        return redirect()
            ->route('stock-transfers.receiving')
            ->with('status', 'Permintaan stok berhasil dikirim dan menunggu persetujuan manager.');
    }

    /**
     * Menampilkan permintaan tertunda sesuai cakupan toko manager.
     */
    public function approvals(): View
    {
        $user = request()->user();
        $requests = StockTransfer::with(['fromStore', 'toStore', 'product', 'productUnit', 'requester'])
            ->where('status', 'pending')
            ->when(
                $user->isManager() && $user->store_id !== null,
                fn ($query) => $query->where(function ($query) use ($user): void {
                    $query->where('from_store_id', $user->store_id)
                        ->orWhere('to_store_id', $user->store_id);
                })
            )
            ->orderBy('transfer_date')
            ->orderBy('id')
            ->paginate(20);

        return view('stock-transfers.approvals', compact('requests'));
    }

    /**
     * Menyetujui permintaan dan memindahkan jumlah secara atomik dari stok aktif ke stok dalam perjalanan.
     */
    public function approve(Request $request, StockTransfer $stockTransfer): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'approval_notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $this->authorizeDecision($user, $stockTransfer);

        DB::transaction(function () use ($data, $stockTransfer, $user): void {
            $transfer = StockTransfer::query()->lockForUpdate()->findOrFail($stockTransfer->id);

            if ($transfer->status !== 'pending') {
                abort(409, 'Permintaan ini sudah diproses.');
            }

            // Approval sudah dibatasi ke transfer terkait; ambil saldo sumber berdasarkan ID lokasi transfer.
            $stock = StoreStock::withoutGlobalScope('user_store')
                ->where('store_id', $transfer->from_store_id)
                ->where('product_id', $transfer->product_id)
                ->lockForUpdate()
                ->first();

            if (! $stock || $stock->stock_qty < $transfer->total_pcs) {
                throw ValidationException::withMessages([
                    'stock' => 'Stok Gudang Utama tidak mencukupi untuk menyetujui permintaan ini.',
                ]);
            }

            $stock->decrement('stock_qty', $transfer->total_pcs);
            $balance = (int) $stock->fresh()->stock_qty;

            $transfer->update([
                'status' => 'shipped',
                'approved_by' => $user->id,
                'approved_at' => now(),
                'approval_notes' => $data['approval_notes'] ?? null,
            ]);

            StockCard::create([
                'store_id' => $transfer->from_store_id,
                'product_id' => $transfer->product_id,
                'reference_type' => 'transfer_out',
                'reference_code' => $transfer->transfer_code,
                'qty_out' => $transfer->total_pcs,
                'balance_pcs' => $balance,
                'description' => 'Mutasi disetujui manager dan dikirim ke '.$transfer->toStore->name.'.',
            ]);
        });

        return redirect()
            ->route('stock-transfers.approvals')
            ->with('status', 'Permintaan disetujui; stok gudang berkurang dan barang tercatat dalam perjalanan.');
    }

    /**
     * Menolak permintaan tertunda tanpa mengubah saldo stok.
     */
    public function reject(Request $request, StockTransfer $stockTransfer): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'approval_notes' => ['required', 'string', 'min:3', 'max:2000'],
        ]);
        $this->authorizeDecision($user, $stockTransfer);

        DB::transaction(function () use ($data, $stockTransfer, $user): void {
            $transfer = StockTransfer::query()->lockForUpdate()->findOrFail($stockTransfer->id);

            if ($transfer->status !== 'pending') {
                abort(409, 'Permintaan ini sudah diproses.');
            }

            $transfer->update([
                'status' => 'rejected',
                'approved_by' => $user->id,
                'approved_at' => now(),
                'approval_notes' => $data['approval_notes'],
            ]);
        });

        return redirect()
            ->route('stock-transfers.approvals')
            ->with('status', 'Permintaan mutasi ditolak.');
    }

    /**
     * Menampilkan mutasi untuk toko pengguna, termasuk riwayat penerimaannya.
     */
    public function receiving(): View
    {
        $user = request()->user();
        $transfers = StockTransfer::with(['fromStore', 'toStore', 'product', 'productUnit'])
            ->when(! $user->isAdmin() && ! ($user->isManager() && $user->store_id === null),
                fn ($query) => $query->where('to_store_id', $user->store_id))
            ->whereIn('status', ['pending', 'shipped', 'received', 'rejected'])
            ->orderByDesc('transfer_date')
            ->orderByDesc('id')
            ->paginate(20);

        return view('stock-transfers.receiving', compact('transfers'));
    }

    /**
     * Menampilkan dokumen transfer yang dapat dicetak oleh pihak terkait.
     */
    public function document(Request $request, StockTransfer $stockTransfer): View
    {
        $user = $request->user();

        if ($user->isStoreStaff()
            && ($user->store?->type !== 'branch' || $stockTransfer->to_store_id !== $user->store_id)) {
            abort(404);
        }

        $stockTransfer->load([
            'fromStore',
            'toStore',
            'product',
            'productUnit',
            'requester',
            'approver',
            'receiver',
        ]);

        return view('stock-transfers.document', compact('stockTransfer'));
    }

    /**
     * Mencatat penerimaan fisik dan menambahkan hanya jumlah terkonfirmasi ke stok cabang.
     */
    public function receive(Request $request, StockTransfer $stockTransfer): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'received_pcs' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'receiving_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! $user->isStoreStaff()
            || $user->store?->type !== 'branch'
            || $stockTransfer->to_store_id !== $user->store_id) {
            abort(404);
        }

        DB::transaction(function () use ($data, $stockTransfer, $user): void {
            $transfer = StockTransfer::query()->lockForUpdate()->findOrFail($stockTransfer->id);

            if ($transfer->status !== 'shipped') {
                abort(409, 'Mutasi belum disetujui atau sudah diterima.');
            }

            $receivedPcs = (int) $data['received_pcs'];
            $hasDiscrepancy = $receivedPcs !== $transfer->total_pcs;

            if ($hasDiscrepancy && blank($data['receiving_notes'] ?? null)) {
                throw ValidationException::withMessages([
                    'receiving_notes' => 'Catatan wajib diisi jika jumlah diterima berbeda dari jumlah kirim.',
                ]);
            }

            $stock = StoreStock::withoutGlobalScope('user_store')->firstOrCreate(
                [
                    'store_id' => $transfer->to_store_id,
                    'product_id' => $transfer->product_id,
                ],
                ['stock_qty' => 0]
            );
            $stock = StoreStock::withoutGlobalScope('user_store')
                ->whereKey($stock->id)
                ->lockForUpdate()
                ->firstOrFail();
            if ((int) $stock->stock_qty > 2147483647 - $receivedPcs) {
                throw ValidationException::withMessages([
                    'received_pcs' => 'Jumlah penerimaan melebihi batas saldo stok yang dapat disimpan.',
                ]);
            }

            $balance = (int) $stock->stock_qty + $receivedPcs;
            $stock->update(['stock_qty' => $balance]);

            $transfer->update([
                'status' => 'received',
                'received_pcs' => $receivedPcs,
                'received_by' => $user->id,
                'received_at' => now(),
                'receiving_notes' => $data['receiving_notes'] ?? null,
            ]);

            StockCard::create([
                'store_id' => $transfer->to_store_id,
                'product_id' => $transfer->product_id,
                'reference_type' => 'transfer_in',
                'reference_code' => $transfer->transfer_code,
                'qty_in' => $receivedPcs,
                'balance_pcs' => $balance,
                'description' => $data['receiving_notes'] ?? 'Penerimaan mutasi sesuai jumlah kirim.',
            ]);
        });

        return redirect()
            ->route('stock-transfers.receiving')
            ->with('status', 'Penerimaan mutasi berhasil dicatat.');
    }

    /**
     * Mengambil Gudang Utama yang dikonfigurasi atau gagal jika belum tersedia.
     */
    private function centralWarehouse(): Store
    {
        return Store::query()->where('type', 'warehouse')->orderBy('id')->firstOrFail();
    }

    /**
     * Membatasi manager cabang agar hanya menyetujui mutasi dari toko sumber yang menjadi kewenangannya.
     */
    private function authorizeDecision(User $user, StockTransfer $transfer): void
    {
        if ($user->isManager()
            && $user->store_id !== null
            && $user->store_id !== $transfer->from_store_id
            && $user->store_id !== $transfer->to_store_id) {
            abort(403);
        }
    }
}
