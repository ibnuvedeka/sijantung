<?php

namespace App\Http\Controllers;

use App\Models\Rka;
use App\Models\SpjDocument;
use App\Models\TransaksiKartuKendali;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SpjTemplateController extends Controller
{
    public function index(Request $request): View
    {
        $spjDocuments = SpjDocument::with([
            'transaksi',
            'rka',
            'creator:id,name',
            'verifier:id,name',
        ])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $initialTab = $request->query('tab') === 'riwayat' ? 'riwayat' : 'templates';
        $templateLabels = SpjDocument::TEMPLATE_LABELS;
        $templateRoutes = collect(SpjDocument::TEMPLATE_ROUTES)
            ->map(fn (string $routeName) => route($routeName))
            ->all();

        return view('template_keuangan.index', compact(
            'spjDocuments',
            'initialTab',
            'templateLabels',
            'templateRoutes'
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
        $rkas = Rka::orderBy('tahun_anggaran', 'desc')
            ->orderBy('kegiatan')
            ->orderBy('sub_kegiatan')
            ->orderBy('kode')
            ->get();

        $transaksis = TransaksiKartuKendali::with('rka')
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $selectedSpjDocument = $request->filled('spj_id')
            ? SpjDocument::with(['transaksi.rka', 'rka', 'creator:id,name', 'verifier:id,name'])
                ->find($request->integer('spj_id'))
            : null;

        if (! $selectedSpjDocument && $request->filled('transaksi_id')) {
            $selectedSpjDocument = SpjDocument::with(['transaksi.rka', 'rka', 'creator:id,name', 'verifier:id,name'])
                ->where('transaksi_id', $request->integer('transaksi_id'))
                ->latest('id')
                ->first();
        }

        $selectedTransaksi = $selectedSpjDocument?->transaksi
            ?? ($request->filled('transaksi_id')
                ? TransaksiKartuKendali::with('rka')->find($request->integer('transaksi_id'))
                : null);

        $selectedRka = $selectedSpjDocument?->rka
            ?? $selectedTransaksi?->rka
            ?? ($request->filled('rka_id') ? Rka::find($request->integer('rka_id')) : null);

        $users = User::orderBy('name')->get(['id', 'name', 'username', 'role']);

        $pejabatPresets = [
            'pa' => [
                'nama' => 'Dr. H. MEIDY HARRIS PRAYOGA, S.E., M.E., CGRE.',
                'pangkat' => 'Pembina Tingkat I / IV/b',
                'nip' => '198405222008031001',
            ],
            'pptk' => [
                'nama' => 'SITI NUR AZIZAH, S.Kom.',
                'pangkat' => '',
                'nip' => '198501122009042004',
            ],
            'bendahara' => [
                'nama' => 'MUHAMMAD SYAHDANI, S.Ak.',
                'pangkat' => '',
                'nip' => '197509012009011006',
            ],
        ];

        return compact(
            'rkas',
            'transaksis',
            'selectedTransaksi',
            'selectedRka',
            'selectedSpjDocument',
            'users',
            'pejabatPresets'
        );
    }
}
