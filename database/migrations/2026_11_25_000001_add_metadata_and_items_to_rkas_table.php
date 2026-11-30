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
        Schema::table('rkas', function (Blueprint $table) {
            $table->string('tahun_anggaran', 4)->nullable()->default('2026')->after('sub_kegiatan');
            $table->string('sumber_dana')->nullable()->after('tahun_anggaran');
            $table->json('rincian_items')->nullable()->after('sumber_dana');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rkas', function (Blueprint $table) {
            $table->dropColumn(['tahun_anggaran', 'sumber_dana', 'rincian_items']);
        });
    }
};
