<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TujuanSurat extends Model
{
    public const KATEGORI_LIST = [
        'Pimpinan Daerah',
        'Asisten & Staf Ahli',
        'Sekretariat DPRD & Inspektorat',
        'Badan',
        'Dinas',
        'Bagian Setda',
        'Kecamatan',
        'BLUD / UPTD',
        'Lainnya',
    ];

    protected $table = 'tujuan_surats';

    protected $fillable = [
        'kategori',
        'is_plt',
        'jabatan',
        'nama_instansi',
        'urutan',
        'is_active',
    ];

    protected $appends = [
        'label_dengan_jabatan',
        'label_instansi_saja',
    ];

    protected function casts(): array
    {
        return [
            'is_plt' => 'boolean',
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getLabelDenganJabatanAttribute(): string
    {
        $prefixPlt = $this->is_plt ? 'Plt. ' : '';
        $jabatan = trim((string) ($this->jabatan ?? ''));
        $instansi = trim((string) ($this->nama_instansi ?? ''));

        if ($jabatan === '') {
            return trim($prefixPlt . $instansi);
        }

        if (strcasecmp($jabatan, 'Camat') === 0 && preg_match('/^Kecamatan\s+/i', $instansi)) {
            $instansi = preg_replace('/^Kecamatan\s+/i', '', $instansi) ?? $instansi;
        } elseif (strcasecmp($jabatan, 'Inspektur') === 0 && preg_match('/^Inspektorat\s+/i', $instansi)) {
            $instansi = preg_replace('/^Inspektorat\s+/i', '', $instansi) ?? $instansi;
        } elseif (strcasecmp($jabatan, 'Sekretaris') === 0 && preg_match('/^Sekretariat\s+/i', $instansi)) {
            $instansi = preg_replace('/^Sekretariat\s+/i', '', $instansi) ?? $instansi;
        }

        return trim($prefixPlt . $jabatan . ' ' . $instansi);
    }

    public function getLabelInstansiSajaAttribute(): string
    {
        return trim((string) ($this->nama_instansi ?? ''));
    }
}
