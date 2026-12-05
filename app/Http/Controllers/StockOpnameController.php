<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockCard;
use App\Models\StockOpname;
use App\Models\StoreStock;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockOpnameController extends Controller
{
    /**
     * Menampilkan formulir penghitungan cabang beserta riwayat audit terbaru.
     */
    public function create(): View
    {
        $staff = request()->user();
        abort_unless($staff->isStoreStaff() && $staff->store?->type === 'branch', 403);

        return view('stock-opnames.create', [
            'products' => Product::orderBy('name')->get(),
            'opnames' => StockOpname::with('product')
                ->where('store_id', $staff->store_id)
                ->orderByDesc('id')
                ->paginate(15),
        ]);
    }

    /**
     * Mencatat hitung fisik tanpa menyesuaikan stok sebelum disetujui manager.
     */
    public function store(Request $request): RedirectResponse
    {
        $staff = $request->user();
        abort_unless($staff->isStoreStaff() && $staff->store?->type === 'branch', 403);

        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'physical_qty_pcs' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $stock = StoreStock::query()
            ->where('store_id', $staff->store_id)
            ->where('product_id', $data['product_id'])
            ->first();
        $systemQty = (int) ($stock?->stock_qty ?? 0);
        $physicalQty = (int) $data['physical_qty_pcs'];
        $difference = $physicalQty - $systemQty;

        if ($difference !== 0 && blank($data['notes'] ?? null)) {
            throw ValidationException::withMessages([
                'notes' => 'Catatan wajib diisi jika hasil fisik berbeda dari stok sistem.',
            ]);
        }

        StockOpname::create([
            'store_id' => $staff->store_id,
            'product_id' => $data['product_id'],
            'user_id' => $staff->id,
            'system_qty_pcs' => $systemQty,
            'physical_qty_pcs' => $physicalQty,
            'difference_pcs' => $difference,
            'status' => 'pending',
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()
            ->route('stock-opnames.create')
            ->with('status', 'Hasil stock opname tercatat dan menunggu persetujuan manager.');
    }

    /**
     * Menampilkan pengajuan tertunda sesuai cakupan toko yang diizinkan untuk manager.
     */
    public function approvals(): View
    {
        $opnames = StockOpname::with(['product', 'store', 'requester'])
            ->where('status', 'pending')
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(20);

        return view('stock-opnames.approvals', compact('opnames'));
    }

    /**
     * Menerapkan saldo hasil hitung hanya jika stok belum berubah sejak penghitungan.
     */
    public function approve(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $this->authorizeReview($user, $stockOpname);

        DB::transaction(function () use ($data, $stockOpname, $user): void {
            $opname = StockOpname::query()->lockForUpdate()->findOrFail($stockOpname->id);

            if ($opname->status !== 'pending') {
                abort(409, 'Stock opname ini sudah diproses.');
            }

            $stock = StoreStock::firstOrCreate(
                [
                    'store_id' => $opname->store_id,
                    'product_id' => $opname->product_id,
                ],
                ['stock_qty' => 0]
            );
            $stock = StoreStock::query()->whereKey($stock->id)->lockForUpdate()->firstOrFail();

            if ((int) $stock->stock_qty !== $opname->system_qty_pcs) {
                abort(409, 'Stok berubah setelah penghitungan; lakukan stock opname ulang.');
            }

            $difference = $opname->physical_qty_pcs - $stock->stock_qty;
            $stock->update(['stock_qty' => $opname->physical_qty_pcs]);

            $opname->update([
                'status' => 'approved',
                'approved_by' => $user->id,
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
                'review_notes' => $data['review_notes'] ?? null,
            ]);

            StockCard::create([
                'store_id' => $opname->store_id,
                'product_id' => $opname->product_id,
                'reference_type' => 'stock_opname',
                'reference_code' => 'OPN-'.$opname->id,
                'qty_in' => max($difference, 0),
                'qty_out' => max(-$difference, 0),
                'balance_pcs' => $opname->physical_qty_pcs,
                'description' => $opname->notes ?: 'Penyesuaian hasil stock opname.',
            ]);
        });

        return redirect()
            ->route('stock-opnames.approvals')
            ->with('status', 'Stock opname disetujui dan saldo stok telah disesuaikan.');
    }

    /**
     * Menolak hasil hitung tanpa mengubah jumlah stok aktif.
     */
    public function reject(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'review_notes' => ['required', 'string', 'min:3', 'max:2000'],
        ]);
        $this->authorizeReview($user, $stockOpname);

        DB::transaction(function () use ($data, $stockOpname, $user): void {
            $opname = StockOpname::query()->lockForUpdate()->findOrFail($stockOpname->id);

            if ($opname->status !== 'pending') {
                abort(409, 'Stock opname ini sudah diproses.');
            }

            $opname->update([
                'status' => 'rejected',
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
                'review_notes' => $data['review_notes'],
            ]);
        });

        return redirect()
            ->route('stock-opnames.approvals')
            ->with('status', 'Stock opname ditolak; saldo stok tidak berubah.');
    }

    /**
     * Membatasi manager cabang agar hanya meninjau opname dari toko kewenangannya.
     */
    private function authorizeReview(User $user, StockOpname $opname): void
    {
        if ($user->isManager()
            && $user->store_id !== null
            && $user->store_id !== $opname->store_id) {
            abort(403);
        }
    }
}
