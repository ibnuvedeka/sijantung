<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PejabatSpj extends Model
{
    public const PERAN_LABELS = [
        'pa' => 'Pengguna Anggaran (PA)',
        'pptk' => 'PPTK',
        'bendahara' => 'Bendahara Pengeluaran',
    ];

    protected $table = 'pejabat_spjs';

    protected $fillable = [
        'peran',
        'nama',
        'pangkat_golongan',
        'nip',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
