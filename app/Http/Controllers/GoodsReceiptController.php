<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\StockCard;
use App\Models\Store;
use App\Models\StoreStock;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GoodsReceiptController extends Controller
{
    /**
     * Menampilkan formulir penerimaan pembelian untuk Gudang Utama.
     */
    public function create(): View
    {
        $this->authorizeWarehouseReceipt(request()->user());

        return view('goods-receipts.create', [
            'warehouse' => $this->centralWarehouse(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'products' => Product::with('units')->orderBy('name')->get(),
        ]);
    }

    /**
     * Menampilkan form edit untuk invoice yang belum pernah diretur.
     */
    public function edit(Purchase $purchase): View
    {
        $this->authorizeWarehouseReceipt(request()->user());
        $this->ensureWarehousePurchase($purchase);

        if ($purchase->returns()->whereIn('status', ['pending', 'approved'])->exists()) {
            abort(409, 'Invoice dengan retur tidak dapat diubah.');
        }

        $purchase->load('items');

        return view('goods-receipts.create', [
            'warehouse' => $this->centralWarehouse(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'products' => Product::with('units')->orderBy('name')->get(),
            'purchase' => $purchase,
        ]);
    }

    /**
     * Menyimpan penerimaan supplier dan menambah stok gudang secara atomik.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeWarehouseReceipt($user);

        $data = $request->validate([
            'invoice_number' => ['required', 'string', 'max:100', 'unique:purchases,invoice_number'],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.product_unit_id' => ['required', 'integer', 'exists:product_units,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'items.*.price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
        ]);

        $items = [];
        $totalAmount = 0;
        foreach ($data['items'] as $index => $line) {
            $unit = ProductUnit::query()
                ->where('product_id', $line['product_id'])
                ->find($line['product_unit_id']);

            if (! $unit || $unit->conversion_value < 1) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_unit_id" => 'Satuan tidak valid untuk produk yang dipilih.',
                ]);
            }

            $qty = (int) $line['qty'];
            if ($qty > intdiv(2147483647, $unit->conversion_value)) {
                throw ValidationException::withMessages([
                    "items.{$index}.qty" => 'Jumlah melebihi batas stok yang dapat dicatat.',
                ]);
            }

            $price = round((float) $line['price'], 2);
            $subtotal = round($qty * $price, 2);
            $totalAmount += $subtotal;
            $items[] = [
                'product_id' => (int) $line['product_id'],
                'unit' => $unit,
                'qty' => $qty,
                'total_pcs' => $qty * $unit->conversion_value,
                'price' => $price,
                'subtotal' => $subtotal,
            ];
        }

        if ($totalAmount > 999999999999.99) {
            throw ValidationException::withMessages([
                'items' => 'Total penerimaan melebihi batas nilai yang dapat disimpan.',
            ]);
        }

        $warehouse = $this->centralWarehouse();
        DB::transaction(function () use ($data, $items, $totalAmount, $warehouse, $user): void {
            $purchase = Purchase::create([
                'invoice_number' => trim($data['invoice_number']),
                'store_id' => $warehouse->id,
                'supplier_id' => $data['supplier_id'],
                'user_id' => $user->id,
                'purchase_date' => $data['purchase_date'],
                'total_amount' => $totalAmount,
            ]);

            foreach ($items as $line) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $line['product_id'],
                    'product_unit_id' => $line['unit']->id,
                    'qty' => $line['qty'],
                    'multiplier' => $line['unit']->conversion_value,
                    'total_pcs' => $line['total_pcs'],
                    'price' => $line['price'],
                    'subtotal' => $line['subtotal'],
                ]);

                $stock = StoreStock::firstOrCreate(
                    [
                        'store_id' => $warehouse->id,
                        'product_id' => $line['product_id'],
                    ],
                    ['stock_qty' => 0]
                );
                $stock = StoreStock::query()->whereKey($stock->id)->lockForUpdate()->firstOrFail();
                if ((int) $stock->stock_qty > 2147483647 - $line['total_pcs']) {
                    throw ValidationException::withMessages([
                        'items' => 'Jumlah penerimaan melebihi batas saldo stok yang dapat disimpan.',
                    ]);
                }

                $balance = (int) $stock->stock_qty + $line['total_pcs'];
                $stock->update(['stock_qty' => $balance]);

                StockCard::create([
                    'store_id' => $warehouse->id,
                    'product_id' => $line['product_id'],
                    'reference_type' => 'purchase_in',
                    'reference_code' => $purchase->invoice_number,
                    'qty_in' => $line['total_pcs'],
                    'balance_pcs' => $balance,
                    'description' => 'Penerimaan supplier '.$purchase->invoice_number.' di Gudang Utama.',
                ]);

                Product::whereKey($line['product_id'])->update([
                    'purchase_price' => round($line['price'] / $line['unit']->conversion_value, 2),
                ]);
                ProductUnit::whereKey($line['unit']->id)->update([
                    'last_purchase_price' => $line['price'],
                ]);
            }
        });

        return redirect()
            ->route('goods-receipts.create')
            ->with('status', 'Penerimaan supplier berhasil dicatat ke stok Gudang Utama.');
    }

    /**
     * Memperbarui invoice dan menyesuaikan saldo serta kartu stok dengan nilai selisih.
     */
    public function update(Request $request, Purchase $purchase): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeWarehouseReceipt($user);
        $data = $this->validateReceipt($request, $purchase);
        $data['edit_reason'] = $request->validate([
            'edit_reason' => ['required', 'string', 'min:3', 'max:2000'],
        ])['edit_reason'];
        $items = $this->prepareReceiptItems($data['items']);
        $totalAmount = array_sum(array_column($items, 'subtotal'));

        if ($totalAmount > 999999999999.99) {
            throw ValidationException::withMessages([
                'items' => 'Total penerimaan melebihi batas nilai yang dapat disimpan.',
            ]);
        }

        DB::transaction(function () use ($data, $items, $totalAmount, $purchase, $user): void {
            $lockedPurchase = Purchase::query()->lockForUpdate()->findOrFail($purchase->id);
            $this->ensureWarehousePurchase($lockedPurchase);
            if ($lockedPurchase->returns()->whereIn('status', ['pending', 'approved'])->exists()) {
                abort(409, 'Invoice dengan retur tidak dapat diubah.');
            }

            $oldItems = $lockedPurchase->items()->lockForUpdate()->get();
            $beforeData = [
                'invoice_number' => $lockedPurchase->invoice_number,
                'supplier_id' => $lockedPurchase->supplier_id,
                'purchase_date' => $lockedPurchase->purchase_date->toDateString(),
                'total_amount' => (string) $lockedPurchase->total_amount,
                'items' => $oldItems->map(fn (PurchaseItem $item) => [
                    'product_id' => $item->product_id,
                    'product_unit_id' => $item->product_unit_id,
                    'qty' => $item->qty,
                    'multiplier' => $item->multiplier,
                    'total_pcs' => $item->total_pcs,
                    'price' => (string) $item->price,
                    'subtotal' => (string) $item->subtotal,
                ])->all(),
            ];
            $oldTotals = $oldItems->groupBy('product_id')
                ->map(fn ($rows) => $rows->sum('total_pcs'));
            $newTotals = collect($items)->groupBy('product_id')
                ->map(fn ($rows) => collect($rows)->sum('total_pcs'));

            $lockedPurchase->update([
                'invoice_number' => trim($data['invoice_number']),
                'supplier_id' => $data['supplier_id'],
                'purchase_date' => $data['purchase_date'],
                'total_amount' => $totalAmount,
                'user_id' => $user->id,
            ]);

            foreach ($oldTotals->keys()->merge($newTotals->keys())->unique() as $productId) {
                $delta = (int) $newTotals->get($productId, 0) - (int) $oldTotals->get($productId, 0);
                if ($delta === 0) {
                    continue;
                }

                $stock = StoreStock::query()
                    ->where('store_id', $lockedPurchase->store_id)
                    ->where('product_id', $productId)
                    ->lockForUpdate()
                    ->first();

                if (! $stock && $delta > 0) {
                    $stock = StoreStock::create([
                        'store_id' => $lockedPurchase->store_id,
                        'product_id' => $productId,
                        'stock_qty' => 0,
                    ]);
                }

                if (! $stock || (int) $stock->stock_qty < abs(min($delta, 0))) {
                    throw ValidationException::withMessages([
                        'items' => 'Invoice tidak dapat dikurangi karena stok terkait sudah keluar dari Gudang Utama.',
                    ]);
                }

                if ($delta > 0 && (int) $stock->stock_qty > 2147483647 - $delta) {
                    throw ValidationException::withMessages([
                        'items' => 'Perubahan invoice melebihi batas saldo stok yang dapat disimpan.',
                    ]);
                }

                $balance = (int) $stock->stock_qty + $delta;
                $stock->update(['stock_qty' => $balance]);
                StockCard::create([
                    'store_id' => $lockedPurchase->store_id,
                    'product_id' => $productId,
                    'reference_type' => 'purchase_edit',
                    'reference_code' => 'EDIT-'.$lockedPurchase->invoice_number.'-'.$lockedPurchase->id.'-'.now()->format('YmdHis'),
                    'qty_in' => max($delta, 0),
                    'qty_out' => max(-$delta, 0),
                    'balance_pcs' => $balance,
                    'description' => 'Penyesuaian perubahan invoice '.$lockedPurchase->invoice_number.' oleh '.$user->name.'.',
                ]);
            }

            $lockedPurchase->items()->delete();
            foreach ($items as $line) {
                $lockedPurchase->items()->create([
                    'product_id' => $line['product_id'],
                    'product_unit_id' => $line['unit']->id,
                    'qty' => $line['qty'],
                    'multiplier' => $line['unit']->conversion_value,
                    'total_pcs' => $line['total_pcs'],
                    'price' => $line['price'],
                    'subtotal' => $line['subtotal'],
                ]);

                Product::whereKey($line['product_id'])->update([
                    'purchase_price' => round($line['price'] / $line['unit']->conversion_value, 2),
                ]);
                ProductUnit::whereKey($line['unit']->id)->update([
                    'last_purchase_price' => $line['price'],
                ]);
            }

            $lockedPurchase->revisions()->create([
                'user_id' => $user->id,
                'edit_reason' => $data['edit_reason'],
                'before_data' => $beforeData,
                'after_data' => [
                    'invoice_number' => $lockedPurchase->invoice_number,
                    'supplier_id' => $lockedPurchase->supplier_id,
                    'purchase_date' => $lockedPurchase->purchase_date->toDateString(),
                    'total_amount' => (string) $lockedPurchase->total_amount,
                    'items' => collect($items)->map(fn (array $line) => [
                        'product_id' => $line['product_id'],
                        'product_unit_id' => $line['unit']->id,
                        'qty' => $line['qty'],
                        'multiplier' => $line['unit']->conversion_value,
                        'total_pcs' => $line['total_pcs'],
                        'price' => $line['price'],
                        'subtotal' => $line['subtotal'],
                    ])->all(),
                ],
            ]);
        });

        return redirect()
            ->route('goods-receipts.show', $purchase)
            ->with('status', 'Invoice diperbarui dan saldo Gudang Utama disesuaikan.');
    }

    /**
     * Menampilkan invoice penerimaan untuk audit admin dan manager.
     */
    public function show(Purchase $purchase): View
    {
        $this->authorizeDocumentView(request()->user());

        $purchase->load([
            'supplier',
            'store',
            'recorder',
            'items.product',
            'items.productUnit',
            'items.returns.store',
            'items.returns.approver',
            'revisions.editor',
        ]);

        return view('goods-receipts.show', [
            'purchase' => $purchase,
            'canEdit' => ! $purchase->returns()->whereIn('status', ['pending', 'approved'])->exists(),
        ]);
    }

    /**
     * Membatasi pencatatan penerimaan supplier hanya kepada admin.
     */
    private function authorizeWarehouseReceipt(User $user): void
    {
        abort_unless(
            $user->isAdmin(),
            403
        );
    }

    /**
     * Memvalidasi nomor dokumen, supplier, tanggal, dan rincian barang penerimaan.
     */
    private function validateReceipt(Request $request, ?Purchase $purchase = null): array
    {
        return $request->validate([
            'invoice_number' => [
                'required',
                'string',
                'max:100',
                'unique:purchases,invoice_number'.($purchase ? ','.$purchase->id : ''),
            ],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.product_unit_id' => ['required', 'integer', 'exists:product_units,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'items.*.price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
        ]);
    }

    /**
     * Mengubah unit input menjadi PCS dan menghitung total tiap baris penerimaan.
     */
    private function prepareReceiptItems(array $inputItems): array
    {
        $items = [];
        foreach ($inputItems as $index => $line) {
            $unit = ProductUnit::query()
                ->where('product_id', $line['product_id'])
                ->find($line['product_unit_id']);

            if (! $unit || $unit->conversion_value < 1) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_unit_id" => 'Satuan tidak valid untuk produk yang dipilih.',
                ]);
            }

            $qty = (int) $line['qty'];
            if ($qty > intdiv(2147483647, $unit->conversion_value)) {
                throw ValidationException::withMessages([
                    "items.{$index}.qty" => 'Jumlah melebihi batas stok yang dapat dicatat.',
                ]);
            }

            $price = round((float) $line['price'], 2);
            $items[] = [
                'product_id' => (int) $line['product_id'],
                'unit' => $unit,
                'qty' => $qty,
                'total_pcs' => $qty * $unit->conversion_value,
                'price' => $price,
                'subtotal' => round($qty * $price, 2),
            ];
        }

        return $items;
    }

    /**
     * Membatasi laporan invoice kepada admin dan manager.
     */
    private function authorizeDocumentView(User $user): void
    {
        abort_unless($user->isAdmin() || $user->isManager(), 403);
    }

    /**
     * Menjaga agar invoice supplier hanya dapat diubah pada lokasi Gudang Utama.
     */
    private function ensureWarehousePurchase(Purchase $purchase): void
    {
        abort_unless($purchase->store?->type === 'warehouse', 404);
    }

    /**
     * Mengambil gudang yang ditetapkan agar penerimaan tidak masuk ke toko yang keliru.
     */
    private function centralWarehouse(): Store
    {
        return Store::query()->where('type', 'warehouse')->orderBy('id')->firstOrFail();
    }
}
