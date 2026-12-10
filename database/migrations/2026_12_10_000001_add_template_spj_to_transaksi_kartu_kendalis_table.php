<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_kartu_kendalis', function (Blueprint $table) {
            if (!Schema::hasColumn('transaksi_kartu_kendalis', 'template_spj')) {
                $table->string('template_spj', 50)->nullable()->after('uraian');
            }
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_kartu_kendalis', function (Blueprint $table) {
            if (Schema::hasColumn('transaksi_kartu_kendalis', 'template_spj')) {
                $table->dropColumn('template_spj');
            }
        });
    }
};