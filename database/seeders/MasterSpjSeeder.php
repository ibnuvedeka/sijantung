<?php

namespace Database\Seeders;

use App\Models\PejabatSpj;
use App\Models\RekananSpj;
use Illuminate\Database\Seeder;

class MasterSpjSeeder extends Seeder
{
    public function run(): void
    {
        $pejabats = [
            [
                'peran' => 'pa',
                'nama' => 'Dr. H. MEIDY HARRIS PRAYOGA, S.E., M.E., CGRE.',
                'pangkat_golongan' => 'Pembina Tingkat I / IV/b',
                'nip' => '198405222008031001',
                'is_default' => true,
                'is_active' => true,
            ],
            [
                'peran' => 'pptk',
                'nama' => 'SITI NUR AZIZAH, S.Kom.',
                'pangkat_golongan' => '',
                'nip' => '198501122009042004',
                'is_default' => true,
                'is_active' => true,
            ],
            [
                'peran' => 'bendahara',
                'nama' => 'MUHAMMAD SYAHDANI, S.Ak.',
                'pangkat_golongan' => '',
                'nip' => '197509012009011006',
                'is_default' => true,
                'is_active' => true,
            ],
        ];

        foreach ($pejabats as $p) {
            PejabatSpj::firstOrCreate(
                ['peran' => $p['peran'], 'nip' => $p['nip']],
                $p
            );
        }

        $rekanans = [
            [
                'kategori' => 'Catering / Konsumsi',
                'nama_rekanan' => 'CV. Rantau Rasa Catering',
                'nama_pimpinan' => 'Hj. Rahmawati',
                'jabatan_instansi' => 'Pimpinan Catering',
                'golongan' => 'Non-ASN',
                'has_npwp' => true,
                'npwp' => '02.451.890.3-731.000',
                'nik_nip' => null,
                'nama_bank' => 'Bank Kalsel',
                'nomor_rekening' => '003.00.01.12345.6',
                'is_active' => true,
            ],
            [
                'kategori' => 'Catering / Konsumsi',
                'nama_rekanan' => 'Warung & Katering Mama Lisa',
                'nama_pimpinan' => 'Norhalisa',
                'jabatan_instansi' => 'Pemilik Usaha',
                'golongan' => 'Non-ASN',
                'has_npwp' => false,
                'npwp' => null,
                'nik_nip' => '6305045208850001',
                'nama_bank' => 'Bank Kalsel',
                'nomor_rekening' => '003.00.02.98765.4',
                'is_active' => true,
            ],
            [
                'kategori' => 'Barang / Cetak / Suvenir',
                'nama_rekanan' => 'CV. Tapin Grafika & ATK',
                'nama_pimpinan' => 'H. Ahmad Fauzi',
                'jabatan_instansi' => 'Direktur',
                'golongan' => 'Non-ASN',
                'has_npwp' => true,
                'npwp' => '31.789.456.2-731.000',
                'nik_nip' => null,
                'nama_bank' => 'Bank Kalsel',
                'nomor_rekening' => '003.00.01.55432.1',
                'is_active' => true,
            ],
            [
                'kategori' => 'Narasumber / Moderator',
                'nama_rekanan' => 'Dr. Ir. H. Bambang Susilo, M.T.',
                'nama_pimpinan' => 'Dr. Ir. H. Bambang Susilo, M.T.',
                'jabatan_instansi' => 'Akademisi Universitas Lambung Mangkurat',
                'golongan' => 'Golongan IV',
                'has_npwp' => true,
                'npwp' => '45.123.789.0-731.000',
                'nik_nip' => '197204151999031002',
                'nama_bank' => 'Bank Kalsel',
                'nomor_rekening' => '003.00.04.33219.8',
                'is_active' => true,
            ],
            [
                'kategori' => 'Tenaga Pendukung / Lainnya',
                'nama_rekanan' => 'Rizky Pratama',
                'nama_pimpinan' => 'Rizky Pratama',
                'jabatan_instansi' => 'Tenaga Pendukung Lapangan',
                'golongan' => 'Non-ASN',
                'has_npwp' => false,
                'npwp' => null,
                'nik_nip' => '6305041205980003',
                'nama_bank' => 'Bank Kalsel',
                'nomor_rekening' => '003.00.05.77412.9',
                'is_active' => true,
            ],
        ];

        foreach ($rekanans as $r) {
            RekananSpj::firstOrCreate(
                ['nama_rekanan' => $r['nama_rekanan'], 'kategori' => $r['kategori']],
                $r
            );
        }
    }
}
