
-- ============================================================
-- PENGUJIAN TRANSAKSI PEMINJAMAN
-- Database : pustaka_nusa
-- Tanggal  : 9 Desember 2026
--
-- Tujuan:
--   1. Menguji COMMIT transaksi peminjaman multi-tabel.
--   2. Menguji ROLLBACK transaksi peminjaman multi-tabel.
--
-- Tabel yang terlibat:
--   - peminjaman
--   - detail_peminjaman
--   - eksemplar
--
-- Data pengujian:
--   id_keanggotaan      : 1
--   id_user             : 5
--   id_aturan_sirkulasi : 1
--   masa_pinjam         : 7 hari
--
-- CATATAN:
--   Jalankan seluruh bagian transaksi sekaligus.
--   COMMIT menyimpan data secara permanen.
--   ROLLBACK membatalkan seluruh perubahan transaksi.
--   Jangan menjalankan ulang COMMIT tanpa memeriksa
--   ketersediaan eksemplar dan data pengujian.
-- ============================================================


-- ============================================================
-- BAGIAN 1. PEMERIKSAAN ANGGOTA AKTIF
-- ============================================================

SELECT
    k.id_keanggotaan,
    k.nomor_kartu,
    a.id_user,
    u.name AS nama_user,
    k.status AS status_keanggotaan
FROM keanggotaan k
JOIN anggota a ON a.id_anggota = k.id_anggota
JOIN users u ON u.id = a.id_user
WHERE k.status = 'Aktif'
  AND u.aktif = 1
LIMIT 10;


-- ============================================================
-- BAGIAN 2. PEMERIKSAAN ATURAN SIRKULASI
-- ============================================================

SELECT
    id_aturan_sirkulasi,
    nama_aturan,
    masa_pinjam_hari,
    maks_buku_pinjam,
    aktif
FROM aturan_sirkulasi
WHERE id_aturan_sirkulasi = 1
  AND aktif = 1;


-- ============================================================
-- BAGIAN 3. PENGUJIAN TRANSAKSI COMMIT
--
-- Hasil pengujian terakhir:
--   id_peminjaman : 66
--   id_eksemplar  : 5
--   jatuh tempo   : 16 Desember 2026
--   status        : Dipinjam
-- ============================================================

START TRANSACTION;

-- Memilih satu eksemplar yang masih tersedia.
SET @id_eksemplar_commit = (
    SELECT id_eksemplar
    FROM eksemplar
    WHERE status = 'Tersedia'
    ORDER BY id_eksemplar
    LIMIT 1
);

-- Membuat data peminjaman.
INSERT INTO peminjaman
    (kode_peminjaman, id_keanggotaan, id_user, tanggal_pinjam, catatan)
VALUES
    (
        CONCAT('UJI-COMMIT-', DATE_FORMAT(NOW(), '%Y%m%d%H%i%s')),
        1,
        5,
        CURDATE(),
        'Data pengujian transaksi COMMIT'
    );

SET @id_peminjaman_commit = LAST_INSERT_ID();

-- Membuat detail peminjaman.
INSERT INTO detail_peminjaman
    (id_peminjaman, id_eksemplar, id_aturan_sirkulasi, tanggal_jatuh_tempo)
VALUES
    (
        @id_peminjaman_commit,
        @id_eksemplar_commit,
        1,
        DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    );

-- Mengubah status eksemplar.
UPDATE eksemplar
SET status = 'Dipinjam'
WHERE id_eksemplar = @id_eksemplar_commit
  AND status = 'Tersedia';

-- Menyimpan seluruh perubahan transaksi.
COMMIT;

-- Memverifikasi hasil COMMIT.
SELECT
    p.id_peminjaman,
    p.kode_peminjaman,
    dp.id_eksemplar,
    dp.tanggal_jatuh_tempo,
    e.status AS status_eksemplar
FROM peminjaman p
JOIN detail_peminjaman dp
    ON dp.id_peminjaman = p.id_peminjaman
JOIN eksemplar e
    ON e.id_eksemplar = dp.id_eksemplar
WHERE p.id_peminjaman = @id_peminjaman_commit;


-- ============================================================
-- BAGIAN 4. PENGUJIAN TRANSAKSI ROLLBACK
--
-- Tujuan:
--   Memastikan seluruh perubahan dibatalkan.
-- ============================================================

-- Memilih eksemplar lain yang masih tersedia.
SET @id_eksemplar_rollback = (
    SELECT id_eksemplar
    FROM eksemplar
    WHERE status = 'Tersedia'
    ORDER BY id_eksemplar
    LIMIT 1
);

SET @kode_rollback = CONCAT(
    'UJI-ROLLBACK-',
    DATE_FORMAT(NOW(), '%Y%m%d%H%i%s')
);

START TRANSACTION;

-- Membuat data peminjaman sementara.
INSERT INTO peminjaman
    (kode_peminjaman, id_keanggotaan, id_user, tanggal_pinjam, catatan)
VALUES
    (
        @kode_rollback,
        1,
        5,
        CURDATE(),
        'Data pengujian transaksi ROLLBACK'
    );

SET @id_peminjaman_rollback = LAST_INSERT_ID();

-- Membuat detail peminjaman sementara.
INSERT INTO detail_peminjaman
    (id_peminjaman, id_eksemplar, id_aturan_sirkulasi, tanggal_jatuh_tempo)
VALUES
    (
        @id_peminjaman_rollback,
        @id_eksemplar_rollback,
        1,
        DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    );

-- Mengubah status eksemplar sementara.
UPDATE eksemplar
SET status = 'Dipinjam'
WHERE id_eksemplar = @id_eksemplar_rollback
  AND status = 'Tersedia';

-- Memeriksa data sebelum ROLLBACK.
SELECT
    p.id_peminjaman,
    p.kode_peminjaman,
    dp.id_eksemplar,
    e.status AS status_eksemplar
FROM peminjaman p
JOIN detail_peminjaman dp
    ON dp.id_peminjaman = p.id_peminjaman
JOIN eksemplar e
    ON e.id_eksemplar = dp.id_eksemplar
WHERE p.id_peminjaman = @id_peminjaman_rollback;

-- Membatalkan seluruh perubahan transaksi.
ROLLBACK;

-- Memastikan data peminjaman tidak tersimpan.
SELECT
    COUNT(*) AS jumlah_data_peminjaman
FROM peminjaman
WHERE kode_peminjaman = @kode_rollback;

-- Memastikan status eksemplar kembali seperti semula.
SELECT
    id_eksemplar,
    status
FROM eksemplar
WHERE id_eksemplar = @id_eksemplar_rollback;


-- ============================================================
-- BAGIAN 5. KESIMPULAN
--
-- COMMIT:
--   Data peminjaman dan detail tersimpan secara permanen.
--   Status eksemplar berubah menjadi 'Dipinjam'.
--
-- ROLLBACK:
--   Data peminjaman dan detail dibatalkan.
--   Status eksemplar kembali menjadi 'Tersedia'.
--
-- Pengujian membuktikan transaksi multi-tabel pada
-- database pustaka_nusa menggunakan COMMIT dan ROLLBACK.
-- ============================================================
