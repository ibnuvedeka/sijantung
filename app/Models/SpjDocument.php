<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpjDocument extends Model
{
    public const TEMPLATE_ROUTES = [
        'spj' => 'template.spj',
        'spj_narasumber' => 'template.spj_narasumber',
        'spj_moderator' => 'template.spj_moderator',
        'spj_hki' => 'template.spj_hki',
        'spj_barang' => 'template.spj_barang',
        'spj_tenaga_ahli' => 'template.spj_tenaga_ahli',
        'spj_tenaga_pendukung' => 'template.spj_tenaga_pendukung',
        'spj_event_publikasi' => 'template.spj_event_publikasi',
        'spj_honor_pbj' => 'template.spj_honor_pbj',
        'spj_hadiah_lomba' => 'template.spj_hadiah_lomba',
    ];

    public const TEMPLATE_LABELS = [
        'spj' => 'SPJ Makan & Minum',
        'spj_narasumber' => 'SPJ Narasumber',
        'spj_moderator' => 'SPJ Moderator',
        'spj_hki' => 'SPJ Fasilitasi HKI',
        'spj_barang' => 'SPJ Pengadaan Barang & Cetak',
        'spj_tenaga_ahli' => 'SPJ Tenaga Ahli & Lab',
        'spj_tenaga_pendukung' => 'SPJ Tenaga Pendukung Non-ASN',
        'spj_event_publikasi' => 'SPJ Acara (EO) & Publikasi',
        'spj_honor_pbj' => 'SPJ Honorarium PBJ',
        'spj_hadiah_lomba' => 'SPJ Hadiah Perlombaan',
    ];

    public const VALID_STATUSES = [
        'draft',
        'menunggu_periksa',
        'revisi',
        'valid',
    ];

    public const VALID_TAX_STATUSES = [
        'belum_disetor',
        'sudah_disetor',
        'bebas_pajak',
    ];

    protected $fillable = [
        'transaksi_id',
        'rka_id',
        'template_spj',
        'nomor_spj',
        'nomor_bku',
        'tanggal_spj',
        'kode_rekening',
        'sub_kegiatan',
        'perihal',
        'nama_penerima',
        'total_bruto',
        'total_pajak',
        'rincian_pajak',
        'status_setor_pajak',
        'ntpn_billing',
        'tanggal_setor_pajak',
        'total_bersih',
        'status',
        'is_locked',
        'catatan_revisi',
        'checklist_berkas',
        'file_spj_final',
        'payload',
        'created_by',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_spj' => 'date:Y-m-d',
            'tanggal_setor_pajak' => 'date:Y-m-d',
            'total_bruto' => 'decimal:2',
            'total_pajak' => 'decimal:2',
            'total_bersih' => 'decimal:2',
            'rincian_pajak' => 'array',
            'checklist_berkas' => 'array',
            'is_locked' => 'boolean',
            'payload' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    public static function checklistTemplates(): array
    {
        return [
            'spj' => [
                'Undangan Rapat / Kegiatan',
                'Daftar Hadir Peserta',
                'Nota / Kuitansi Asli Penyedia',
                'Foto Dokumentasi Konsumsi',
                'Bukti Potong / Setor Pajak (jika ada)',
            ],
            'spj_narasumber' => [
                'SK / Surat Tugas Narasumber',
                'Daftar Hadir & Materi Paparan',
                'Daftar Nominatif Tanda Terima Honor',
                'Fotokopi KTP / NPWP / Rekening',
                'Bukti Potong PPh Pasal 21',
            ],
            'spj_moderator' => [
                'Surat Tugas / Penunjukan Moderator/MC',
                'Daftar Hadir Kegiatan',
                'Daftar Tanda Terima Honorarium',
                'Fotokopi KTP / NPWP / Rekening',
                'Bukti Potong PPh Pasal 21',
            ],
            'spj_hki' => [
                'Bukti Permohonan / Kode Billing DJKI',
                'Bukti Pembayaran PNBP / Resi Bank',
                'Dokumen Karya / Deskripsi HKI',
                'Sertifikat / Surat Pencatatan (jika terbit)',
            ],
            'spj_barang' => [
                'Surat Pesanan / SPK / Kontrak',
                'Nota / Faktur Asli Penyedia',
                'Berita Acara Serah Terima Barang (BAST)',
                'Foto Dokumentasi Barang',
                'Faktur Pajak PPN & Bukti PPh 22',
            ],
            'spj_tenaga_ahli' => [
                'Kontrak / SPK Tenaga Ahli / Lab',
                'Laporan Hasil Pekerjaan / Hasil Uji Lab',
                'BAST Hasil Pekerjaan',
                'Kuitansi & Bukti Potong Pajak',
            ],
            'spj_tenaga_pendukung' => [
                'SK Pengangkatan / Surat Perjanjian Kerja',
                'Daftar Hadir / Rekap Kehadiran Bulanan',
                'Daftar Nominatif Tanda Terima Upah',
                'Bukti Transfer / Tanda Tangan Penerima',
            ],
            'spj_event_publikasi' => [
                'SPK / Surat Pesanan EO atau Media',
                'Invoice / Nota Asli Penyedia',
                'Bukti Tayang / Kliping / Dokumentasi Acara',
                'BAST & Bukti Potong PPN / PPh 23',
            ],
            'spj_honor_pbj' => [
                'SK Penetapan Pejabat Pengadaan / Pokja',
                'Dokumen Hasil Pengadaan / BAST Paket',
                'Daftar Nominatif Honorarium PBJ',
                'Bukti Potong PPh Pasal 21',
            ],
            'spj_hadiah_lomba' => [
                'SK Penetapan Pemenang Lomba',
                'Berita Acara Penjurian',
                'Daftar Nominatif Penerima Hadiah',
                'Fotokopi KTP / NPWP / Rekening Pemenang',
                'Bukti Potong PPh 21 / 23',
            ],
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $doc): void {
            if ($doc->isDirty('status') && $doc->status !== 'valid') {
                $doc->is_locked = false;
            }
        });
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiKartuKendali::class, 'transaksi_id');
    }

    public function rka(): BelongsTo
    {
        return $this->belongsTo(Rka::class, 'rka_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function routeName(): string
    {
        return self::TEMPLATE_ROUTES[$this->template_spj] ?? 'template.spj';
    }
}
