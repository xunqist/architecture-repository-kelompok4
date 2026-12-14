# Changelog

Seluruh perubahan penting pada PUSTAKA NUSA dicatat dalam dokumen ini.

## [1.0.0] - Initial Release

### Added
- Implementasi sistem informasi perpustakaan berbasis web menggunakan Laravel 12.
- Pengelolaan data anggota dan koleksi buku.
- Fitur transaksi sirkulasi perpustakaan.
- Penyimpanan foto anggota secara privat.
- Penambahan database constraints, indexes, dan views.
- Pembatasan percobaan login untuk meningkatkan keamanan autentikasi.
- Validasi status eksemplar dalam proses sirkulasi.

### Changed
- Penyempurnaan aturan peminjaman dan pengembalian.
- Penyempurnaan antarmuka dan pengaturan akses pengguna.
- Penyesuaian validasi dan terjemahan pesan kesalahan.
- Penyempurnaan pengelolaan password akun demo menggunakan konfigurasi environment.

### Security
- Menghilangkan penggunaan password demo yang ditulis langsung dalam kode.
- Menggunakan variabel PASSWORD_DEMO untuk konfigurasi password demo.
- Menambahkan validasi konfigurasi password pada proses seeding.
- Meningkatkan keamanan penyimpanan foto anggota.
- Membatasi percobaan login.

### Deployment
- Menambahkan Dockerfile berbasis PHP 8.3 dan Apache.
- Menyesuaikan konfigurasi aplikasi untuk persiapan deployment Railway.
- Mengoptimalkan instalasi dependensi Composer untuk lingkungan produksi.
