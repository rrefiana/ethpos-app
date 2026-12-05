<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        DB::table('users')
            ->where('email', 'kasir1@ethpos.com')
            ->update(['name' => 'Staf Toko Pusat']);
        DB::table('users')
            ->where('email', 'kasir2@ethpos.com')
            ->update(['name' => 'Staf Toko Cabang']);

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(32) NOT NULL DEFAULT 'manager'");
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users ALTER COLUMN role DROP DEFAULT');
            DB::statement('ALTER TABLE users ALTER COLUMN role TYPE VARCHAR(32) USING role::text');
            DB::statement("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'manager'");
        }

        if ($driver === 'sqlite') {
            // SQLite lama dapat memiliki CHECK enum; aksesornya memetakan nilai legacy saat dibaca.
            DB::table('users')->whereIn('role', ['kasir', 'disabled'])->update(['is_active' => true]);

            return;
        }

        DB::table('users')
            ->whereIn('role', ['kasir', 'disabled'])
            ->update(['role' => 'staff_toko', 'is_active' => true]);
    }

    public function down(): void
    {
        DB::table('users')
            ->where('role', 'staff_toko')
            ->update(['role' => 'kasir']);

        DB::table('users')
            ->where('email', 'kasir1@ethpos.com')
            ->update(['name' => 'Kasir Toko Pusat']);
        DB::table('users')
            ->where('email', 'kasir2@ethpos.com')
            ->update(['name' => 'Kasir Toko Cabang']);
    }
};
