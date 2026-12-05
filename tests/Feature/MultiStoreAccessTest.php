<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Store;
use App\Models\StockCard;
use App\Models\StockTransfer;
use App\Models\StoreStock;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiStoreAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_unrecognized_role_cannot_open_product_master(): void
    {
        $disabledUser = User::factory()->create(['role' => 'unknown']);

        $this->actingAs($disabledUser)
            ->get(route('products.index'))
            ->assertForbidden();
    }

    public function test_manager_can_open_product_master(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);

        $this->actingAs($manager)
            ->get(route('products.index'))
            ->assertOk();
    }

    public function test_manager_cannot_record_supplier_receipts(): void
    {
        Store::create(['name' => 'Gudang Utama', 'type' => 'warehouse']);
        $manager = User::factory()->create(['role' => 'manager', 'store_id' => null]);

        $this->actingAs($manager)
            ->get(route('goods-receipts.create'))
            ->assertForbidden();

        $this->post(route('goods-receipts.store'), [])
            ->assertForbidden();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Penerimaan supplier - Gudang Utama')
            ->assertDontSee('Purchases');
    }

    public function test_admin_cannot_decide_manager_approvals_and_manager_can_see_stock_report(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'store_id' => null]);
        $manager = User::factory()->create(['role' => 'manager', 'store_id' => null]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Persetujuan mutasi')
            ->assertDontSee('Persetujuan stock opname');

        $this->get(route('stock-transfers.approvals'))->assertForbidden();
        $this->get(route('stock-opnames.approvals'))->assertForbidden();

        $this->actingAs($manager)
            ->get(route('reports.documents'))
            ->assertOk()
            ->assertSee('Kartu stok');
        $this->get(route('suppliers.index'))->assertForbidden();
        $this->get(route('stores.index'))->assertForbidden();
    }

    public function test_admin_can_create_product_with_base_unit_and_stock_is_shown(): void
    {
        $warehouse = Store::create(['name' => 'Gudang Utama', 'type' => 'warehouse']);
        $admin = User::factory()->create(['role' => 'admin', 'store_id' => null]);

        $this->actingAs($admin)
            ->post(route('products.store'), [
                'code' => 'AQUA-600',
                'barcode' => '8990000000001',
                'name' => 'AQUA 600 ML',
                'purchase_price' => 1000,
                'selling_price' => 1500,
                'units' => [
                    ['unit_code' => 'PCS', 'conversion_value' => 1],
                    ['unit_code' => 'PACK', 'conversion_value' => 6],
                    ['unit_code' => 'CTN', 'conversion_value' => 24],
                ],
            ])
            ->assertRedirect(route('products.index'));

        $product = Product::where('code', 'AQUA-600')->firstOrFail();
        StoreStock::create(['store_id' => $warehouse->id, 'product_id' => $product->id, 'stock_qty' => 274]);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('AQUA 600 ML')
            ->assertSee('274 PCS')
            ->assertSee('CTN = 24 PCS');
    }

    public function test_admin_can_manage_supplier_and_location_master_data_safely(): void
    {
        Store::create(['name' => 'Gudang Utama', 'type' => 'warehouse']);
        $admin = User::factory()->create(['role' => 'admin', 'store_id' => null]);

        $this->actingAs($admin)
            ->post(route('suppliers.store'), [
                'name' => 'Supplier Baru',
                'phone' => '08123456789',
                'address' => 'Jakarta',
            ])
            ->assertRedirect(route('suppliers.index'));
        $this->assertDatabaseHas('suppliers', ['name' => 'Supplier Baru']);

        $this->post(route('stores.store'), [
            'name' => 'Cabang Baru',
            'type' => 'branch',
            'address' => 'Bandung',
        ])->assertRedirect(route('stores.index'));
        $this->assertDatabaseHas('stores', ['name' => 'Cabang Baru', 'type' => 'branch']);

        $this->from(route('stores.create'))
            ->post(route('stores.store'), [
                'name' => 'Gudang Kedua',
                'type' => 'warehouse',
                'address' => 'Surabaya',
            ])
            ->assertSessionHasErrors('type');
    }

    public function test_store_staff_can_view_only_their_own_store_stock(): void
    {
        $store = Store::create(['name' => 'Toko Cabang Saya', 'type' => 'branch']);
        $otherStore = Store::create(['name' => 'Toko Cabang Lain', 'type' => 'branch']);
        $product = Product::create(['code' => 'STOCK-001', 'name' => 'Produk Cabang']);
        StoreStock::create(['store_id' => $store->id, 'product_id' => $product->id, 'stock_qty' => 7]);
        StoreStock::create(['store_id' => $otherStore->id, 'product_id' => $product->id, 'stock_qty' => 99]);
        StockTransfer::create([
            'transfer_code' => 'IN-TRANSIT-MY-STORE',
            'from_store_id' => $otherStore->id,
            'to_store_id' => $store->id,
            'product_id' => $product->id,
            'product_unit_id' => $product->units()->create([
                'unit_name' => 'PCS',
                'unit_code' => 'PCS',
                'multiplier' => 1,
                'conversion_value' => 1,
            ])->id,
            'user_id' => User::factory()->create(['role' => 'staff_toko', 'store_id' => $otherStore->id])->id,
            'qty' => 3,
            'total_pcs' => 3,
            'transfer_date' => now()->toDateString(),
            'status' => 'shipped',
        ]);
        StockTransfer::create([
            'transfer_code' => 'IN-TRANSIT-OTHER-STORE',
            'from_store_id' => $store->id,
            'to_store_id' => $otherStore->id,
            'product_id' => $product->id,
            'product_unit_id' => $product->units()->first()->id,
            'user_id' => User::factory()->create(['role' => 'staff_toko', 'store_id' => $store->id])->id,
            'qty' => 4,
            'total_pcs' => 4,
            'transfer_date' => now()->toDateString(),
            'status' => 'shipped',
        ]);
        $staff = User::factory()->create([
            'role' => 'staff_toko',
            'store_id' => $store->id,
        ]);

        $this->actingAs($staff)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Stok Barang Toko')
            ->assertSee('Toko Cabang Saya')
            ->assertSee('7 PCS')
            ->assertSee('3 PCS')
            ->assertDontSee('Toko Cabang Lain')
            ->assertDontSee('99 PCS')
            ->assertDontSee('4 PCS')
            ->assertDontSee('Beli: Rp');
    }

    public function test_store_staff_store_scope_hides_other_store_stock(): void
    {
        $assignedStore = Store::create(['name' => 'Gudang Utama', 'type' => 'warehouse']);
        $otherStore = Store::create(['name' => 'Toko Cabang']);
        $product = Product::create([
            'code' => 'PROD-001',
            'name' => 'Produk Tes',
        ]);

        StoreStock::create([
            'store_id' => $assignedStore->id,
            'product_id' => $product->id,
            'stock_qty' => 5,
        ]);
        StoreStock::create([
            'store_id' => $otherStore->id,
            'product_id' => $product->id,
            'stock_qty' => 8,
        ]);

        $manager = User::factory()->create([
            'role' => 'staff_toko',
            'store_id' => $assignedStore->id,
        ]);

        $this->actingAs($manager);

        $this->assertSame(
            [$assignedStore->id],
            StoreStock::query()->pluck('store_id')->all()
        );
    }

    public function test_store_staff_can_open_inventory_dashboard_and_receiving_page(): void
    {
        Store::create(['name' => 'Gudang Utama', 'type' => 'warehouse']);
        $store = Store::create(['name' => 'Toko Cabang', 'type' => 'branch']);
        $staff = User::factory()->create([
            'role' => 'staff_toko',
            'store_id' => $store->id,
        ]);

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan Operasional Inventaris')
            ->assertSee('Lihat stok toko');

        $this->get(route('stock-transfers.receiving'))
            ->assertOk()
            ->assertSee('Mutasi & Penerimaan Barang');

        $this->get(route('stock-transfers.request.create'))
            ->assertOk()
            ->assertSee('Ajukan Permintaan Stok');
    }

    public function test_legacy_cashier_role_is_treated_as_store_staff(): void
    {
        $store = Store::create(['name' => 'Toko Cabang']);
        $legacyUser = User::factory()->create([
            'role' => 'kasir',
            'store_id' => $store->id,
        ]);

        $this->assertSame('staff_toko', $legacyUser->role);

        $this->actingAs($legacyUser)
            ->get(route('stock-transfers.receiving'))
            ->assertOk();
    }

    public function test_central_manager_without_a_store_can_see_all_store_stock(): void
    {
        $store = Store::create(['name' => 'Toko Cabang']);
        $product = Product::create(['code' => 'PROD-002', 'name' => 'Produk Lain']);
        StoreStock::create([
            'store_id' => $store->id,
            'product_id' => $product->id,
            'stock_qty' => 10,
        ]);
        $manager = User::factory()->create(['role' => 'manager', 'store_id' => null]);

        $this->actingAs($manager);

        $this->assertSame(1, StoreStock::count());
        $this->get(route('stock-transfers.approvals'))
            ->assertOk()
            ->assertSee('Persetujuan Permintaan Mutasi');
    }

    public function test_database_seeder_can_be_run_more_than_once(): void
    {
        $seeder = app(DatabaseSeeder::class);
        $seeder->run();

        $adminPassword = User::where('email', 'admin@ethpos.com')->value('password');
        StoreStock::query()
            ->whereHas('store', fn ($query) => $query->where('name', 'Gudang Utama'))
            ->update(['stock_qty' => 88]);

        $seeder->run();

        $this->assertSame(6, User::count());
        $this->assertSame($adminPassword, User::where('email', 'admin@ethpos.com')->value('password'));
        $this->assertSame(1, Product::where('barcode', '8991234567890')->count());
        $this->assertSame(
            88,
            StoreStock::whereHas('store', fn ($query) => $query->where('name', 'Gudang Utama'))->value('stock_qty')
        );
        $this->assertSame(1, StockCard::where('reference_type', 'opening')->count());
        $this->assertEqualsCanonicalizing(
            ['PCS', 'PACK', 'CTN'],
            Product::where('barcode', '8991234567890')
                ->firstOrFail()
                ->units()
                ->pluck('unit_code')
                ->all()
        );
    }
}
