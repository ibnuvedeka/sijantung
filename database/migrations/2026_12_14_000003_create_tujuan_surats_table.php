<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tujuan_surats', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 50)->default('Dinas')->index();
            $table->boolean('is_plt')->default(false);
            $table->string('jabatan', 100)->nullable();
            $table->string('nama_instansi', 255);
            $table->unsignedInteger('urutan')->default(0)->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tujuan_surats');
    }
};
