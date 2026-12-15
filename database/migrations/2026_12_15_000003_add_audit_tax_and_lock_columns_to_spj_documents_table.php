<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('spj_documents')) {
            return;
        }

        Schema::table('spj_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('spj_documents', 'nomor_bku')) {
                $table->string('nomor_bku', 100)->nullable()->after('nomor_spj');
            }

            if (! Schema::hasColumn('spj_documents', 'rincian_pajak')) {
                $table->json('rincian_pajak')->nullable()->after('total_pajak');
            }

            if (! Schema::hasColumn('spj_documents', 'status_setor_pajak')) {
                $table->string('status_setor_pajak', 30)->default('belum_disetor')->index()->after('rincian_pajak');
            }

            if (! Schema::hasColumn('spj_documents', 'ntpn_billing')) {
                $table->string('ntpn_billing', 100)->nullable()->after('status_setor_pajak');
            }

            if (! Schema::hasColumn('spj_documents', 'tanggal_setor_pajak')) {
                $table->date('tanggal_setor_pajak')->nullable()->after('ntpn_billing');
            }

            if (! Schema::hasColumn('spj_documents', 'is_locked')) {
                $table->boolean('is_locked')->default(false)->index()->after('status');
            }

            if (! Schema::hasColumn('spj_documents', 'checklist_berkas')) {
                $table->json('checklist_berkas')->nullable()->after('catatan_revisi');
            }

            if (! Schema::hasColumn('spj_documents', 'file_spj_final')) {
                $table->string('file_spj_final', 255)->nullable()->after('checklist_berkas');
            }
        });

        // Sinkronisasi awal baris lama yang tidak berpajak agar berstatus bebas_pajak
        if (Schema::hasColumn('spj_documents', 'status_setor_pajak') && Schema::hasColumn('spj_documents', 'total_pajak')) {
            DB::table('spj_documents')
                ->where('total_pajak', '<=', 0)
                ->where('status_setor_pajak', 'belum_disetor')
                ->update(['status_setor_pajak' => 'bebas_pajak']);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('spj_documents')) {
            return;
        }

        Schema::table('spj_documents', function (Blueprint $table) {
            $cols = [
                'file_spj_final',
                'checklist_berkas',
                'is_locked',
                'tanggal_setor_pajak',
                'ntpn_billing',
                'status_setor_pajak',
                'rincian_pajak',
                'nomor_bku',
            ];

            foreach ($cols as $col) {
                if (Schema::hasColumn('spj_documents', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
