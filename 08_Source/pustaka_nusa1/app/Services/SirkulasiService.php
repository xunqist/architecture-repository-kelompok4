<?php

namespace App\Services;

use App\Models\AturanSirkulasi;
use App\Models\Denda;
use App\Models\DetailPeminjaman;
use App\Models\Eksemplar;
use App\Models\Keanggotaan;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SirkulasiService
{
    /**
     * Buat peminjaman + detail_peminjaman + ubah status eksemplar dalam satu transaksi.
     *
     * @param  array<int,string>  $kodeBarcode
     */
    public function pinjam(Keanggotaan $keanggotaan, array $kodeBarcode, User $petugas, ?Carbon $tanggal = null, ?string $catatan = null): Peminjaman
    {
        $kodeBarcode = array_values(array_unique(array_filter(array_map('trim', $kodeBarcode))));
        if ($kodeBarcode === []) {
            throw new SirkulasiException('Isi minimal satu kode eksemplar.');
        }
        if ($keanggotaan->status !== 'Aktif') {
            throw new SirkulasiException('Keanggotaan siswa ini tidak aktif.');
        }

        $aturan = AturanSirkulasi::berlaku();
        if (! $aturan) {
            throw new SirkulasiException('Belum ada aturan sirkulasi yang aktif. Atur dulu di menu Aturan Sirkulasi.');
        }

        $tanggal = ($tanggal ?? now())->copy()->startOfDay();

        return DB::transaction(function () use ($keanggotaan, $kodeBarcode, $petugas, $tanggal, $catatan, $aturan) {
            $sedangDipinjam = DetailPeminjaman::aktif()
                ->whereHas('peminjaman', fn ($q) => $q->where('id_keanggotaan', $keanggotaan->id_keanggotaan))
                ->count();

            if ($sedangDipinjam + count($kodeBarcode) > $aturan->maks_buku_pinjam) {
                throw new SirkulasiException(sprintf(
                    'Batas pinjam %d buku terlampaui (sedang meminjam %d).',
                    $aturan->maks_buku_pinjam,
                    $sedangDipinjam
                ));
            }

            $eksemplar = Eksemplar::with('buku.jenisKoleksi')
                ->whereIn('kode_barcode', $kodeBarcode)
                ->lockForUpdate()
                ->get()
                ->keyBy('kode_barcode');

            foreach ($kodeBarcode as $kode) {
                $e = $eksemplar->get($kode);
                if (! $e) {
                    throw new SirkulasiException("Kode eksemplar {$kode} tidak ditemukan.");
                }
                if ($e->status !== 'Tersedia') {
                    throw new SirkulasiException("Eksemplar {$kode} tidak tersedia (status: {$e->status}).");
                }
                if (! $e->buku->jenisKoleksi->dapat_dipinjam) {
                    throw new SirkulasiException("Eksemplar {$kode} berjenis {$e->buku->jenisKoleksi->nama_jenis} dan hanya boleh dibaca di tempat.");
                }
            }

            $peminjaman = Peminjaman::create([
                'kode_peminjaman' => 'PJM'.$tanggal->format('ymd').strtoupper(Str::random(5)),
                'id_keanggotaan' => $keanggotaan->id_keanggotaan,
                'id_user' => $petugas->id,
                'tanggal_pinjam' => $tanggal->toDateString(),
                'catatan' => $catatan,
            ]);

            foreach ($eksemplar as $e) {
                DetailPeminjaman::create([
                    'id_peminjaman' => $peminjaman->id_peminjaman,
                    'id_eksemplar' => $e->id_eksemplar,
                    'id_aturan_sirkulasi' => $aturan->id_aturan_sirkulasi,
                    'tanggal_jatuh_tempo' => $tanggal->copy()->addDays($aturan->masa_pinjam_hari)->toDateString(),
                ]);
                $e->update(['status' => 'Dipinjam']);
            }

            return $peminjaman->load('detail.eksemplar.buku');
        });
    }

    /**
     * Proses pengembalian satu eksemplar: pengembalian + status eksemplar + denda otomatis.
     */
    public function kembalikan(DetailPeminjaman $detail, User $petugas, string $kondisi = 'Baik', ?Carbon $tanggal = null): Pengembalian
    {
        if (! in_array($kondisi, Eksemplar::KONDISI, true)) {
            throw new SirkulasiException('Kondisi pengembalian tidak valid.');
        }

        $tanggal = ($tanggal ?? now())->copy()->startOfDay();

        return DB::transaction(function () use ($detail, $petugas, $kondisi, $tanggal) {
            $detail = DetailPeminjaman::with(['aturan', 'eksemplar'])->lockForUpdate()->findOrFail($detail->id_detail_peminjaman);

            if ($detail->pengembalian()->exists()) {
                throw new SirkulasiException('Eksemplar ini sudah dikembalikan.');
            }

            if ($detail->eksemplar->status !== 'Dipinjam') {
                throw new SirkulasiException(
                    'Eksemplar tidak dalam status Dipinjam.'
                );
            }

            $aturan = $detail->aturan; // aturan saat transaksi, bukan aturan terbaru
            $hari = DendaCalculator::hariTerlambat($detail->tanggal_jatuh_tempo, $tanggal, $aturan->hari_toleransi);

            $pengembalian = Pengembalian::create([
                'id_detail_peminjaman' => $detail->id_detail_peminjaman,
                'id_user' => $petugas->id,
                'tanggal_kembali' => $tanggal->toDateString(),
                'hari_terlambat' => $hari,
                'kondisi_kembali' => $kondisi,
            ]);

            $detail->eksemplar->update([
                'kondisi' => $kondisi,
                'status' => match ($kondisi) {
                    'Hilang' => 'Hilang',
                    'Rusak Berat' => 'Dalam Perbaikan',
                    default => 'Tersedia',
                },
            ]);

            if ($hari > 0) {
                Denda::create([
                    'id_pengembalian' => $pengembalian->id_pengembalian,
                    'jenis_denda' => 'Terlambat',
                    'jumlah_denda' => DendaCalculator::denda($hari, $aturan->tarif_denda_per_hari, $aturan->denda_maksimal),
                    'keterangan' => "Terlambat {$hari} hari.",
                ]);
            }

            if ($kondisi === 'Rusak Berat') {
                Denda::create([
                    'id_pengembalian' => $pengembalian->id_pengembalian,
                    'jenis_denda' => 'Rusak',
                    'jumlah_denda' => $aturan->denda_rusak,
                    'keterangan' => 'Buku kembali dalam kondisi rusak berat.',
                ]);
            } elseif ($kondisi === 'Hilang') {
                Denda::create([
                    'id_pengembalian' => $pengembalian->id_pengembalian,
                    'jenis_denda' => 'Hilang',
                    'jumlah_denda' => $aturan->denda_hilang,
                    'keterangan' => 'Buku dilaporkan hilang.',
                ]);
            }

            return $pengembalian->load('denda');
        });
    }
}
