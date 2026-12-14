<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spj_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaksi_id')->nullable()->index();
            $table->unsignedBigInteger('rka_id')->nullable()->index();
            $table->string('template_spj', 50)->index();
            $table->string('nomor_spj', 150)->nullable()->index();
            $table->date('tanggal_spj')->nullable()->index();
            $table->string('kode_rekening', 50)->nullable();
            $table->string('sub_kegiatan', 500)->nullable();
            $table->text('perihal')->nullable();
            $table->string('nama_penerima', 255)->nullable();
            $table->decimal('total_bruto', 15, 2)->default(0);
            $table->decimal('total_pajak', 15, 2)->default(0);
            $table->decimal('total_bersih', 15, 2)->default(0);
            $table->string('status', 30)->default('draft')->index();
            $table->text('catatan_revisi')->nullable();
            $table->json('payload');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->foreign('transaksi_id')
                ->references('id')
                ->on('transaksi_kartu_kendalis')
                ->nullOnDelete();

            $table->foreign('rka_id')
                ->references('id')
                ->on('rkas')
                ->nullOnDelete();

            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('verified_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spj_documents');
    }
};
