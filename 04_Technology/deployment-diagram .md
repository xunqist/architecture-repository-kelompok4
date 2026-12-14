# Deployment Diagram 

Pustaka Nusa dijalankan sebagai layanan cloud. Tidak ada server di sekolah; sekolah hanya memakai browser. Aplikasi dan database berjalan sebagai dua layanan dalam satu project Railway. Staging sudah berjalan di `https://architecture-repository-kelompok4-production.up.railway.app` (region US East, 1 replika).

## Diagram

```
 Perangkat sekolah (browser)
          |
          | HTTPS 443
          v
 +--------------------- Project Railway ----------------------+
 |  Edge Railway (domain publik + sertifikat HTTPS)           |
 |          |                                                 |
 |          | HTTP, port 80                                   |
 |          v                                                 |
 |  Layanan aplikasi  (Dockerfile, PHP 8.3 + Apache, Laravel 12)
 |     |  \__ Volume: /var/www/html/storage/app               |
 |     |                                                      |
 |     | TCP 3306, jaringan privat                            |
 |     v                                                      |
 |  Layanan MySQL (tanpa alamat publik)                       |
 +------------------------------------------------------------+
          ^
          | build otomatis dari branch main
     Repository GitHub
```

## Penjelasan node

| Node | Isi | Spesifikasi | Status |
|---|---|---|---|
| Perangkat sekolah | Browser | Tanpa instalasi, tanpa port dibuka | Tetap |
| Edge Railway | Penerima HTTPS dan domain publik | Disediakan platform | Aktif |
| Layanan aplikasi | Image dari `Dockerfile` repository: Apache + PHP 8.3, Laravel 12 | Sumber daya diatur Railway menurut pemakaian | Berjalan di staging |
| Volume | Berkas unggahan (foto kartu anggota, sampul buku, foto profil) | Dipasang di `/var/www/html/storage/app` | Terpasang; bertahan setelah deploy ulang (SEC-39) |
| Layanan MySQL | Satu database untuk satu sekolah | MySQL terkelola Railway; aplikasi memakai akun terbatas `pustaka_app` | Berjalan di staging |
| Penyimpanan backup | Salinan dump database, di luar Railway (Google Drive tim) | Berkas tidak disimpan di GitHub | Cara dan jadwal di P15 |
| GitHub | Sumber kode | Perubahan di `main` memicu build dan deploy | Aktif |

## Jalur komunikasi

| Dari | Ke | Protokol dan port | Keterangan |
|---|---|---|---|
| Browser | Edge Railway | HTTPS 443 | Satu-satunya jalur dari internet |
| Edge Railway | Layanan aplikasi | HTTP 80 | Port yang dilayani Apache di container |
| Layanan aplikasi | Layanan MySQL | TCP 3306, jaringan privat | Tidak lewat internet |
| Komputer tim | Layanan MySQL | TCP 3306 lewat koneksi sementara | Hanya saat backup atau restore |
| GitHub | Layanan aplikasi | Build otomatis | Image dibangun dari `Dockerfile` |
| Tim | Dashboard dan CLI Railway | HTTPS | Akun memakai autentikasi dua langkah (SEC-04) |

## Catatan
1. Firewall, SSH, dan sistem operasi server dikelola Railway, bukan tim (SEC-01 sampai 03, 06, 09, 11, 12).
2. Layanan MySQL tidak punya alamat publik; pengecekan ada di SEC-07.\
3. Pilihan A (ADR-001): tiap sekolah tambahan memakai satu layanan aplikasi dan satu domain sendiri. Pada MVP hanya ada satu sekolah (SMA Negeri 9 Kota Jambi), jadi diagram di atas berlaku apa adanya.
4. Uji isolasi antar sekolah (SEC-26) memakai pembatasan hak akun database per sekolah; uji dengan sekolah kedua dikerjakan sebelum sekolah kedua didaftarkan.
