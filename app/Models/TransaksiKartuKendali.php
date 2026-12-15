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
        'ssh_usage',
        'template_spj',
        'spj_payload',
        'jumlah',
        'sisa_akhir',
    ];

    protected function casts(): array
    {
        return [
            'ssh_usage' => 'array',
            'spj_payload' => 'array',
            'jumlah' => 'decimal:2',
            'sisa_akhir' => 'decimal:2',
        ];
    }

    public function rka(): BelongsTo
    {
        return $this->belongsTo(Rka::class, 'rka_id');
    }
}