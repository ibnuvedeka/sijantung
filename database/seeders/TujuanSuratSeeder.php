<?php

namespace Database\Seeders;

use App\Models\TujuanSurat;
use Illuminate\Database\Seeder;

class TujuanSuratSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            // Pimpinan Daerah (1-3)
            ['kategori' => 'Pimpinan Daerah', 'is_plt' => false, 'jabatan' => null, 'nama_instansi' => 'Bupati Tapin'],
            ['kategori' => 'Pimpinan Daerah', 'is_plt' => false, 'jabatan' => null, 'nama_instansi' => 'Wakil Bupati Tapin'],
            ['kategori' => 'Pimpinan Daerah', 'is_plt' => false, 'jabatan' => null, 'nama_instansi' => 'Sekretaris Daerah Kabupaten Tapin'],

            // Asisten & Staf Ahli (4-9)
            ['kategori' => 'Asisten & Staf Ahli', 'is_plt' => false, 'jabatan' => null, 'nama_instansi' => 'Asisten Pemerintahan dan Kesejahteraan Rakyat'],
            ['kategori' => 'Asisten & Staf Ahli', 'is_plt' => false, 'jabatan' => null, 'nama_instansi' => 'Asisten Ekonomi dan Pembangunan'],
            ['kategori' => 'Asisten & Staf Ahli', 'is_plt' => false, 'jabatan' => null, 'nama_instansi' => 'Asisten Administrasi Umum'],
            ['kategori' => 'Asisten & Staf Ahli', 'is_plt' => false, 'jabatan' => null, 'nama_instansi' => 'Staf Ahli Bidang Pemerintahan, Hukum dan Politik'],
            ['kategori' => 'Asisten & Staf Ahli', 'is_plt' => false, 'jabatan' => null, 'nama_instansi' => 'Staf Ahli Bidang Ekonomi, Keuangan & Pembangunan'],
            ['kategori' => 'Asisten & Staf Ahli', 'is_plt' => false, 'jabatan' => null, 'nama_instansi' => 'Staf Ahli Bidang Kemasyarakatan & SDM'],

            // Sekretariat DPRD & Inspektorat (10-11)
            ['kategori' => 'Sekretariat DPRD & Inspektorat', 'is_plt' => false, 'jabatan' => 'Sekretaris', 'nama_instansi' => 'Sekretariat DPRD Kabupaten Tapin'],
            ['kategori' => 'Sekretariat DPRD & Inspektorat', 'is_plt' => true, 'jabatan' => 'Inspektur', 'nama_instansi' => 'Inspektorat Kabupaten Tapin'],

            // Badan (12-17)
            ['kategori' => 'Badan', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Badan Perencanaan Pembangunan, Penelitian, dan Pengembangan Kabupaten Tapin'],
            ['kategori' => 'Badan', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Badan Keuangan dan Aset Daerah Kabupaten Tapin'],
            ['kategori' => 'Badan', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Badan Pendapatan Daerah Kabupaten Tapin'],
            ['kategori' => 'Badan', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Badan Kepegawaian dan Pengembangan Sumber Daya Manusia Kabupaten Tapin'],
            ['kategori' => 'Badan', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Badan Penanggulangan Bencana Daerah Kabupaten Tapin'],
            ['kategori' => 'Badan', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Badan Kesatuan Bangsa dan Politik Kabupaten Tapin'],

            // Dinas (18-40)
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Ketahanan Pangan Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Perpustakaan dan Kearsipan Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Perhubungan Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Satuan Polisi Pamong Praja dan Kebakaran Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => true, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Pengendalian Penduduk dan Keluarga Berencana Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Kesehatan Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Pemberdayaan Masyarakat dan Desa Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Tenaga Kerja Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Pendidikan Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Pemuda dan Olahraga Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Sosial Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Pertanian Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Komunikasi dan Informatika Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Kebudayaan dan Pariwisata Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Pekerjaan Umum dan Penataan Ruang Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Perumahan, Kawasan Permukiman dan Pertanahan Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Pemberdayaan Perempuan dan Perlindungan Anak Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Perindustrian Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Lingkungan Hidup Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Perdagangan Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Kependudukan dan Pencatatan Sipil Kabupaten Tapin'],
            ['kategori' => 'Dinas', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Dinas Perikanan Kabupaten Tapin'],

            // Bagian Setda (41-49)
            ['kategori' => 'Bagian Setda', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Bagian Tata Pemerintahan Sekretariat Daerah Kabupaten Tapin'],
            ['kategori' => 'Bagian Setda', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Bagian Kesejahteraan Rakyat Sekretariat Daerah Kabupaten Tapin'],
            ['kategori' => 'Bagian Setda', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Bagian Protokol dan Komunikasi Pimpinan Sekretariat Daerah Kabupaten Tapin'],
            ['kategori' => 'Bagian Setda', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Bagian Perekonomian dan Administrasi Pembangunan Sekretariat Daerah Kabupaten Tapin'],
            ['kategori' => 'Bagian Setda', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Bagian Perlengkapan dan Rumah Tangga Sekretariat Daerah Kabupaten Tapin'],
            ['kategori' => 'Bagian Setda', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Bagian Pengadaan Barang dan Jasa Sekretariat Daerah Kabupaten Tapin'],
            ['kategori' => 'Bagian Setda', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Bagian Hukum Sekretariat Daerah Kabupaten Tapin'],
            ['kategori' => 'Bagian Setda', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Bagian Umum Sekretariat Daerah Kabupaten Tapin'],
            ['kategori' => 'Bagian Setda', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'Bagian Organisasi Sekretariat Daerah Kabupaten Tapin'],

            // Kecamatan (50-61)
            ['kategori' => 'Kecamatan', 'is_plt' => false, 'jabatan' => 'Camat', 'nama_instansi' => 'Kecamatan Tapin Utara Kabupaten Tapin'],
            ['kategori' => 'Kecamatan', 'is_plt' => false, 'jabatan' => 'Camat', 'nama_instansi' => 'Kecamatan Tapin Selatan Kabupaten Tapin'],
            ['kategori' => 'Kecamatan', 'is_plt' => false, 'jabatan' => 'Camat', 'nama_instansi' => 'Kecamatan Tapin Tengah Kabupaten Tapin'],
            ['kategori' => 'Kecamatan', 'is_plt' => false, 'jabatan' => 'Camat', 'nama_instansi' => 'Kecamatan Bakarangan Kabupaten Tapin'],
            ['kategori' => 'Kecamatan', 'is_plt' => false, 'jabatan' => 'Camat', 'nama_instansi' => 'Kecamatan Bungur Kabupaten Tapin'],
            ['kategori' => 'Kecamatan', 'is_plt' => true, 'jabatan' => 'Camat', 'nama_instansi' => 'Kecamatan Binuang Kabupaten Tapin'],
            ['kategori' => 'Kecamatan', 'is_plt' => false, 'jabatan' => 'Camat', 'nama_instansi' => 'Kecamatan Candi Laras Selatan Kabupaten Tapin'],
            ['kategori' => 'Kecamatan', 'is_plt' => false, 'jabatan' => 'Camat', 'nama_instansi' => 'Kecamatan Piani Kabupaten Tapin'],
            ['kategori' => 'Kecamatan', 'is_plt' => false, 'jabatan' => 'Camat', 'nama_instansi' => 'Kecamatan Salam Babaris Kabupaten Tapin'],
            ['kategori' => 'Kecamatan', 'is_plt' => false, 'jabatan' => 'Camat', 'nama_instansi' => 'Kecamatan Hatungun Kabupaten Tapin'],
            ['kategori' => 'Kecamatan', 'is_plt' => false, 'jabatan' => 'Camat', 'nama_instansi' => 'Kecamatan Lokpaikat Kabupaten Tapin'],
            ['kategori' => 'Kecamatan', 'is_plt' => true, 'jabatan' => 'Camat', 'nama_instansi' => 'Kecamatan Candi Laras Utara Kabupaten Tapin'],

            // BLUD / UPTD (62-63)
            ['kategori' => 'BLUD / UPTD', 'is_plt' => false, 'jabatan' => 'Direktur', 'nama_instansi' => 'BLUD Datu Sanggul Kabupaten Tapin'],
            ['kategori' => 'BLUD / UPTD', 'is_plt' => false, 'jabatan' => 'Kepala', 'nama_instansi' => 'UPTD Puskesmas se-Kabupaten Tapin'],
        ];

        foreach ($items as $index => $item) {
            TujuanSurat::updateOrCreate(
                ['nama_instansi' => $item['nama_instansi']],
                [
                    'kategori' => $item['kategori'],
                    'is_plt' => $item['is_plt'],
                    'jabatan' => $item['jabatan'],
                    'urutan' => $index + 1,
                    'is_active' => true,
                ]
            );
        }
    }
}
