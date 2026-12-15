<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pejabat_spjs', function (Blueprint $table) {
            $table->id();
            $table->string('peran', 30)->index();
            $table->string('nama', 255);
            $table->string('pangkat_golongan', 150)->nullable();
            $table->string('nip', 50)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pejabat_spjs');
    }
};
