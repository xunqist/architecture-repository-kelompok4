<?php

namespace Database\Seeders;

use App\Models\Anggota;
use App\Models\Denda;
use App\Models\Eksemplar;
use App\Models\Keanggotaan;
use App\Models\Kelas;
use App\Models\Peran;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\SirkulasiService;
use Illuminate\Database\Seeder;

/**
 * Data contoh: 38 anggota + keanggotaan tahun ajaran aktif, 3 akun siswa,
 * 30 pengembalian (12 terlambat/berdenda) dan 28 pinjaman aktif.
 * Semua transaksi dibuat lewat SirkulasiService, jadi aturan dan denda sama dengan produksi.
 */
class DemoDataSeeder extends Seeder
{
    public function run(SirkulasiService $sirkulasi): void
    {
        $ta = TahunAjaran::aktif();
        $petugas = User::where('email', 'admin@perpus.test')->firstOrFail();
        $kelas = Kelas::where('id_tahun_ajaran', $ta->id_tahun_ajaran)->orderBy('id_kelas')->get();

        $keanggotaan = $this->buatAnggota($ta, $kelas);
        $this->buatAkunSiswa();

        $pool = Eksemplar::where('status', 'Tersedia')
            ->whereHas('buku.jenisKoleksi', fn ($q) => $q->where('dapat_dipinjam', true))
            ->orderBy('id_eksemplar')->pluck('kode_barcode')->all();

        $ambil = function (int $n) use (&$pool): string {
            $idx = ($n * 7) % count($pool);
            $kode = $pool[$idx];
            array_splice($pool, $idx, 1);

            return $kode;
        };

        // 30 riwayat pengembalian; 12 pertama terlambat 2-5 hari.
        for ($i = 0; $i < 30; $i++) {
            $kembali = now()->startOfMonth()->addDays($i % now()->day)->startOfDay();
            $lama = $i < 12 ? 9 + ($i % 4) : 4 + ($i % 3);

            $peminjaman = $sirkulasi->pinjam($keanggotaan[$i], [$ambil($i)], $petugas, $kembali->copy()->subDays($lama));
            $kondisi = match ($i) {
                7 => 'Rusak Berat',
                11 => 'Hilang',
                default => 'Baik',
            };
            $pengembalian = $sirkulasi->kembalikan($peminjaman->detail->first(), $petugas, $kondisi, $kembali);

            if ($i % 3 === 0) {
                Denda::where('id_pengembalian', $pengembalian->id_pengembalian)->update([
                    'status_bayar' => 'Dibayar',
                    'tanggal_bayar' => $kembali->toDateString(),
                    'id_user' => $petugas->id,
                ]);
            }
        }

        // 28 pinjaman aktif; sebagian sudah lewat jatuh tempo.
        for ($i = 0; $i < 28; $i++) {
            $sirkulasi->pinjam(
                $keanggotaan[$i],
                [$ambil($i + 30)],
                $petugas,
                now()->subDays(3 + ($i % 12))->startOfDay()
            );
        }
    }

    /** @return array<int,Keanggotaan> */
    private function buatAnggota(TahunAjaran $ta, $kelas): array
    {
        $calon = [
            ['Alya Putri Maharani', 'Perempuan'], ['Bagas Pratama', 'Laki-laki'], ['Citra Lestari', 'Perempuan'],
            ['Dimas Saputra', 'Laki-laki'], ['Elsa Nuraini', 'Perempuan'], ['Farhan Maulana', 'Laki-laki'],
            ['Gita Savitri', 'Perempuan'], ['Hanif Ramadhan', 'Laki-laki'], ['Intan Permata Sari', 'Perempuan'],
            ['Jovan Alfarizi', 'Laki-laki'], ['Kezia Anindita', 'Perempuan'], ['Luthfi Hakim', 'Laki-laki'],
            ['Maya Salsabila', 'Perempuan'], ['Naufal Rizki', 'Laki-laki'], ['Olivia Cahyani', 'Perempuan'],
            ['Pandu Prakoso', 'Laki-laki'], ['Qonita Azzahra', 'Perempuan'], ['Rafi Akbar', 'Laki-laki'],
            ['Salma Nabila', 'Perempuan'], ['Tegar Aditya', 'Laki-laki'], ['Ulfah Khairunnisa', 'Perempuan'],
            ['Vino Kurniawan', 'Laki-laki'], ['Wulan Anggraini', 'Perempuan'], ['Xavier Pramana', 'Laki-laki'],
            ['Yasmin Aulia', 'Perempuan'], ['Zaki Fadillah', 'Laki-laki'], ['Anisa Rahmadani', 'Perempuan'],
            ['Bima Setyawan', 'Laki-laki'], ['Caca Amelia', 'Perempuan'], ['Daffa Alamsyah', 'Laki-laki'],
            ['Erina Putri', 'Perempuan'], ['Fikri Hidayat', 'Laki-laki'], ['Ghina Azzahra', 'Perempuan'],
            ['Hafiz Alamsyah', 'Laki-laki'], ['Ira Melati', 'Perempuan'], ['Jihan Kamilah', 'Perempuan'],
            ['Kevin Maulana', 'Laki-laki'], ['Lina Oktaviani', 'Perempuan'],
        ];

        $alamat = [
            'Jl. Berdikari, Payo Selincah', 'Jl. Sunan Giri, Simpang III Sipin', 'Jl. Kol. Amir Hamzah, Selamat',
            'Jl. Pangeran Hidayat, Paal Lima', 'Jl. Lingkar Barat, Kenali Besar', 'Jl. Patimura, Beliung',
            'Jl. Depati Parbo, Bagan Pete', 'Jl. Kapt. Pattimura, Mayang Mangurai', 'Jl. HOS Cokroaminoto, Suka Karya',
            'Jl. Abdul Rahman Saleh, Legok', 'Jl. Sunan Ampel, Murni', 'Jl. A. Thalib, Telanaipura',
            'Jl. Piere Tendean, Telanaipura', 'Jl. Dr. Sumbiyono, Jelutung', 'Jl. Hayam Wuruk, Jelutung',
            'Jl. Gajah Mada, Jelutung', 'Jl. Amangkurat, Tanjung Pinang', 'Jl. Raden Mattaher, Sulanjana',
            'Jl. Slamet Riyadi, Solok Sipin', 'Jl. Sumantri Brojonegoro, Sungai Putri', 'Jl. Prof. Dr. M. Yamin, Payo Lebar',
            'Jl. Sultan Thaha, Pasar Jambi', 'Jl. Dr. Sutomo, Pasar Jambi', 'Jl. Orang Kayo Pingai, Talang Banjar',
            'Jl. Raden Fatah, Seberang Kota', 'Jl. KH. Ibrahim, Olak Kemang', 'Jl. Guru Muchtar, Tanjung Johor',
            'Jl. Sunan Bonang, Tahtul Yaman', 'Jl. Sultan Syahril, Talang Bakung', 'Jl. Lingkar Selatan, Paal Merah',
            'Jl. Soekarno Hatta, Pasir Putih', 'Jl. Karya Bakti, Wijaya Pura', 'Jl. Adityawarman, Thehok',
            'Jl. Slamet Riyadi, Rajawali', 'Jl. R. Wijaya, Pakuan Baru', 'Jl. Basuki Rahmat, Paal Lima',
            'Jl. Sunan Kalijaga, Rawa Sari', 'Jl. Ismail Malik, Kenali Asam',
        ];

        $hasil = [];
        foreach ($calon as $i => [$nama, $jk]) {
            $urut = $i + 1;
            $anggota = Anggota::updateOrCreate(['nis' => '260'.str_pad((string) $urut, 5, '0', STR_PAD_LEFT)], [
                'kode_anggota' => sprintf('AGT-%04d', $urut),
                'nama' => $nama,
                'jenis_kelamin' => $jk,
                'alamat' => $alamat[$i],
            ]);

            $hasil[$i] = Keanggotaan::updateOrCreate(
                ['id_anggota' => $anggota->id_anggota, 'id_tahun_ajaran' => $ta->id_tahun_ajaran],
                [
                    'id_kelas' => $kelas[$i % $kelas->count()]->id_kelas,
                    'nomor_kartu' => sprintf('KRT-%s-%04d', substr($ta->kode_tahun_ajaran, 0, 4), $urut),
                    'status' => 'Aktif',
                ]
            );
        }

        return $hasil;
    }


    /** Tiga akun siswa demo; anggota lain bisa mendaftar sendiri lewat NIS. */
    private function buatAkunSiswa(): void
    {
        $password = config('demo.password');

        if (! is_string($password) || $password === '') {
            throw new \RuntimeException(
                'PASSWORD_DEMO belum diatur pada environment.'
            );
        }

        $idPeran = Peran::where('kode_peran', 'SISWA')->value('id_peran');

        foreach ([1, 2, 3] as $urut) {
            $anggota = Anggota::where(
                'nis',
                '260'.str_pad((string) $urut, 5, '0', STR_PAD_LEFT)
            )->first();

            $user = User::updateOrCreate(['email' => "siswa{$urut}@perpus.test"], [
                'id_peran' => $idPeran,
                'name' => $anggota->nama,
                'no_hp' => '0812700000'.$urut,
                'password' => $password,
                'aktif' => true,
            ]);

            $anggota->update(['id_user' => $user->id]);
        }
    }
}
