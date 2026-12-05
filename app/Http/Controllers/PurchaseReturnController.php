<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\ProductUnit;
use App\Models\StockCard;
use App\Models\Store;
use App\Models\StoreStock;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseReturnController extends Controller
{
    public function index(): View
    {
        $purchases = Purchase::with([
            'supplier',
            'items.product',
            'items.productUnit',
            'items.returns.store',
        ])
            ->whereHas('store', fn ($query) => $query->where('type', 'warehouse'))
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->paginate(20);

        return view('purchase-returns.index', compact('purchases'));
    }

    /**
     * Menampilkan form retur untuk satu baris invoice yang masih memiliki jumlah dapat diretur.
     */
    public function create(Purchase $purchase, PurchaseItem $purchaseItem): View
    {
        $this->authorizeReturn(request()->user());
        $this->ensureItemBelongsToPurchase($purchase, $purchaseItem);
        abort_unless($purchase->store?->type === 'warehouse', 404);
        $purchaseItem->load(['product', 'productUnit']);
        $stores = Store::query()
            ->whereIn('type', ['warehouse', 'branch'])
            ->orderByRaw("CASE WHEN type = 'warehouse' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();
        $stockByStoreId = StoreStock::query()
            ->where('product_id', $purchaseItem->product_id)
            ->get()
            ->keyBy('store_id');

        return view('purchase-returns.create', [
            'purchase' => $purchase,
            'item' => $purchaseItem,
            'remainingPcs' => $this->remainingReturnPcs($purchaseItem),
            'stores' => $stores,
            'stockByStoreId' => $stockByStoreId,
        ]);
    }

    /**
     * Menyimpan pengajuan retur tanpa mengubah stok sebelum disetujui manager.
     */
    public function store(Request $request, Purchase $purchase, PurchaseItem $purchaseItem): RedirectResponse
    {
        $this->authorizeReturn($request->user());
        $this->ensureItemBelongsToPurchase($purchase, $purchaseItem);
        abort_unless($purchase->store?->type === 'warehouse', 404);
        $data = $request->validate([
            'store_id' => ['required', 'integer', 'exists:stores,id'],
            'qty_returned' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
        ]);
        $store = Store::query()->findOrFail($data['store_id']);
        abort_unless(in_array($store->type, ['warehouse', 'branch'], true), 404);

        DB::transaction(function () use ($data, $purchase, $purchaseItem, $request, $store): void {
            $lockedPurchase = Purchase::query()->lockForUpdate()->findOrFail($purchase->id);
            $lockedItem = $lockedPurchase->items()->lockForUpdate()->findOrFail($purchaseItem->id);
            $qtyPcs = (int) $data['qty_returned'];
            $remainingPcs = $this->remainingReturnPcs($lockedItem);

            if ($qtyPcs > $remainingPcs) {
                throw ValidationException::withMessages([
                    'qty_returned' => "Jumlah retur melebihi sisa pembelian yang dapat diretur ({$remainingPcs} PCS).",
                ]);
            }

            $totalPcs = $qtyPcs;
            $stock = StoreStock::query()
                ->where('store_id', $store->id)
                ->where('product_id', $lockedItem->product_id)
                ->lockForUpdate()
                ->first();
            $pendingPcs = PurchaseReturn::query()
                ->where('store_id', $store->id)
                ->where('product_id', $lockedItem->product_id)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->get(['total_pcs_returned'])
                ->sum('total_pcs_returned');

            if (! $stock || (int) $stock->stock_qty - (int) $pendingPcs < $totalPcs) {
                throw ValidationException::withMessages([
                    'store_id' => 'Stok di '.$store->name.' tidak mencukupi atau sudah diajukan untuk retur lain.',
                ]);
            }

            $pcsUnit = ProductUnit::query()
                ->where('product_id', $lockedItem->product_id)
                ->where('unit_code', 'PCS')
                ->where('conversion_value', 1)
                ->firstOrFail();

            PurchaseReturn::create([
                'purchase_id' => $lockedPurchase->id,
                'store_id' => $store->id,
                'purchase_item_id' => $lockedItem->id,
                'product_id' => $lockedItem->product_id,
                'product_unit_id' => $pcsUnit->id,
                'user_id' => $request->user()->id,
                'qty_returned' => $qtyPcs,
                'total_pcs_returned' => $totalPcs,
                'reason' => $data['reason'],
                'status' => 'pending',
            ]);
        });

        return redirect()
            ->route('goods-receipts.show', $purchase)
            ->with('status', 'Pengajuan retur berhasil dicatat dan menunggu persetujuan manager.');
    }

    public function approvals(): View
    {
        $returns = PurchaseReturn::with([
            'purchase.supplier',
            'purchase.store',
            'store',
            'purchaseItem',
            'product',
            'productUnit',
            'requester',
        ])
            ->where('status', 'pending')
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(20);

        return view('purchase-returns.approvals', compact('returns'));
    }

    public function approve(Request $request, PurchaseReturn $purchaseReturn): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $this->authorizeReview($user, $purchaseReturn);

        DB::transaction(function () use ($data, $purchaseReturn, $user): void {
            $purchase = Purchase::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($purchaseReturn->purchase_id);
            $item = $purchase->items()
                ->withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($purchaseReturn->purchase_item_id);
            $remainingPcs = $this->remainingReturnPcs($item, $purchaseReturn->id, true);
            $return = PurchaseReturn::query()->findOrFail($purchaseReturn->id);

            if ($return->status !== 'pending') {
                abort(409, 'Pengajuan retur ini sudah diproses.');
            }

            if ((int) $return->total_pcs_returned > $remainingPcs) {
                abort(409, 'Jumlah retur sudah melebihi sisa invoice setelah pengajuan lain diproses.');
            }

            $stock = StoreStock::query()
                ->where('store_id', $return->store_id)
                ->where('product_id', $item->product_id)
                ->lockForUpdate()
                ->first();

            if (! $stock || (int) $stock->stock_qty < (int) $return->total_pcs_returned) {
                abort(409, 'Stok lokasi yang dipilih tidak mencukupi untuk menyetujui retur ini.');
            }

            $stock->decrement('stock_qty', $return->total_pcs_returned);
            $balance = (int) $stock->fresh()->stock_qty;
            $return->update([
                'status' => 'approved',
                'approved_by' => $user->id,
                'reviewed_at' => now(),
                'review_notes' => $data['review_notes'] ?? null,
            ]);

            StockCard::create([
                'store_id' => $return->store_id,
                'product_id' => $item->product_id,
                'reference_type' => 'purchase_return',
                'reference_code' => 'RET-'.$return->id,
                'qty_out' => $return->total_pcs_returned,
                'balance_pcs' => $balance,
                'description' => 'Retur ke supplier dari invoice '.$purchase->invoice_number
                    .' di '.$return->store->name.': '.$return->reason,
            ]);
        });

        return redirect()
            ->route('purchase-returns.approvals')
            ->with('status', 'Pengajuan retur disetujui dan stok lokasi yang dipilih diperbarui.');
    }

    public function reject(Request $request, PurchaseReturn $purchaseReturn): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'review_notes' => ['required', 'string', 'min:3', 'max:2000'],
        ]);
        $this->authorizeReview($user, $purchaseReturn);

        DB::transaction(function () use ($data, $purchaseReturn): void {
            $return = PurchaseReturn::query()->lockForUpdate()->findOrFail($purchaseReturn->id);

            if ($return->status !== 'pending') {
                abort(409, 'Pengajuan retur ini sudah diproses.');
            }

            $return->update([
                'status' => 'rejected',
                'reviewed_at' => now(),
                'review_notes' => $data['review_notes'],
            ]);
        });

        return redirect()
            ->route('purchase-returns.approvals')
            ->with('status', 'Pengajuan retur ditolak; stok tidak berubah.');
    }

    /**
     * Menghitung sisa jumlah retur dalam PCS, termasuk retur legacy.
     */
    private function remainingReturnPcs(
        PurchaseItem $purchaseItem,
        ?int $exceptReturnId = null,
        bool $lockForUpdate = false
    ): int
    {
        $returns = PurchaseReturn::withoutGlobalScopes()
            ->where(function ($query) use ($purchaseItem): void {
                $query->where('purchase_item_id', $purchaseItem->id)
                    ->orWhere(function ($legacyQuery) use ($purchaseItem): void {
                        $legacyQuery->whereNull('purchase_item_id')
                            ->where('purchase_id', $purchaseItem->purchase_id)
                            ->where('product_id', $purchaseItem->product_id)
                            ->where('product_unit_id', $purchaseItem->product_unit_id);
                    });
            })
            ->whereIn('status', ['pending', 'approved'])
            ->when($lockForUpdate, fn ($query) => $query->lockForUpdate())
            ->get(['id', 'total_pcs_returned']);

        $returnedPcs = $returns
            ->reject(fn (PurchaseReturn $return) => (int) $return->id === $exceptReturnId)
            ->sum('total_pcs_returned');

        return max(0, (int) $purchaseItem->total_pcs - (int) $returnedPcs);
    }

    /**
     * Memastikan baris invoice terikat pada invoice yang sedang diproses.
     */
    private function ensureItemBelongsToPurchase(Purchase $purchase, PurchaseItem $purchaseItem): void
    {
        abort_unless($purchaseItem->purchase_id === $purchase->id, 404);
    }

    /**
     * Hanya admin yang dapat mencatat retur fisik ke supplier.
     */
    private function authorizeReturn(User $user): void
    {
        abort_unless($user->isAdmin(), 403);
    }

    private function authorizeReview(User $user, PurchaseReturn $purchaseReturn): void
    {
        abort_unless($user->isManager(), 403);

        if ($user->store_id !== null
            && (int) $user->store_id !== (int) $purchaseReturn->store_id) {
            abort(403);
        }
    }
}
