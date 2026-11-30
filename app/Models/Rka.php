<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rka extends Model
{
    protected $fillable = [
        'kode',
        'nama',
        'program',
        'kegiatan',
        'sub_kegiatan',
        'tahun_anggaran',
        'sumber_dana',
        'rincian_items',
        'pagu',
        'sisa',
    ];

    protected function casts(): array
    {
        return [
            'rincian_items' => 'array',
            'pagu' => 'decimal:2',
            'sisa' => 'decimal:2',
        ];
    }

    public function transaksis(): HasMany
    {
        return $this->hasMany(TransaksiKartuKendali::class, 'rka_id');
    }
}
