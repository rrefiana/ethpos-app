<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_transfers', function (Blueprint $table) {
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('received_pcs')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->text('receiving_notes')->nullable();
        });

        Schema::table('store_stocks', function (Blueprint $table) {
            $table->unique(['store_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::table('store_stocks', function (Blueprint $table) {
            $table->dropUnique(['store_id', 'product_id']);
        });

        Schema::table('stock_transfers', function (Blueprint $table) {
            $table->dropForeign(['received_by']);
            $table->dropColumn([
                'status',
                'received_pcs',
                'received_by',
                'received_at',
                'receiving_notes',
            ]);
        });
    }
};
