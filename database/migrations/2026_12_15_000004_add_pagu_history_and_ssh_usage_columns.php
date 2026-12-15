<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rkas')) {
            Schema::table('rkas', function (Blueprint $table) {
                if (! Schema::hasColumn('rkas', 'pagu_murni')) {
                    $table->decimal('pagu_murni', 15, 2)->nullable()->after('pagu');
                }

                if (! Schema::hasColumn('rkas', 'pagu_history')) {
                    $table->json('pagu_history')->nullable()->after('pagu_murni');
                }
            });

            if (Schema::hasColumn('rkas', 'pagu_murni')) {
                DB::table('rkas')
                    ->whereNull('pagu_murni')
                    ->update(['pagu_murni' => DB::raw('pagu')]);
            }
        }

        if (Schema::hasTable('transaksi_kartu_kendalis')) {
            Schema::table('transaksi_kartu_kendalis', function (Blueprint $table) {
                if (! Schema::hasColumn('transaksi_kartu_kendalis', 'ssh_usage')) {
                    $table->json('ssh_usage')->nullable()->after('uraian');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('rkas')) {
            Schema::table('rkas', function (Blueprint $table) {
                foreach (['pagu_history', 'pagu_murni'] as $col) {
                    if (Schema::hasColumn('rkas', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('transaksi_kartu_kendalis')) {
            Schema::table('transaksi_kartu_kendalis', function (Blueprint $table) {
                if (Schema::hasColumn('transaksi_kartu_kendalis', 'ssh_usage')) {
                    $table->dropColumn('ssh_usage');
                }
            });
        }
    }
};
