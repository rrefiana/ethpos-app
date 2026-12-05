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
        Schema::create('product_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->string('unit_name'); // Contoh: PCS, PACK, CTN
            $table->integer('multiplier')->default(1); // PCS=1, PACK=6, CTN=24
            $table->decimal('last_purchase_price', 15, 2)->default(0); // Untuk auto-fill harga
            $table->integer('conversion_value');
            $table->string('unit_code');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_units');
    }
};
