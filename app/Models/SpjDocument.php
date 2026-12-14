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

    protected $fillable = [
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
        'catatan_revisi',
        'payload',
        'created_by',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_spj' => 'date:Y-m-d',
            'total_bruto' => 'decimal:2',
            'total_pajak' => 'decimal:2',
            'total_bersih' => 'decimal:2',
            'payload' => 'array',
            'verified_at' => 'datetime',
        ];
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
