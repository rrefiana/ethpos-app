<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\StockCard;
use App\Models\StockOpname;
use App\Models\Store;
use App\Models\StoreStock;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryInboundAndOpnameTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_receipt_converts_units_updates_stock_and_rejects_duplicate_invoice(): void
    {
        [$warehouse, $product, $unit, $supplier, $admin] = $this->createReceiptFixtures();
        $payload = [
            'invoice_number' => 'INV-100',
            'supplier_id' => $supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $unit->id,
                'qty' => 2,
                'price' => 600,
            ]],
        ];

        $this->actingAs($admin)
            ->get(route('goods-receipts.create'))
            ->assertOk()
            ->assertSee('Gudang Utama');

        $this->post(route('goods-receipts.store'), $payload)
            ->assertSessionHas('status');

        $this->assertDatabaseHas('purchases', [
            'invoice_number' => 'INV-100',
            'store_id' => $warehouse->id,
            'total_amount' => 1200,
        ]);

        $this->assertDatabaseHas('purchase_items', [
            'product_id' => $product->id,
            'qty' => 2,
            'multiplier' => 6,
            'total_pcs' => 12,
            'price' => 600,
            'subtotal' => 1200,
        ]);

        $this->assertDatabaseHas('store_stocks', [
            'store_id' => $warehouse->id,
            'product_id' => $product->id,
            'stock_qty' => 12,
        ]);

        $this->assertDatabaseHas('stock_cards', [
            'store_id' => $warehouse->id,
            'reference_code' => 'INV-100',
            'qty_in' => 12,
            'balance_pcs' => 12,
            'description' => 'Penerimaan supplier INV-100 di Gudang Utama.',
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'purchase_price' => 100,
        ]);

        $this->post(route('goods-receipts.store'), $payload)
            ->assertSessionHasErrors('invoice_number');

        $this->assertDatabaseCount('purchases', 1);
        $this->assertDatabaseCount('stock_cards', 1);

        $this->get(route('reports.documents'))
            ->assertOk()
            ->assertSee('INV-100')
            ->assertSee('Surat jalan / transfer order');

        $this->get(route('goods-receipts.show', 1))
            ->assertOk()
            ->assertSee('Invoice Penerimaan')
            ->assertSee('INV-100')
            ->assertSee('Cetak invoice');

        $manager = User::factory()->create(['role' => 'manager', 'store_id' => null]);
        $this->actingAs($manager)
            ->get(route('goods-receipts.show', 1))
            ->assertOk()
            ->assertSee('INV-100');
    }

    public function test_admin_can_open_supplier_receipt_form(): void
    {
        [, , , , $admin] = $this->createReceiptFixtures();

        $this->actingAs($admin)
            ->get(route('goods-receipts.create'))
            ->assertOk()
            ->assertSee('Gudang Utama');
    }

    public function test_admin_can_edit_receipt_and_stock_is_adjusted_by_the_delta(): void
    {
        [$warehouse, $product, $unit, $supplier, $admin] = $this->createReceiptFixtures();
        $receiptPayload = [
            'invoice_number' => 'INV-EDIT',
            'supplier_id' => $supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $unit->id,
                'qty' => 2,
                'price' => 600,
            ]],
        ];

        $this->actingAs($admin)->post(route('goods-receipts.store'), $receiptPayload);
        $purchase = \App\Models\Purchase::where('invoice_number', 'INV-EDIT')->firstOrFail();

        $this->patch(route('goods-receipts.update', $purchase), [
            ...$receiptPayload,
            'edit_reason' => 'Koreksi jumlah penerimaan fisik.',
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $unit->id,
                'qty' => 1,
                'price' => 600,
            ]],
        ])
            ->assertRedirect(route('goods-receipts.show', $purchase))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('purchases', ['id' => $purchase->id, 'total_amount' => 600]);
        $this->assertDatabaseHas('purchase_items', [
            'purchase_id' => $purchase->id,
            'qty' => 1,
            'total_pcs' => 6,
        ]);
        $this->assertSame(
            6,
            StoreStock::withoutGlobalScopes()->where('store_id', $warehouse->id)->where('product_id', $product->id)->value('stock_qty')
        );
        $this->assertDatabaseHas('stock_cards', [
            'store_id' => $warehouse->id,
            'product_id' => $product->id,
            'reference_type' => 'purchase_edit',
            'qty_out' => 6,
            'balance_pcs' => 6,
        ]);
        $this->assertDatabaseHas('purchase_revisions', [
            'purchase_id' => $purchase->id,
            'user_id' => $admin->id,
            'edit_reason' => 'Koreksi jumlah penerimaan fisik.',
        ]);
    }

    public function test_purchase_return_waits_for_manager_approval_and_cannot_exceed_invoice_quantity(): void
    {
        [$warehouse, $product, $unit, $supplier, $admin] = $this->createReceiptFixtures();
        $this->actingAs($admin)->post(route('goods-receipts.store'), [
            'invoice_number' => 'INV-RETURN',
            'supplier_id' => $supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $unit->id,
                'qty' => 2,
                'price' => 600,
            ]],
        ]);
        $purchase = \App\Models\Purchase::where('invoice_number', 'INV-RETURN')->firstOrFail();
        $item = $purchase->items()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('purchase-returns.index'))
            ->assertOk()
            ->assertSee('INV-RETURN')
            ->assertSee('Ajukan retur');

        $this->post(route('purchase-returns.store', [$purchase, $item]), [
            'store_id' => $warehouse->id,
            'qty_returned' => 6,
            'reason' => 'Kemasan rusak.',
        ])
            ->assertRedirect(route('goods-receipts.show', $purchase))
            ->assertSessionHas('status');

        $return = \App\Models\PurchaseReturn::firstOrFail();
        $this->assertDatabaseHas('purchase_returns', [
            'purchase_id' => $purchase->id,
            'purchase_item_id' => $item->id,
            'qty_returned' => 6,
            'total_pcs_returned' => 6,
            'status' => 'pending',
        ]);
        $this->assertSame(
            12,
            StoreStock::withoutGlobalScopes()->where('store_id', $warehouse->id)->where('product_id', $product->id)->value('stock_qty')
        );
        $this->assertDatabaseMissing('stock_cards', ['reference_code' => 'RET-'.$return->id]);

        $manager = User::factory()->create(['role' => 'manager', 'store_id' => null]);
        $this->actingAs($manager)
            ->get(route('purchase-returns.approvals'))
            ->assertOk()
            ->assertSee('INV-RETURN')
            ->assertSee('Kemasan rusak.')
            ->assertSee('stok di lokasi yang dipilih admin');

        $this->post(route('purchase-returns.approve', $return), ['review_notes' => 'Retur sudah diperiksa.'])
            ->assertRedirect(route('purchase-returns.approvals'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('purchase_returns', [
            'id' => $return->id,
            'status' => 'approved',
            'approved_by' => $manager->id,
            'review_notes' => 'Retur sudah diperiksa.',
        ]);
        $this->assertSame(
            6,
            StoreStock::withoutGlobalScopes()->where('store_id', $warehouse->id)->where('product_id', $product->id)->value('stock_qty')
        );
        $this->assertDatabaseHas('stock_cards', [
            'store_id' => $warehouse->id,
            'reference_code' => 'RET-'.$return->id,
            'qty_out' => 6,
            'balance_pcs' => 6,
        ]);

        $this->actingAs($admin);
        $this->post(route('purchase-returns.store', [$purchase, $item]), [
            'store_id' => $warehouse->id,
            'qty_returned' => 7,
            'reason' => 'Retur melebihi invoice.',
        ])->assertSessionHasErrors('qty_returned');

        $this->get(route('goods-receipts.edit', $purchase))->assertStatus(409);
    }

    public function test_rejected_return_does_not_change_stock_and_admin_cannot_approve(): void
    {
        [$warehouse, $product, $unit, $supplier, $admin] = $this->createReceiptFixtures();
        $this->actingAs($admin)->post(route('goods-receipts.store'), [
            'invoice_number' => 'INV-RETURN-REJECT',
            'supplier_id' => $supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $unit->id,
                'qty' => 2,
                'price' => 600,
            ]],
        ]);
        $purchase = \App\Models\Purchase::where('invoice_number', 'INV-RETURN-REJECT')->firstOrFail();
        $item = $purchase->items()->firstOrFail();

        $this->post(route('purchase-returns.store', [$purchase, $item]), [
            'store_id' => $warehouse->id,
            'qty_returned' => 1,
            'reason' => 'Produk tidak sesuai.',
        ]);
        $return = \App\Models\PurchaseReturn::firstOrFail();

        $this->actingAs($admin)
            ->post(route('purchase-returns.approve', $return))
            ->assertForbidden();

        $manager = User::factory()->create(['role' => 'manager', 'store_id' => null]);
        $this->actingAs($manager)
            ->post(route('purchase-returns.reject', $return), ['review_notes' => 'Perlu bukti tambahan.'])
            ->assertRedirect(route('purchase-returns.approvals'));

        $this->assertDatabaseHas('purchase_returns', [
            'id' => $return->id,
            'status' => 'rejected',
            'review_notes' => 'Perlu bukti tambahan.',
        ]);
        $this->assertSame(
            12,
            StoreStock::withoutGlobalScopes()->where('store_id', $warehouse->id)->where('product_id', $product->id)->value('stock_qty')
        );
        $this->assertDatabaseMissing('stock_cards', ['reference_code' => 'RET-'.$return->id]);
    }

    public function test_manager_approval_reduces_stock_at_admin_selected_branch_only(): void
    {
        [$warehouse, $product, $unit, $supplier, $admin] = $this->createReceiptFixtures();
        $this->actingAs($admin)->post(route('goods-receipts.store'), [
            'invoice_number' => 'INV-RETURN-BRANCH',
            'supplier_id' => $supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $unit->id,
                'qty' => 2,
                'price' => 600,
            ]],
        ]);
        $purchase = \App\Models\Purchase::where('invoice_number', 'INV-RETURN-BRANCH')->firstOrFail();
        $item = $purchase->items()->firstOrFail();
        $branch = Store::create(['name' => 'Toko Cabang Retur', 'type' => 'branch']);
        StoreStock::create([
            'store_id' => $branch->id,
            'product_id' => $product->id,
            'stock_qty' => 12,
        ]);

        $this->actingAs($admin)
            ->get(route('purchase-returns.create', [$purchase, $item]))
            ->assertOk()
            ->assertSee('Toko Cabang Retur')
            ->assertSee('stok 12 PCS');

        $this->post(route('purchase-returns.store', [$purchase, $item]), [
            'store_id' => $branch->id,
            'qty_returned' => 6,
            'reason' => 'Barang rusak di cabang.',
        ])->assertSessionHas('status');
        $return = \App\Models\PurchaseReturn::withoutGlobalScopes()->firstOrFail();

        $staff = User::factory()->create(['role' => 'staff_toko', 'store_id' => $branch->id]);
        $this->actingAs($staff)
            ->post(route('purchase-returns.store', [$purchase, $item]), [
                'store_id' => $branch->id,
                'qty_returned' => 1,
                'reason' => 'Pengajuan dari staf.',
            ])
            ->assertNotFound();

        $manager = User::factory()->create(['role' => 'manager', 'store_id' => $branch->id]);
        $this->actingAs($manager)
            ->get(route('purchase-returns.approvals'))
            ->assertOk()
            ->assertSee('Toko Cabang Retur')
            ->assertSee('INV-RETURN-BRANCH');

        $this->post(route('purchase-returns.approve', $return))
            ->assertRedirect(route('purchase-returns.approvals'));

        $this->assertSame(
            12,
            StoreStock::withoutGlobalScopes()->where('store_id', $warehouse->id)->where('product_id', $product->id)->value('stock_qty')
        );
        $this->assertSame(
            6,
            StoreStock::withoutGlobalScopes()->where('store_id', $branch->id)->where('product_id', $product->id)->value('stock_qty')
        );
        $this->assertDatabaseHas('stock_cards', [
            'store_id' => $branch->id,
            'reference_code' => 'RET-'.$return->id,
            'qty_out' => 6,
            'balance_pcs' => 6,
        ]);
    }

    public function test_receipts_for_the_same_product_accumulate_in_one_location_stock_balance(): void
    {
        [$warehouse, $product, $unit, $supplier, $admin] = $this->createReceiptFixtures();
        $this->actingAs($admin);

        foreach (['INV-FIRST' => 2, 'INV-SECOND' => 1] as $invoice => $quantity) {
            $this->post(route('goods-receipts.store'), [
                'invoice_number' => $invoice,
                'supplier_id' => $supplier->id,
                'purchase_date' => today()->toDateString(),
                'items' => [[
                    'product_id' => $product->id,
                    'product_unit_id' => $unit->id,
                    'qty' => $quantity,
                    'price' => 600,
                ]],
            ])->assertSessionHas('status');
        }

        $this->assertSame(
            1,
            StoreStock::withoutGlobalScopes()
                ->where('store_id', $warehouse->id)
                ->where('product_id', $product->id)
                ->count()
        );
        $this->assertSame(
            18,
            StoreStock::withoutGlobalScopes()
                ->where('store_id', $warehouse->id)
                ->where('product_id', $product->id)
                ->value('stock_qty')
        );
    }

    public function test_product_unit_conversion_cannot_be_changed_after_purchase_history_exists(): void
    {
        [, $product, $unit, $supplier, $admin] = $this->createReceiptFixtures();
        $this->actingAs($admin)->post(route('goods-receipts.store'), [
            'invoice_number' => 'INV-UNIT-HISTORY',
            'supplier_id' => $supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $unit->id,
                'qty' => 1,
                'price' => 600,
            ]],
        ]);
        $baseUnit = $product->units()->where('unit_code', 'PCS')->firstOrFail();

        $this->put(route('products.update', $product), [
            'code' => $product->code,
            'barcode' => null,
            'name' => $product->name,
            'purchase_price' => 100,
            'selling_price' => 0,
            'units' => [
                ['id' => $baseUnit->id, 'unit_code' => 'PCS', 'conversion_value' => 1],
                ['id' => $unit->id, 'unit_code' => 'PACK', 'conversion_value' => 12],
            ],
        ])->assertSessionHasErrors('units');

        $this->assertDatabaseHas('product_units', [
            'id' => $unit->id,
            'conversion_value' => 6,
        ]);
    }

    public function test_branch_manager_invoice_report_is_limited_to_assigned_store(): void
    {
        [$warehouse, $product, $unit, $supplier, $admin] = $this->createReceiptFixtures();
        $this->actingAs($admin)->post(route('goods-receipts.store'), [
            'invoice_number' => 'INV-CENTRAL',
            'supplier_id' => $supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $unit->id,
                'qty' => 1,
                'price' => 600,
            ]],
        ]);
        $branch = Store::create(['name' => 'Cabang Manager', 'type' => 'branch']);
        $branchManager = User::factory()->create(['role' => 'manager', 'store_id' => $branch->id]);

        $this->actingAs($branchManager)
            ->get(route('reports.documents'))
            ->assertOk()
            ->assertDontSee('INV-CENTRAL');

        $this->get(route('goods-receipts.show', 1))
            ->assertNotFound();
    }

    public function test_branch_opname_waits_for_approval_and_approval_adjusts_stock_with_stock_card(): void
    {
        [$branch, $product] = $this->createOpnameFixtures();
        $staff = User::factory()->create(['role' => 'staff_toko', 'store_id' => $branch->id]);
        $manager = User::factory()->create(['role' => 'manager', 'store_id' => null]);
        StoreStock::create([
            'store_id' => $branch->id,
            'product_id' => $product->id,
            'stock_qty' => 10,
        ]);

        $this->actingAs($staff)
            ->post(route('stock-opnames.store'), [
                'product_id' => $product->id,
                'physical_qty_pcs' => 8,
                'notes' => 'Dua PCS ditemukan rusak.',
            ])
            ->assertRedirect(route('stock-opnames.create'))
            ->assertSessionHas('status');

        $opname = StockOpname::firstOrFail();
        $this->assertSame('pending', $opname->status);
        $this->assertSame(10, StoreStock::withoutGlobalScopes()->where('store_id', $branch->id)->value('stock_qty'));
        $this->assertSame(0, StockCard::count());

        $this->actingAs($manager)
            ->post(route('stock-opnames.approve', $opname), ['review_notes' => 'Diverifikasi.'])
            ->assertRedirect(route('stock-opnames.approvals'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('stock_opnames', [
            'id' => $opname->id,
            'status' => 'approved',
            'approved_by' => $manager->id,
            'reviewed_by' => $manager->id,
        ]);
        $this->assertSame(8, StoreStock::withoutGlobalScopes()->where('store_id', $branch->id)->value('stock_qty'));
        $this->assertDatabaseHas('stock_cards', [
            'store_id' => $branch->id,
            'reference_code' => 'OPN-'.$opname->id,
            'qty_out' => 2,
            'balance_pcs' => 8,
        ]);
    }

    public function test_rejected_opname_preserves_stock_and_stale_count_cannot_be_approved(): void
    {
        [$branch, $product] = $this->createOpnameFixtures();
        $manager = User::factory()->create(['role' => 'manager', 'store_id' => null]);
        $staff = User::factory()->create(['role' => 'staff_toko', 'store_id' => $branch->id]);
        StoreStock::create([
            'store_id' => $branch->id,
            'product_id' => $product->id,
            'stock_qty' => 10,
        ]);
        $rejected = StockOpname::create([
            'store_id' => $branch->id,
            'product_id' => $product->id,
            'user_id' => $staff->id,
            'system_qty_pcs' => 10,
            'physical_qty_pcs' => 9,
            'difference_pcs' => -1,
            'status' => 'pending',
            'notes' => 'Satu unit tidak ditemukan.',
        ]);

        $this->actingAs($manager)
            ->post(route('stock-opnames.reject', $rejected), ['review_notes' => 'Mohon hitung ulang.'])
            ->assertRedirect(route('stock-opnames.approvals'));

        $this->assertSame(10, StoreStock::withoutGlobalScopes()->where('store_id', $branch->id)->value('stock_qty'));
        $this->assertSame(0, StockCard::count());

        $stale = StockOpname::create([
            'store_id' => $branch->id,
            'product_id' => $product->id,
            'user_id' => $staff->id,
            'system_qty_pcs' => 10,
            'physical_qty_pcs' => 12,
            'difference_pcs' => 2,
            'status' => 'pending',
        ]);
        StoreStock::withoutGlobalScopes()
            ->where('store_id', $branch->id)
            ->where('product_id', $product->id)
            ->update(['stock_qty' => 11]);

        $this->post(route('stock-opnames.approve', $stale))
            ->assertStatus(409);

        $this->assertDatabaseHas('stock_opnames', ['id' => $stale->id, 'status' => 'pending']);
        $this->assertSame(11, StoreStock::withoutGlobalScopes()->where('store_id', $branch->id)->value('stock_qty'));
        $this->assertSame(0, StockCard::count());
    }

    private function createReceiptFixtures(): array
    {
        $warehouse = Store::create(['name' => 'Gudang Utama', 'type' => 'warehouse']);
        $product = Product::create(['code' => 'RICE-001', 'name' => 'Beras']);
        ProductUnit::create([
            'product_id' => $product->id,
            'unit_name' => 'PCS',
            'unit_code' => 'PCS',
            'multiplier' => 1,
            'conversion_value' => 1,
        ]);
        $unit = ProductUnit::create([
            'product_id' => $product->id,
            'unit_name' => 'PACK',
            'unit_code' => 'PACK',
            'multiplier' => 6,
            'conversion_value' => 6,
        ]);
        $supplier = Supplier::create(['name' => 'Supplier Beras']);
        $admin = User::factory()->create(['role' => 'admin', 'store_id' => null]);

        return [$warehouse, $product, $unit, $supplier, $admin];
    }

    private function createOpnameFixtures(): array
    {
        $branch = Store::create(['name' => 'Toko Cabang', 'type' => 'branch']);
        $product = Product::create(['code' => 'SOAP-001', 'name' => 'Sabun']);

        return [$branch, $product];
    }
}
