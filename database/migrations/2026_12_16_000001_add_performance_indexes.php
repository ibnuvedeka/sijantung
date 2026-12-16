<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndexIfMissing('surats', ['tanggal_surat'], 'surats_tanggal_surat_index');
        $this->addIndexIfMissing('surats', ['status'], 'surats_status_index');
        $this->addIndexIfMissing('surats', ['created_at'], 'surats_created_at_index');
        $this->addIndexIfMissing('surats', ['nomor_surat'], 'surats_nomor_surat_index');

        $this->addIndexIfMissing('transaksi_kartu_kendalis', ['rka_id', 'tanggal'], 'trx_kk_rka_id_tanggal_index');
        $this->addIndexIfMissing('transaksi_kartu_kendalis', ['created_at'], 'trx_kk_created_at_index');

        $this->addIndexIfMissing('rkas', ['tahun_anggaran'], 'rkas_tahun_anggaran_index');
        $this->addIndexIfMissing('rkas', ['sub_kegiatan', 'kode'], 'rkas_sub_kegiatan_kode_index');
    }

    public function down(): void
    {
        $this->dropIndexIfExists('surats', 'surats_tanggal_surat_index');
        $this->dropIndexIfExists('surats', 'surats_status_index');
        $this->dropIndexIfExists('surats', 'surats_created_at_index');
        $this->dropIndexIfExists('surats', 'surats_nomor_surat_index');

        $this->dropIndexIfExists('transaksi_kartu_kendalis', 'trx_kk_rka_id_tanggal_index');
        $this->dropIndexIfExists('transaksi_kartu_kendalis', 'trx_kk_created_at_index');

        $this->dropIndexIfExists('rkas', 'rkas_tahun_anggaran_index');
        $this->dropIndexIfExists('rkas', 'rkas_sub_kegiatan_kode_index');
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function addIndexIfMissing(string $table, array $columns, string $indexName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return;
            }
        }

        $existingIndexes = Schema::getIndexListing($table);
        if (in_array($indexName, $existingIndexes, true)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName) {
            $blueprint->index($columns, $indexName);
        });
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $existingIndexes = Schema::getIndexListing($table);
        if (! in_array($indexName, $existingIndexes, true)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($indexName) {
            $blueprint->dropIndex($indexName);
        });
    }
};
