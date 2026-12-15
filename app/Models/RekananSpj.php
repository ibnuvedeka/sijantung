<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RekananSpj extends Model
{
    public const KATEGORI_LIST = [
        'Catering / Konsumsi',
        'Barang / Cetak / Suvenir',
        'EO / Publikasi Media',
        'Tenaga Ahli / Lab',
        'Narasumber / Moderator',
        'Tenaga Pendukung / Lainnya',
    ];

    public const GOLONGAN_LIST = [
        'Non-ASN',
        'Golongan I',
        'Golongan II',
        'Golongan III',
        'Golongan IV',
    ];

    protected $table = 'rekanan_spjs';

    protected $fillable = [
        'kategori',
        'nama_rekanan',
        'nama_pimpinan',
        'jabatan_instansi',
        'golongan',
        'has_npwp',
        'npwp',
        'nik_nip',
        'nama_bank',
        'nomor_rekening',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'has_npwp' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
