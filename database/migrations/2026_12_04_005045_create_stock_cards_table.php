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
        Schema::create('stock_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores');
            $table->foreignId('product_id')->constrained('products');
            $table->string('reference_type'); // Purchase, Return, TransferIn, TransferOut, Opname
            $table->string('reference_code'); // Nomor invoice / kode transfer
            $table->integer('qty_in')->default(0); // Dalam PCS
            $table->integer('qty_out')->default(0); // Dalam PCS
            $table->integer('balance_pcs'); // Saldo akhir stok (PCS)
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_cards');
    }
};
