<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->foreignId('store_id')->nullable()->after('purchase_id')->constrained('stores');
        });

        DB::table('purchase_returns')
            ->orderBy('id')
            ->get(['id', 'purchase_id'])
            ->each(function (object $purchaseReturn): void {
                $storeId = DB::table('purchases')
                    ->where('id', $purchaseReturn->purchase_id)
                    ->value('store_id');

                if ($storeId !== null) {
                    DB::table('purchase_returns')
                        ->where('id', $purchaseReturn->id)
                        ->update(['store_id' => $storeId]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->dropForeign(['store_id']);
            $table->dropColumn('store_id');
        });
    }
};
