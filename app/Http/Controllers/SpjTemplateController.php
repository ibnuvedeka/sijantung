<?php

namespace App\Http\Controllers;

use App\Models\PejabatSpj;
use App\Models\RekananSpj;
use App\Models\Rka;
use App\Models\SpjDocument;
use App\Models\TransaksiKartuKendali;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SpjTemplateController extends Controller
{
    public function index(Request $request): View
    {
        $spjDocuments = SpjDocument::select([
            'id',
            'transaksi_id',
            'rka_id',
            'template_spj',
            'nomor_spj',
            'tanggal_spj',
            'kode_rekening',
            'sub_kegiatan',
            'perihal',
            'nama_penerima',
            'total_bruto',
            'total_pajak',
            'total_bersih',
            'status',
            'is_locked',
            'catatan_revisi',
            'checklist_berkas',
            'file_spj_final',
            'created_by',
            'verified_by',
            'verified_at',
            'created_at',
            'updated_at',
        ])
            ->with([
                'transaksi:id,rka_id,tanggal,kode,uraian,ssh_usage,template_spj,jumlah,sisa_akhir',
                'rka:id,tahun_anggaran,program,kegiatan,sub_kegiatan,kode,nama,pagu,sisa',
                'creator:id,name',
                'verifier:id,name',
            ])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $documentedTrxIds = $spjDocuments
            ->pluck('transaksi_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $pendingTransaksis = TransaksiKartuKendali::select([
            'id',
            'rka_id',
            'tanggal',
            'kode',
            'uraian',
            'ssh_usage',
            'template_spj',
            'jumlah',
            'sisa_akhir',
        ])
            ->with('rka:id,tahun_anggaran,program,kegiatan,sub_kegiatan,kode,nama,pagu,sisa')
            ->whereNotNull('template_spj')
            ->where('template_spj', '!=', '')
            ->when(! empty($documentedTrxIds), fn ($query) => $query->whereNotIn('id', $documentedTrxIds))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $requestedTab = (string) $request->query('tab', 'templates');
        $initialTab = in_array($requestedTab, ['templates', 'riwayat', 'master'], true) ? $requestedTab : 'templates';
        $templateLabels = SpjDocument::TEMPLATE_LABELS;
        $checklistTemplates = SpjDocument::checklistTemplates();
        $templateRoutes = collect(SpjDocument::TEMPLATE_ROUTES)
            ->map(fn (string $routeName) => route($routeName))
            ->all();

        $rekananSpjs = $this->loadRekananSpjs();
        $pejabatSpjs = $this->loadPejabatSpjs();
        $pejabatPresets = $this->buildPejabatPresets($pejabatSpjs);

        return view('template_keuangan.index', compact(
            'spjDocuments',
            'pendingTransaksis',
            'initialTab',
            'templateLabels',
            'checklistTemplates',
            'templateRoutes',
            'rekananSpjs',
            'pejabatSpjs',
            'pejabatPresets'
        ));
    }

    public function spj(Request $request): View
    {
        return view('template_surat.spj', $this->buildSpjContext($request));
    }

    public function spjNarasumber(Request $request): View
    {
        return view('template_surat.spj_narasumber', $this->buildSpjContext($request));
    }

    public function spjModerator(Request $request): View
    {
        return view('template_surat.spj_moderator', $this->buildSpjContext($request));
    }

    public function spjHki(Request $request): View
    {
        return view('template_surat.spj_hki', $this->buildSpjContext($request));
    }

    public function spjBarang(Request $request): View
    {
        return view('template_surat.spj_barang', $this->buildSpjContext($request));
    }

    public function spjTenagaAhli(Request $request): View
    {
        return view('template_surat.spj_tenaga_ahli', $this->buildSpjContext($request));
    }

    public function spjTenagaPendukung(Request $request): View
    {
        return view('template_surat.spj_tenaga_pendukung', $this->buildSpjContext($request));
    }

    public function spjEventPublikasi(Request $request): View
    {
        return view('template_surat.spj_event_publikasi', $this->buildSpjContext($request));
    }

    public function spjHonorPbj(Request $request): View
    {
        return view('template_surat.spj_honor_pbj', $this->buildSpjContext($request));
    }

    public function spjHadiahLomba(Request $request): View
    {
        return view('template_surat.spj_hadiah_lomba', $this->buildSpjContext($request));
    }

    private function buildSpjContext(Request $request): array
    {
        $rkas = Rka::select([
            'id',
            'tahun_anggaran',
            'program',
            'kegiatan',
            'sub_kegiatan',
            'sumber_dana',
            'kode',
            'nama',
            'pagu',
            'sisa',
            'rincian_items',
        ])
            ->orderBy('tahun_anggaran', 'desc')
            ->orderBy('kegiatan')
            ->orderBy('sub_kegiatan')
            ->orderBy('kode')
            ->get();

        $transaksis = TransaksiKartuKendali::select([
            'id',
            'rka_id',
            'tanggal',
            'kode',
            'uraian',
            'ssh_usage',
            'template_spj',
            'jumlah',
            'sisa_akhir',
            DB::raw('CASE WHEN spj_payload IS NOT NULL THEN 1 ELSE 0 END as has_spj_payload'),
        ])
            ->with('rka:id,tahun_anggaran,program,kegiatan,sub_kegiatan,kode,nama,pagu,sisa')
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $selectedSpjDocument = $request->filled('spj_id')
            ? SpjDocument::with([
                'transaksi.rka:id,tahun_anggaran,program,kegiatan,sub_kegiatan,kode,nama,pagu,sisa,rincian_items',
                'rka:id,tahun_anggaran,program,kegiatan,sub_kegiatan,kode,nama,pagu,sisa,rincian_items',
                'creator:id,name',
                'verifier:id,name',
            ])
                ->find($request->integer('spj_id'))
            : null;

        if (! $selectedSpjDocument && $request->filled('transaksi_id')) {
            $selectedSpjDocument = SpjDocument::with([
                'transaksi.rka:id,tahun_anggaran,program,kegiatan,sub_kegiatan,kode,nama,pagu,sisa,rincian_items',
                'rka:id,tahun_anggaran,program,kegiatan,sub_kegiatan,kode,nama,pagu,sisa,rincian_items',
                'creator:id,name',
                'verifier:id,name',
            ])
                ->where('transaksi_id', $request->integer('transaksi_id'))
                ->latest('id')
                ->first();
        }

        $selectedTransaksi = $selectedSpjDocument?->transaksi
            ?? ($request->filled('transaksi_id')
                ? TransaksiKartuKendali::with('rka:id,tahun_anggaran,program,kegiatan,sub_kegiatan,kode,nama,pagu,sisa,rincian_items')
                    ->find($request->integer('transaksi_id'))
                : null);

        $selectedRka = $selectedSpjDocument?->rka
            ?? $selectedTransaksi?->rka
            ?? ($request->filled('rka_id')
                ? Rka::select([
                    'id',
                    'tahun_anggaran',
                    'program',
                    'kegiatan',
                    'sub_kegiatan',
                    'sumber_dana',
                    'kode',
                    'nama',
                    'pagu',
                    'sisa',
                    'rincian_items',
                ])->find($request->integer('rka_id'))
                : null);

        $users = User::orderBy('name')->get(['id', 'name', 'username', 'role']);

        $rekananSpjs = $this->loadRekananSpjs();
        $pejabatSpjs = $this->loadPejabatSpjs();
        $pejabatPresets = $this->buildPejabatPresets($pejabatSpjs);

        return compact(
            'rkas',
            'transaksis',
            'selectedTransaksi',
            'selectedRka',
            'selectedSpjDocument',
            'users',
            'rekananSpjs',
            'pejabatSpjs',
            'pejabatPresets'
        );
    }

    private function loadRekananSpjs(): Collection
    {
        try {
            return RekananSpj::where('is_active', true)
                ->orderBy('kategori')
                ->orderBy('nama_rekanan')
                ->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    private function loadPejabatSpjs(): Collection
    {
        try {
            return PejabatSpj::where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('nama')
                ->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    private function buildPejabatPresets(Collection $pejabatSpjs): array
    {
        $fallback = [
            'pa' => [
                'id' => null,
                'nama' => 'Dr. H. MEIDY HARRIS PRAYOGA, S.E., M.E., CGRE.',
                'pangkat' => 'Pembina Tingkat I / IV/b',
                'nip' => '198405222008031001',
            ],
            'pptk' => [
                'id' => null,
                'nama' => 'SITI NUR AZIZAH, S.Kom.',
                'pangkat' => '',
                'nip' => '198501122009042004',
            ],
            'bendahara' => [
                'id' => null,
                'nama' => 'MUHAMMAD SYAHDANI, S.Ak.',
                'pangkat' => '',
                'nip' => '197509012009011006',
            ],
        ];

        $presets = [];
        foreach (['pa', 'pptk', 'bendahara'] as $peran) {
            $chosen = $pejabatSpjs->first(fn ($p) => $p->peran === $peran && (bool) $p->is_default)
                ?? $pejabatSpjs->first(fn ($p) => $p->peran === $peran);

            if ($chosen) {
                $presets[$peran] = [
                    'id' => $chosen->id,
                    'nama' => $chosen->nama,
                    'pangkat' => (string) ($chosen->pangkat_golongan ?? ''),
                    'nip' => (string) ($chosen->nip ?? ''),
                ];
            } else {
                $presets[$peran] = $fallback[$peran];
            }
        }

        return $presets;
    }
}
