<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Mengganti nama lokasi pusat tanpa mengubah relasi stok dan pengguna yang sudah ada.
     */
    public function up(): void
    {
        DB::table('stores')
            ->where('name', 'Toko Pusat')
            ->update([
                'name' => 'Gudang Utama',
                'type' => 'warehouse',
            ]);
    }

    /**
     * Mengembalikan nama lama lokasi pusat saat migrasi dibatalkan.
     */
    public function down(): void
    {
        DB::table('stores')
            ->where('name', 'Gudang Utama')
            ->where('type', 'warehouse')
            ->update(['name' => 'Toko Pusat']);
    }
};
