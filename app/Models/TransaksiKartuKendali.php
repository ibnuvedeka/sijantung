<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiKartuKendali extends Model
{
    protected $fillable = [
        'rka_id',
        'tanggal',
        'kode',
        'uraian',
        'template_spj',
        'jumlah',
        'sisa_akhir',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'sisa_akhir' => 'decimal:2',
        ];
    }

    public function rka(): BelongsTo
    {
        return $this->belongsTo(Rka::class, 'rka_id');
    }
}