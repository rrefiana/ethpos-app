<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menautkan setiap retur ke baris pembelian agar batas jumlah retur tervalidasi per item.
     */
    public function up(): void
    {
        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->foreignId('purchase_item_id')
                ->nullable()
                ->after('purchase_id')
                ->constrained('purchase_items')
                ->nullOnDelete();
        });
    }

    /**
     * Menghapus tautan retur ke baris pembelian saat migrasi dibatalkan.
     */
    public function down(): void
    {
        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->dropForeign(['purchase_item_id']);
            $table->dropColumn('purchase_item_id');
        });
    }
};
