# Opsi Hosting dan Keputusan 

Keputusannya Pustaka Nusa dijalankan di **Railway**. Staging sudah berjalan dan lolos uji keamanan yang relevan.

## Opsi yang dibandingkan

| Aspek | VPS (Biznet Gio NEO Lite) | Railway |
|---|---|---|
| Biaya 12 bulan | ± Rp2.108.000 (VPS Rp1.668.000 + domain dan backup) | Rp2.087.692 (ringan), Rp3.637.178 (sedang), Rp7.281.742 (berat), sudah termasuk backup dan domain |
| Pengelolaan server | Tim mengelola OS, firewall, SSH, Apache, sertifikat, dan pembaruan | Dikelola platform |
| HTTPS | Let's Encrypt, diatur tim | Disediakan platform |
| Deploy | Manual lewat SSH | Otomatis dari GitHub |
| Biaya saat uji | Mulai dari hari pertama | Trial US$5 untuk 30 hari |
| Kendali | Penuh | Terbatas pada fitur Railway |

Rincian hitungan Railway ada di `tco-12-bulan.md`. Railway tidak otomatis lebih murah untuk setahun penuh; keuntungannya ada pada waktu dan tenaga yang tidak habis untuk merawat server.

## Alasan memilih Railway

- Tim tidak perlu mengatur firewall, SSH, dan pembaruan sistem, sehingga kontrol keamanan yang tersisa fokus pada aplikasi dan data.
- Deploy otomatis dari GitHub dan healthcheck sudah tersedia.
- Biaya untuk MVP satu sekolah dengan pemakaian ringan sampai sedang masih wajar, dan perlu ditinjau ulang setelah pemakaian nyata terukur.

## Batasan

- Backup volume otomatis di Railway memerlukan paket berbayar; backup dijalankan tim lewat `mysqldump` (P15).
- Log di paket trial disimpan 7 hari.
- Region yang dipakai US East; kajian lokasi data untuk UU PDP ada di `keamanan-checklist.md`, bagian 9.
