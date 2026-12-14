# Topologi Final — Pustaka Nusa

Menetapkan rancangan teknologi target Pustaka Nusa: layanan di cloud yang dipakai perpustakaan sekolah lewat browser. Layanan dijalankan tim Pustaka Nusa di Railway, sehingga sekolah tidak perlu membeli server.

## Diagram topologi

```mermaid
%%{init: {"flowchart": {"curve": "step"}}}%%
flowchart LR
  subgraph SA["Sekolah A (MVP: SMA Negeri 9 Kota Jambi)"]
    A1["Pustakawan, Kepala, Siswa<br/>(browser)"]
  end
  subgraph SB["Sekolah B dan seterusnya (bila ada)"]
    B1["Pustakawan, Kepala, Siswa<br/>(browser)"]
  end
  NET(("Internet<br/>HTTPS 443"))
  GH["Repository GitHub<br/>branch main"]
  TIM["Tim Pustaka Nusa<br/>dashboard dan CLI Railway"]
  subgraph RW["Project Railway - Pustaka Nusa"]
    EDGE["Domain publik + HTTPS<br/>(disediakan platform)"]
    APP["Layanan aplikasi Sekolah A<br/>Laravel 12, Apache + PHP 8.3"]
    VOL[("Volume<br/>berkas unggahan")]
    DB[("Layanan MySQL<br/>database Sekolah A<br/>jaringan privat saja")]
    APPB["Layanan aplikasi, domain, dan database<br/>Sekolah B (ditambah bila ada sekolah baru)"]
  end
  BK[("Backup berkala<br/>di luar Railway")]
  A1 --> NET
  B1 -.-> NET
  NET --> EDGE
  EDGE --> APP
  EDGE -.-> APPB
  GH -- "build dari Dockerfile" --> APP
  APP --> VOL
  APP -- "jaringan privat" --> DB
  TIM -- "akses terkelola" --> APP
  TIM -- "akses terkelola" --> DB
  DB -. "dump berkala" .-> BK
```

Garis putus-putus menunjukkan yang belum ada: sekolah kedua dan seterusnya.

## Komponen

| Komponen | Fungsi | Status |
|---|---|---|
| Browser di perangkat sekolah | Satu-satunya yang dibutuhkan sekolah | Tetap |
| Domain publik dan HTTPS | Alamat akses dan enkripsi lalu lintas | Disediakan Railway; aktif di staging |
| Layanan aplikasi | Menjalankan Laravel 12 dari `Dockerfile` repository (Apache, PHP 8.3); login, peran, logika aplikasi | Berjalan di staging |
| Volume | Menyimpan berkas unggahan agar tidak hilang saat deploy | Terpasang di `/var/www/html/storage/app` |
| Layanan MySQL | Basis data satu sekolah; hanya dapat dicapai lewat jaringan privat | Berjalan di staging |
| Backup berkala | Dump database di penyimpanan di luar Railway; uji restore di P15 | Cara dan jadwal di P15 |
| Repository GitHub | Sumber kode; perubahan di `main` memicu build | Aktif |
| Tim Pustaka Nusa | Pemeliharaan lewat dashboard dan CLI Railway dengan akun berautentikasi dua langkah | Aktif |

## Akses menurut peran

| Peran | Perangkat | Akses |
|---|---|---|
| Anggota (siswa) | Ponsel atau komputer sekolah | Cari katalog, lihat status buku dan kartu sendiri |
| Admin (pustakawan) | PC/laptop perpustakaan | Kelola anggota, buku, peminjaman, pengembalian, denda |
| Kepala perpustakaan | PC/laptop | Laporan, audit log, dan pengelolaan akun |
| Tim Pustaka Nusa | Laptop tim | Pemeliharaan platform; tidak mengakses data sekolah secara rutin |

## Pemisahan data antar sekolah

Keputusannnya Pilihan A, di manasatu salinan aplikasi per sekolah (ADR-001). Aplikasi saat ini memakai satu database sesuai variabel lingkungan dan belum punya kode untuk berpindah database, sehingga Pilihan A tidak memerlukan kode baru dan isolasinya paling kuat.

| Aspek | Pilihan A (dipakai) | Pilihan B (tidak dipakai) |
|---|---|---|
| Cara kerja | Kode yang sama dipasang berulang, tiap sekolah dengan variabel dan database sendiri | Satu aplikasi memilih database sesuai sekolah yang login |
| Kode baru | Tidak perlu | Perlu |
| Isolasi | Proses, konfigurasi, dan hak akun database terpisah | Bergantung pada logika aplikasi |
| Biaya | Naik per sekolah (± US$6 per bulan, perkiraan kasar) | Lebih hemat |
| Sekolah baru | Duplikasi layanan, buat database, isi variabel | Buat database dan daftarkan sekolah |

Pada MVP hanya ada satu sekolah (SMA Negeri 9 Kota Jambi). Isolasi dibuktikan lewat akun database yang hanya berhak pada database sekolahnya (SEC-26). Uji akses lintas sekolah dikerjakan sebelum sekolah kedua didaftarkan.

## Keterkaitan dengan backlog dan KPI

| Elemen | Terkait |
|---|---|
| Database terpisah per sekolah | F01 (Must), KPI K3, DoD 3.1 no. 6 |
| Login dan peran | F01, DoD 3.1 no. 5 |
| Akses dari laptop dan ponsel | DoD 3.1 no. 4 |
| Backup dan restore | F10, uji restore P15 |
| Keycloak/SSO tidak dipakai | F17 (Won't) |

## Perubahan dari kondisi as-is dan rancangan lama

1. Server tidak lagi di sekolah; switch, UPS, dan media backup lokal tidak diperlukan di sisi sekolah.
2. Dari buku kertas (as-is) menjadi basis data terpusat di cloud.
3. Dibanding rancangan lama: VPS Ubuntu, Apache yang dikelola tim, UFW, dan SSH diganti Railway; satu aplikasi untuk banyak sekolah diganti satu salinan aplikasi per sekolah; jumlah sekolah pada MVP menjadi satu.

## Lingkungan

| Lingkungan | Tempat | Status |
|---|---|---|
| Staging | Project Railway masa trial, alamat `.up.railway.app` | Berjalan |
| Produksi | Project atau environment Railway terpisah, paket Hobby | Dibuat bila ada sekolah pengguna; biaya di `tco-12-bulan.md` |

Kedua lingkungan memakai susunan yang sama. Versi PHP di Railway 8.3 (dari `Dockerfile`), sedangkan komputer Programmer memakai PHP 8.2.12; perbedaan ini sudah dicatat dan tidak memengaruhi syarat Laravel 12.
