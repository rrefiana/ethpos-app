<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Menampilkan master produk beserta stok aktif di lokasi sesuai cakupan pengguna.
     */
    public function index(): View
    {
        $user = request()->user();
        $products = Product::with([
            'units',
            'stocks.store',
            'stockTransfers' => function ($query) use ($user): void {
                $query->where('status', 'shipped')
                    ->when(
                        $user->isStoreStaff(),
                        fn ($query) => $query->where('to_store_id', $user->store_id)
                    )
                    ->with('toStore');
            },
        ])
            ->orderBy('name')
            ->paginate(25);

        return view('products.index', compact('products'));
    }

    /**
     * Menampilkan form tambah produk yang hanya dapat dikelola admin.
     */
    public function create(): View
    {
        $this->authorizeProductManagement(request());

        return view('products.form', ['product' => new Product]);
    }

    /**
     * Menyimpan produk dan satuan dasar secara atomik.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeProductManagement($request);
        $data = $this->validatedProductData($request);

        DB::transaction(function () use ($data): void {
            $product = Product::create(collect($data)->except('units')->all());
            $product->units()->createMany($data['units']);
        });

        return redirect()->route('products.index')->with('status', 'Produk berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit produk kepada admin.
     */
    public function edit(Product $product): View
    {
        $this->authorizeProductManagement(request());
        $product->load('units');

        return view('products.form', compact('product'));
    }

    /**
     * Memperbarui produk tanpa mengubah konversi satuan yang sudah dipakai transaksi lama.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeProductManagement($request);
        $data = $this->validatedProductData($request, $product);

        DB::transaction(function () use ($data, $product): void {
            $product->update(collect($data)->except('units')->all());
            $submittedUnitIds = [];

            foreach ($data['units'] as $unitData) {
                $unitId = $unitData['id'] ?? null;
                unset($unitData['id']);

                if ($unitId) {
                    $unit = $product->units()->findOrFail($unitId);
                    $this->ensureUnitHistoryIsPreserved($unit, $unitData);
                    $unit->update($unitData);
                    $submittedUnitIds[] = $unit->id;
                } else {
                    $createdUnit = $product->units()->create($unitData);
                    $submittedUnitIds[] = $createdUnit->id;
                }
            }

            $removedUnits = $product->units()->whereNotIn('id', $submittedUnitIds)->get();
            foreach ($removedUnits as $unit) {
                if ($this->unitHasHistory($unit)) {
                    throw ValidationException::withMessages([
                        'units' => "Satuan {$unit->unit_code} sudah dipakai transaksi dan tidak dapat dihapus.",
                    ]);
                }

                $unit->delete();
            }
        });

        return redirect()->route('products.index')->with('status', 'Produk berhasil diperbarui.');
    }

    /**
     * Menghapus produk hanya bila belum memiliki pergerakan atau saldo stok.
     */
    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeProductManagement($request);

        if ($product->stocks()->where('stock_qty', '>', 0)->exists()
            || $product->purchaseItems()->exists()
            || $product->stockTransfers()->exists()
            || $product->stockCards()->exists()) {
            throw ValidationException::withMessages([
                'product' => 'Produk memiliki stok atau riwayat inventaris sehingga tidak dapat dihapus.',
            ]);
        }

        $product->delete();

        return redirect()->route('products.index')->with('status', 'Produk berhasil dihapus.');
    }

    /**
     * Memvalidasi informasi produk dan satuan PCS, PACK, serta CTN.
     */
    private function validatedProductData(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:100', 'unique:products,code'.($product ? ','.$product->id : '')],
            'barcode' => ['nullable', 'string', 'max:100', 'unique:products,barcode'.($product ? ','.$product->id : '')],
            'name' => ['required', 'string', 'max:255'],
            'purchase_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'selling_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'units' => ['required', 'array', 'min:1', 'max:20'],
            'units.*.id' => ['nullable', 'integer'],
            'units.*.unit_code' => ['required', 'string', 'max:30', 'distinct'],
            'units.*.conversion_value' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ]);

        foreach ($data['units'] as $index => $unit) {
            if (! empty($unit['id']) && (! $product || ! $product->units()->whereKey($unit['id'])->exists())) {
                throw ValidationException::withMessages([
                    "units.{$index}.id" => 'Satuan tidak terdaftar pada produk ini.',
                ]);
            }

            $data['units'][$index]['unit_code'] = strtoupper(trim($unit['unit_code']));
            $data['units'][$index]['unit_name'] = strtoupper(trim($unit['unit_code']));
            $data['units'][$index]['multiplier'] = (int) $unit['conversion_value'];
        }

        $normalizedCodes = array_column($data['units'], 'unit_code');
        if (count($normalizedCodes) !== count(array_unique($normalizedCodes))) {
            throw ValidationException::withMessages([
                'units' => 'Kode satuan tidak boleh duplikat.',
            ]);
        }

        $hasBaseUnit = collect($data['units'])->contains(
            fn (array $unit): bool => $unit['unit_code'] === 'PCS' && (int) $unit['conversion_value'] === 1
        );

        if (! $hasBaseUnit) {
            throw ValidationException::withMessages([
                'units' => 'Setiap produk wajib memiliki satuan dasar PCS dengan konversi 1.',
            ]);
        }

        return $data;
    }

    /**
     * Menolak perubahan konversi dan kode satuan jika sudah dipakai transaksi historis.
     */
    private function ensureUnitHistoryIsPreserved(ProductUnit $unit, array $newData): void
    {
        if ($this->unitHasHistory($unit)
            && ($unit->unit_code !== $newData['unit_code']
                || (int) $unit->conversion_value !== (int) $newData['conversion_value'])) {
            throw ValidationException::withMessages([
                'units' => "Konversi atau kode {$unit->unit_code} tidak dapat diubah karena sudah tercatat dalam transaksi.",
            ]);
        }
    }

    /**
     * Memeriksa apakah satuan pernah dipakai pembelian, transfer, atau retur.
     */
    private function unitHasHistory(ProductUnit $unit): bool
    {
        return DB::table('purchase_items')->where('product_unit_id', $unit->id)->exists()
            || DB::table('stock_transfers')->where('product_unit_id', $unit->id)->exists()
            || DB::table('purchase_returns')->where('product_unit_id', $unit->id)->exists();
    }

    /**
     * Membatasi operasi perubahan master produk hanya kepada admin.
     */
    private function authorizeProductManagement(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403);
    }
}
