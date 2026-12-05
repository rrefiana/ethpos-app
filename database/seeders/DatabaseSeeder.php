<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\StockCard;
use App\Models\Store;
use App\Models\StoreStock;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ==========================================
        // 1. MEMBUAT DATA CABANG TOKO (MULTI-STORE)
        // ==========================================
        $store1 = Store::updateOrCreate(['name' => 'Gudang Utama'], [
            'address' => 'Jl. Raya Utama No. 1',
            'type' => 'warehouse',
        ]);

        $store2 = Store::updateOrCreate(['name' => 'Toko Cabang'], [
            'address' => 'Jl. Sudirman No. 45',
            'type' => 'branch',
        ]);

        $store3 = Store::updateOrCreate(['name' => 'Toko Cabang 2'], [
            'address' => 'Jl. Melati No. 12',
            'type' => 'branch',
        ]);

        // ==========================================
        // 2. MEMBUAT AKUN USER & HAK AKSES (RBAC)
        // ==========================================
        User::firstOrCreate(['email' => 'admin@ethpos.com'], [
            'name' => 'Administrator',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'store_id' => null,
        ]);

        User::firstOrCreate(['email' => 'manager@ethpos.com'], [
            'name' => 'Manager Toko',
            'password' => Hash::make('password'),
            'role' => 'manager',
            'store_id' => null,
        ]);

        User::firstOrCreate(['email' => 'manager.cabang@ethpos.com'], [
            'name' => 'Manager Toko Cabang',
            'password' => Hash::make('password'),
            'role' => 'manager',
            'store_id' => $store2->id,
        ]);

        User::firstOrCreate(['email' => 'staff.pusat@ethpos.com'], [
            'name' => 'Staf Gudang Utama',
            'password' => Hash::make('password'),
            'role' => 'staff_toko',
            'store_id' => $store1->id,
        ]);

        User::firstOrCreate(['email' => 'staff.cabang@ethpos.com'], [
            'name' => 'Staf Toko Cabang',
            'password' => Hash::make('password'),
            'role' => 'staff_toko',
            'store_id' => $store2->id,
        ]);

        User::firstOrCreate(['email' => 'staff.cabang2@ethpos.com'], [
            'name' => 'Staf Toko Cabang 2',
            'password' => Hash::make('password'),
            'role' => 'staff_toko',
            'store_id' => $store3->id,
        ]);

        Supplier::firstOrCreate(['name' => 'Supplier Demo'], [
            'phone' => '080000000000',
            'address' => 'Data contoh untuk penerimaan barang.',
        ]);

        $this->call(ProductSeeder::class);

        $product = Product::where('barcode', '8991234567890')->firstOrFail();
        $openingStock = StoreStock::firstOrCreate([
            'store_id' => $store1->id,
            'product_id' => $product->id,
        ], [
            'stock_qty' => 100,
        ]);

        // Saldo contoh hanya ditambahkan sekali agar seeder aman dijalankan ulang.
        if ($openingStock->wasRecentlyCreated) {
            StockCard::create([
                'store_id' => $store1->id,
                'product_id' => $product->id,
                'reference_type' => 'opening',
                'reference_code' => 'OPENING-GUDANG-UTAMA-8991234567890',
                'qty_in' => 100,
                'balance_pcs' => 100,
                'description' => 'Saldo awal contoh dari DatabaseSeeder.',
            ]);
        }
    }
}
