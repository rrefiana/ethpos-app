<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductUnit;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $product = Product::firstOrCreate(['barcode' => '8991234567890'], [
            'code' => 'MINYAK-2L',
            'name' => 'Minyak Goreng 2 Liter',
            'purchase_price' => 28000,
            'selling_price' => 32000,
        ]);

        // Nilai konversi disimpan terhadap unit dasar PCS: 1 PACK = 6 PCS, 1 CTN = 12 PCS.
        foreach (['PCS' => 1, 'PACK' => 6, 'CTN' => 12] as $unitCode => $conversionValue) {
            ProductUnit::firstOrCreate([
                'product_id' => $product->id,
                'unit_code' => $unitCode,
            ], [
                'unit_name' => $unitCode,
                'multiplier' => $conversionValue,
                'conversion_value' => $conversionValue,
            ]);
        }
    }
}
