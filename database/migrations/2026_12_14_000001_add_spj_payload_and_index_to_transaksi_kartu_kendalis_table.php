<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transaksi_kartu_kendalis') && Schema::hasTable('rkas')) {
            DB::table('transaksi_kartu_kendalis')
                ->whereNotNull('rka_id')
                ->whereNotIn('rka_id', function ($query) {
                    $query->select('id')->from('rkas');
                })
                ->delete();
        }

        Schema::table('transaksi_kartu_kendalis', function (Blueprint $table) {
            if (! Schema::hasColumn('transaksi_kartu_kendalis', 'spj_payload')) {
                $table->json('spj_payload')->nullable()->after('template_spj');
            }
        });

        $existingIndexes = collect(Schema::getIndexes('transaksi_kartu_kendalis'))
            ->pluck('name')
            ->all();

        $existingForeignKeys = collect(Schema::getForeignKeys('transaksi_kartu_kendalis'))
            ->pluck('name')
            ->all();

        Schema::table('transaksi_kartu_kendalis', function (Blueprint $table) use ($existingIndexes, $existingForeignKeys) {
            if (! in_array('transaksi_kartu_kendalis_rka_id_index', $existingIndexes, true)) {
                $table->index('rka_id', 'transaksi_kartu_kendalis_rka_id_index');
            }

            if (! in_array('transaksi_kartu_kendalis_rka_id_foreign', $existingForeignKeys, true)) {
                $table->foreign('rka_id', 'transaksi_kartu_kendalis_rka_id_foreign')
                    ->references('id')
                    ->on('rkas')
                    ->cascadeOnDelete();
            }
        });
    }

    public function down(): void
    {
        $existingForeignKeys = collect(Schema::getForeignKeys('transaksi_kartu_kendalis'))
            ->pluck('name')
            ->all();

        $existingIndexes = collect(Schema::getIndexes('transaksi_kartu_kendalis'))
            ->pluck('name')
            ->all();

        Schema::table('transaksi_kartu_kendalis', function (Blueprint $table) use ($existingForeignKeys, $existingIndexes) {
            if (in_array('transaksi_kartu_kendalis_rka_id_foreign', $existingForeignKeys, true)) {
                $table->dropForeign('transaksi_kartu_kendalis_rka_id_foreign');
            }

            if (in_array('transaksi_kartu_kendalis_rka_id_index', $existingIndexes, true)) {
                $table->dropIndex('transaksi_kartu_kendalis_rka_id_index');
            }

            if (Schema::hasColumn('transaksi_kartu_kendalis', 'spj_payload')) {
                $table->dropColumn('spj_payload');
            }
        });
    }
};
