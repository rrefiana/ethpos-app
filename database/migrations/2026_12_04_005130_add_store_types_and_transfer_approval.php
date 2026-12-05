<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan tipe lokasi serta informasi persetujuan mutasi dan stock opname.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('stores', 'type')) {
            Schema::table('stores', function (Blueprint $table) {
                $table->string('type', 20)->default('branch');
            });
        }

        DB::table('stores')->whereIn('name', ['Toko Pusat', 'Gudang Utama'])->update(['type' => 'warehouse']);
        DB::table('stores')->where('name', 'Toko Cabang')->update(['type' => 'branch']);
        DB::table('users')
            ->where('email', 'manager@ethpos.com')
            ->update(['store_id' => null]);

        Schema::table('stock_transfers', function (Blueprint $table) {
            $table->foreignId('approved_by')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->text('approval_notes')->nullable()->after('approved_at');
            $table->text('request_notes')->nullable()->after('approval_notes');
        });

        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->foreignId('reviewed_by')->nullable()->after('approved_by')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            $table->text('review_notes')->nullable()->after('reviewed_at');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE stock_transfers MODIFY status VARCHAR(20) NOT NULL DEFAULT 'pending'");
        }
    }

    /**
     * Membatalkan kolom persetujuan dan tipe lokasi yang ditambahkan migrasi ini.
     */
    public function down(): void
    {
        Schema::table('stock_transfers', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['approved_by', 'approved_at', 'approval_notes', 'request_notes']);
        });

        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
            $table->dropColumn(['reviewed_by', 'reviewed_at', 'review_notes']);
        });

        if (Schema::hasColumn('stores', 'type')) {
            Schema::table('stores', function (Blueprint $table) {
                $table->dropColumn('type');
            });
        }
    }
};
