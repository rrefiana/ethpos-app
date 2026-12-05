<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyimpan snapshot sebelum/sesudah perubahan invoice untuk kebutuhan audit.
     */
    public function up(): void
    {
        Schema::create('purchase_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases');
            $table->foreignId('user_id')->constrained('users');
            $table->string('edit_reason', 2000);
            $table->json('before_data');
            $table->json('after_data');
            $table->timestamps();
        });
    }

    /**
     * Menghapus arsip revisi invoice jika migrasi dibatalkan.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_revisions');
    }
};
