<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('product_unit_id')->constrained('product_units');
            $table->integer('qty'); // Jumlah sesuai satuan yang dipilih (misal 2 CTN)
            $table->integer('multiplier'); // Multiplier saat transaksi (misal 24)
            $table->integer('total_pcs'); // Hasil konversi (2 x 24 = 48 PCS)
            $table->decimal('price', 15, 2); // Harga beli per satuan yang dipilih
            $table->decimal('subtotal', 15, 2); // qty * price
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_items');
    }
};
