<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekanan_spjs', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 50)->index();
            $table->string('nama_rekanan', 255);
            $table->string('nama_pimpinan', 255)->nullable();
            $table->string('jabatan_instansi', 255)->nullable();
            $table->string('golongan', 30)->nullable();
            $table->boolean('has_npwp')->default(true);
            $table->string('npwp', 50)->nullable();
            $table->string('nik_nip', 50)->nullable();
            $table->string('nama_bank', 100)->nullable()->default('Bank Kalsel');
            $table->string('nomor_rekening', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekanan_spjs');
    }
};
