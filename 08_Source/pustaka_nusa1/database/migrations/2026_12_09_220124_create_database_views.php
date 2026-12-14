<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. VIEW eksemplar
        DB::statement(<<<'VIEW_SQL'
            CREATE OR REPLACE ALGORITHM=UNDEFINED
            SQL SECURITY INVOKER
            VIEW v_eksemplar AS
            SELECT
                e.id_eksemplar AS id_eksemplar,
                e.kode_barcode AS kode_barcode,
                e.kondisi AS kondisi,
                e.status AS status,
                b.id_buku AS id_buku,
                b.judul AS judul,
                b.nomor_panggil AS nomor_panggil,
                k.nama_kategori AS nama_kategori,
                k.rak AS kode_rak
            FROM eksemplar e
            JOIN buku b
                ON b.id_buku = e.id_buku
            JOIN kategori k
                ON k.id_kategori = b.id_kategori
        VIEW_SQL);

        // 2. VIEW kelas
        DB::statement(<<<'VIEW_SQL'
            CREATE OR REPLACE ALGORITHM=UNDEFINED
            SQL SECURITY INVOKER
            VIEW v_kelas AS
            SELECT
                k.id_kelas AS id_kelas,
                k.id_tahun_ajaran AS id_tahun_ajaran,
                ta.kode_tahun_ajaran AS kode_tahun_ajaran,
                k.tingkat AS tingkat,
                k.jurusan AS kode_jurusan,
                k.nomor_rombel AS nomor_rombel,
                CONCAT(
                    k.tingkat, ' ',
                    k.jurusan, ' ',
                    k.nomor_rombel
                ) AS nama_kelas
            FROM kelas k
            JOIN tahun_ajaran ta
                ON ta.id_tahun_ajaran = k.id_tahun_ajaran
        VIEW_SQL);

        // 3. VIEW keanggotaan
        DB::statement(<<<'VIEW_SQL'
            CREATE OR REPLACE ALGORITHM=UNDEFINED
            SQL SECURITY INVOKER
            VIEW v_keanggotaan AS
            SELECT
                ka.id_keanggotaan AS id_keanggotaan,
                ka.nomor_kartu AS nomor_kartu,
                ka.status AS status,
                a.id_anggota AS id_anggota,
                a.kode_anggota AS kode_anggota,
                a.nis AS nis,
                a.nama AS nama,
                k.id_kelas AS id_kelas,
                CONCAT(
                    k.tingkat, ' ',
                    k.jurusan, ' ',
                    k.nomor_rombel
                ) AS nama_kelas,
                ta.id_tahun_ajaran AS id_tahun_ajaran,
                ta.kode_tahun_ajaran AS kode_tahun_ajaran
            FROM keanggotaan ka
            JOIN anggota a
                ON a.id_anggota = ka.id_anggota
            JOIN kelas k
                ON k.id_kelas = ka.id_kelas
            JOIN tahun_ajaran ta
                ON ta.id_tahun_ajaran = ka.id_tahun_ajaran
        VIEW_SQL);

        // 4. VIEW peminjaman aktif
        // v_keanggotaan harus dibuat lebih dahulu.
        DB::statement(<<<'VIEW_SQL'
            CREATE OR REPLACE ALGORITHM=UNDEFINED
            SQL SECURITY INVOKER
            VIEW v_peminjaman_aktif AS
            SELECT
                p.id_peminjaman AS id_peminjaman,
                p.kode_peminjaman AS kode_peminjaman,
                p.tanggal_pinjam AS tanggal_pinjam,
                dp.id_detail_peminjaman AS id_detail_peminjaman,
                dp.tanggal_jatuh_tempo AS tanggal_jatuh_tempo,
                e.kode_barcode AS kode_barcode,
                b.judul AS judul,
                va.nama AS nama,
                va.nama_kelas AS nama_kelas
            FROM detail_peminjaman dp
            JOIN peminjaman p
                ON p.id_peminjaman = dp.id_peminjaman
            JOIN eksemplar e
                ON e.id_eksemplar = dp.id_eksemplar
            JOIN buku b
                ON b.id_buku = e.id_buku
            JOIN v_keanggotaan va
                ON va.id_keanggotaan = p.id_keanggotaan
            LEFT JOIN pengembalian pg
                ON pg.id_detail_peminjaman = dp.id_detail_peminjaman
            WHERE pg.id_pengembalian IS NULL
        VIEW_SQL);

        // 5. VIEW pengembalian
        DB::statement(<<<'VIEW_SQL'
            CREATE OR REPLACE ALGORITHM=UNDEFINED
            SQL SECURITY INVOKER
            VIEW v_pengembalian AS
            SELECT
                pg.id_pengembalian AS id_pengembalian,
                pg.id_detail_peminjaman AS id_detail_peminjaman,
                pg.tanggal_kembali AS tanggal_kembali,
                pg.kondisi_kembali AS kondisi_kembali,
                dp.tanggal_jatuh_tempo AS tanggal_jatuh_tempo,
                GREATEST(
                    TO_DAYS(pg.tanggal_kembali)
                    - TO_DAYS(dp.tanggal_jatuh_tempo)
                    - ats.hari_toleransi,
                    0
                ) AS hari_terlambat,
                LEAST(
                    GREATEST(
                        TO_DAYS(pg.tanggal_kembali)
                        - TO_DAYS(dp.tanggal_jatuh_tempo)
                        - ats.hari_toleransi,
                        0
                    ) * ats.tarif_denda_per_hari,
                    ats.denda_maksimal
                ) AS estimasi_denda_terlambat
            FROM pengembalian pg
            JOIN detail_peminjaman dp
                ON dp.id_detail_peminjaman = pg.id_detail_peminjaman
            JOIN aturan_sirkulasi ats
                ON ats.id_aturan_sirkulasi = dp.id_aturan_sirkulasi
        VIEW_SQL);
    }

    public function down(): void
    {
        // Hapus VIEW yang bergantung pada VIEW lain terlebih dahulu.
        DB::statement('DROP VIEW IF EXISTS v_pengembalian');
        DB::statement('DROP VIEW IF EXISTS v_peminjaman_aktif');
        DB::statement('DROP VIEW IF EXISTS v_keanggotaan');
        DB::statement('DROP VIEW IF EXISTS v_kelas');
        DB::statement('DROP VIEW IF EXISTS v_eksemplar');
    }
};
