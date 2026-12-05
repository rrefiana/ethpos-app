<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\StockCard;
use App\Models\StockTransfer;
use App\Models\Store;
use App\Models\StoreStock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockTransferWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_branch_request_waits_for_approval_without_changing_stock(): void
    {
        [$warehouse, $branch, $product, $unit] = $this->createFixtures();
        $staff = User::factory()->create(['role' => 'staff_toko', 'store_id' => $branch->id]);
        StoreStock::create([
            'store_id' => $warehouse->id,
            'product_id' => $product->id,
            'stock_qty' => 20,
        ]);

        $this->actingAs($staff)
            ->post(route('stock-transfers.request'), [
                'product_id' => $product->id,
                'product_unit_id' => $unit->id,
                'qty' => 2,
                'request_notes' => 'Stok cabang menipis.',
            ])
            ->assertRedirect(route('stock-transfers.receiving'))
            ->assertSessionHas('status');

        $transfer = StockTransfer::firstOrFail();
        $this->assertSame('pending', $transfer->status);
        $this->assertSame(20, DB::table('store_stocks')->where('store_id', $warehouse->id)->value('stock_qty'));
        $this->assertSame(0, StoreStock::where('store_id', $branch->id)->count());
        $this->assertSame(0, StockCard::count());
    }

    public function test_manager_approval_moves_stock_to_transit_then_receipt_adds_branch_stock(): void
    {
        [$warehouse, $branch, $product, $unit, $transfer] = $this->createPendingRequest();
        StoreStock::create([
            'store_id' => $warehouse->id,
            'product_id' => $product->id,
            'stock_qty' => 20,
        ]);
        $manager = User::factory()->create(['role' => 'manager', 'store_id' => null]);

        $this->actingAs($manager)
            ->post(route('stock-transfers.approve', $transfer), [
                'approval_notes' => 'Disetujui.',
            ])
            ->assertRedirect(route('stock-transfers.approvals'))
            ->assertSessionHas('status');

        $transfer->refresh();
        $this->assertSame('shipped', $transfer->status);
        $this->assertSame($manager->id, $transfer->approved_by);
        $this->assertSame(8, StoreStock::where('store_id', $warehouse->id)->value('stock_qty'));
        $this->assertSame(0, StoreStock::where('store_id', $branch->id)->count());
        $this->assertDatabaseHas('stock_cards', [
            'store_id' => $warehouse->id,
            'reference_code' => $transfer->transfer_code,
            'qty_out' => 12,
            'balance_pcs' => 8,
        ]);

        $this->actingAs($manager)
            ->get(route('stock-transfers.document', $transfer))
            ->assertOk()
            ->assertSee('Surat Jalan / Transfer Order')
            ->assertSee($transfer->transfer_code)
            ->assertSee('Cetak dokumen');

        $staff = User::factory()->create(['role' => 'staff_toko', 'store_id' => $branch->id]);
        $this->actingAs($staff)
            ->post(route('stock-transfers.receive', $transfer), [
                'received_pcs' => 12,
            ])
            ->assertRedirect(route('stock-transfers.receiving'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('stock_transfers', [
            'id' => $transfer->id,
            'status' => 'received',
            'received_pcs' => 12,
            'received_by' => $staff->id,
        ]);
        $this->assertDatabaseHas('store_stocks', [
            'store_id' => $branch->id,
            'product_id' => $product->id,
            'stock_qty' => 12,
        ]);
        $this->assertDatabaseHas('stock_cards', [
            'store_id' => $branch->id,
            'reference_code' => $transfer->transfer_code,
            'qty_in' => 12,
            'balance_pcs' => 12,
        ]);

        $this->actingAs($staff)
            ->get(route('stock-transfers.document', $transfer))
            ->assertOk()
            ->assertSee('Konfirmasi penerimaan cabang');
    }

    public function test_branch_manager_approval_decrements_warehouse_stock_and_receipt_adds_only_branch_stock(): void
    {
        [$warehouse, $branch, $product, , $transfer] = $this->createPendingRequest();
        StoreStock::create([
            'store_id' => $warehouse->id,
            'product_id' => $product->id,
            'stock_qty' => 20,
        ]);
        $manager = User::factory()->create(['role' => 'manager', 'store_id' => $branch->id]);

        $this->actingAs($manager)
            ->get(route('stock-transfers.approvals'))
            ->assertOk()
            ->assertSee($transfer->transfer_code);

        $this->post(route('stock-transfers.approve', $transfer), [])
            ->assertRedirect(route('stock-transfers.approvals'))
            ->assertSessionHas('status');

        $this->assertSame(8, DB::table('store_stocks')
            ->where('store_id', $warehouse->id)
            ->where('product_id', $product->id)
            ->value('stock_qty'));

        $staff = User::factory()->create(['role' => 'staff_toko', 'store_id' => $branch->id]);
        $this->actingAs($staff)
            ->post(route('stock-transfers.receive', $transfer), ['received_pcs' => 12])
            ->assertRedirect(route('stock-transfers.receiving'));

        $this->assertSame(8, DB::table('store_stocks')
            ->where('store_id', $warehouse->id)
            ->where('product_id', $product->id)
            ->value('stock_qty'));
        $this->assertSame(12, DB::table('store_stocks')
            ->where('store_id', $branch->id)
            ->where('product_id', $product->id)
            ->value('stock_qty'));
    }

    public function test_insufficient_warehouse_stock_blocks_manager_approval(): void
    {
        [$warehouse, , $product, , $transfer] = $this->createPendingRequest();
        StoreStock::create([
            'store_id' => $warehouse->id,
            'product_id' => $product->id,
            'stock_qty' => 5,
        ]);
        $manager = User::factory()->create(['role' => 'manager', 'store_id' => null]);

        $this->actingAs($manager)
            ->from(route('stock-transfers.approvals'))
            ->post(route('stock-transfers.approve', $transfer))
            ->assertRedirect(route('stock-transfers.approvals'))
            ->assertSessionHasErrors('stock');

        $this->assertDatabaseHas('stock_transfers', [
            'id' => $transfer->id,
            'status' => 'pending',
        ]);
        $this->assertSame(5, StoreStock::where('store_id', $warehouse->id)->value('stock_qty'));
        $this->assertSame(0, StockCard::count());
    }

    public function test_manager_rejection_does_not_change_stock(): void
    {
        [$warehouse, , $product, , $transfer] = $this->createPendingRequest();
        StoreStock::create([
            'store_id' => $warehouse->id,
            'product_id' => $product->id,
            'stock_qty' => 20,
        ]);
        $manager = User::factory()->create(['role' => 'manager', 'store_id' => null]);

        $this->actingAs($manager)
            ->post(route('stock-transfers.reject', $transfer), [
                'approval_notes' => 'Jumlah yang diminta perlu ditinjau ulang.',
            ])
            ->assertRedirect(route('stock-transfers.approvals'));

        $this->assertDatabaseHas('stock_transfers', [
            'id' => $transfer->id,
            'status' => 'rejected',
        ]);
        $this->assertSame(20, StoreStock::where('store_id', $warehouse->id)->value('stock_qty'));
        $this->assertSame(0, StockCard::count());
    }

    public function test_staff_cannot_approve_or_receive_a_transfer_for_another_branch(): void
    {
        [$warehouse, $branch, , , $transfer] = $this->createPendingRequest();
        $otherBranch = Store::create(['name' => 'Toko Lain', 'type' => 'branch']);
        $branchStaff = User::factory()->create(['role' => 'staff_toko', 'store_id' => $branch->id]);
        $otherStaff = User::factory()->create(['role' => 'staff_toko', 'store_id' => $otherBranch->id]);

        $this->actingAs($branchStaff)
            ->post(route('stock-transfers.approve', $transfer))
            ->assertForbidden();

        $this->actingAs($otherStaff);
        $this->post(route('stock-transfers.receive', $transfer), [
            'received_pcs' => 12,
        ])->assertNotFound();

        $this->get(route('stock-transfers.document', $transfer))
            ->assertNotFound();

        $this->assertNotSame($warehouse->id, $branch->id);
        $this->assertDatabaseHas('stock_transfers', [
            'id' => $transfer->id,
            'status' => 'pending',
        ]);
    }

    public function test_manager_can_review_transfer_status_but_cannot_receive_physical_goods(): void
    {
        [$warehouse, , , , $transfer] = $this->createPendingRequest();
        $transfer->update(['status' => 'shipped']);
        $manager = User::factory()->create(['role' => 'manager', 'store_id' => null]);

        $this->actingAs($manager)
            ->get(route('stock-transfers.receiving'))
            ->assertOk()
            ->assertSee('Tujuan')
            ->assertSee('Toko Cabang')
            ->assertSee('Menunggu penerimaan fisik oleh staf cabang tujuan.')
            ->assertDontSee('Terima Barang');

        $this->post(route('stock-transfers.receive', $transfer), [
            'received_pcs' => 12,
        ])->assertForbidden();
    }

    public function test_admin_can_monitor_transfer_but_only_target_branch_staff_can_receive_it(): void
    {
        [, , , , $transfer] = $this->createPendingRequest();
        $transfer->update(['status' => 'shipped']);
        $admin = User::factory()->create(['role' => 'admin', 'store_id' => null]);

        $this->actingAs($admin)
            ->get(route('stock-transfers.receiving'))
            ->assertOk()
            ->assertSee('Menunggu penerimaan fisik oleh staf cabang tujuan.')
            ->assertDontSee('Terima Barang');

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('Dalam perjalanan')
            ->assertSee('Toko Cabang:')
            ->assertSee('12 PCS');

        $this->post(route('stock-transfers.receive', $transfer), [
            'received_pcs' => 12,
        ])->assertForbidden();
    }

    private function createFixtures(): array
    {
        $warehouse = Store::create(['name' => 'Gudang Utama', 'type' => 'warehouse']);
        $branch = Store::create(['name' => 'Toko Cabang', 'type' => 'branch']);
        $product = Product::create(['code' => 'OIL-001', 'name' => 'Minyak Goreng']);
        $unit = ProductUnit::create([
            'product_id' => $product->id,
            'unit_name' => 'PACK',
            'unit_code' => 'PACK',
            'multiplier' => 6,
            'conversion_value' => 6,
        ]);

        return [$warehouse, $branch, $product, $unit];
    }

    private function createPendingRequest(): array
    {
        [$warehouse, $branch, $product, $unit] = $this->createFixtures();
        $staff = User::factory()->create(['role' => 'staff_toko', 'store_id' => $branch->id]);
        $transfer = StockTransfer::create([
            'transfer_code' => 'REQ-TEST-001',
            'from_store_id' => $warehouse->id,
            'to_store_id' => $branch->id,
            'product_id' => $product->id,
            'product_unit_id' => $unit->id,
            'user_id' => $staff->id,
            'qty' => 2,
            'total_pcs' => 12,
            'transfer_date' => today(),
            'status' => 'pending',
            'request_notes' => 'Stok awal rendah.',
        ]);

        return [$warehouse, $branch, $product, $unit, $transfer];
    }
}
