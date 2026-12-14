# Kebutuhan Non-Fungsional (NFR) — Pustaka Nusa


## Daftar NFR

| ID | Kategori | Kebutuhan | Cara verifikasi | Asal |
|---|---|---|---|---|
| NFR-01 | Kinerja | Pencarian katalog selesai ≤ 10 detik | Stopwatch, minimal 5 skenario | KPI K1 |
| NFR-02 | Kinerja | Pencatatan satu peminjaman ≤ 1 menit | Stopwatch pada skenario UAT | KPI K1 |
| NFR-03 | Kapasitas | Melayani 20 pengguna bersamaan per sekolah | Uji beban sederhana pada staging | Target tim; belum divalidasi mitra |
| NFR-04 | Kemudahan pakai | Skor SUS ≥ 68 dan ≥ 90% skenario UAT lulus tanpa bantuan | UAT bersama mitra, kuesioner SUS | KPI K1 |
| NFR-05 | Akurasi | 100% status buku benar dan selisih denda 0 pada ≥ 30 transaksi uji | Bandingkan dengan hitungan manual | KPI K2 |
| NFR-06 | Keterlacakan | 100% perubahan transaksi terekam di audit log | Periksa log terhadap transaksi uji | KPI K2, DoD 3.1 no. 7 |
| NFR-07 | Isolasi data | 0 kebocoran data antar perpustakaan; setiap sekolah memiliki layanan aplikasi dan database sendiri, dan akun aplikasi hanya berhak atas database sekolahnya | Periksa hak akun database (`SHOW GRANTS`); uji akses lintas sekolah sebelum sekolah kedua didaftarkan | KPI K3, DoD 3.1 no. 6 |
| NFR-08 | Fleksibilitas | Perpustakaan baru dapat didaftarkan ≤ 30 menit tanpa mengubah kode (menduplikasi layanan aplikasi, membuat database, mengisi variabel) | Daftarkan sekolah simulasi kedua, ukur waktu | KPI K3 |
| NFR-09 | Keamanan akses | Akses sesuai peran akun | Uji hak akses per peran | DoD 3.1 no. 5 |
| NFR-10 | Keamanan jaringan | Seluruh akses lewat HTTPS; database tidak dapat dicapai dari internet; akses ke dashboard hosting dilindungi autentikasi dua langkah | Uji akses HTTP dan HTTPS; periksa pengaturan jaringan MySQL dan akun tim | Usulan Network |
| NFR-11 | Kompatibilitas | Berjalan di laptop dan ponsel pada browser modern (Chrome, Firefox, Edge) tanpa instalasi aplikasi | Uji pada perangkat dan browser berbeda | DoD 3.1 no. 4 |
| NFR-12 | Pemulihan | Backup berkala untuk database tiap sekolah, dan restore terbukti berhasil | Uji restore (P15) | F10; skenario P15 |
| NFR-13 | Ketersediaan | Layanan tersedia pada jam layanan sekolah; angka ketersediaan tidak dijanjikan karena bergantung pada platform | Healthcheck `/up` dan pemantauan sederhana | Usulan Network |
| NFR-14 | Sisi sekolah | Minimal 1 PC/laptop dengan browser dan internet di ruang perpustakaan; kecepatan minimum belum ditetapkan karena menunggu speed test (SMAN 9 memiliki paket 30 Mbps) | Daftar periksa onboarding | Usulan Network |
| NFR-15 | Data pribadi | Data siswa dijaga sesuai UU PDP; kajian lanjutan tercatat di `keamanan-checklist.md`, bagian 9, dan bukan kesimpulan hukum | Kajian dan checklist keamanan | Usulan Network |

## Keterkaitan dengan KPI

| KPI | NFR |
|---|---|
| K1 Kemudahan dan kecepatan layanan | NFR-01, NFR-02, NFR-04 |
| K2 Akurasi dan keterlacakan sirkulasi | NFR-05, NFR-06 |
| K3 Fleksibilitas multi-perpustakaan | NFR-07, NFR-08 |

## Dampak NFR pada rancangan

| NFR | Dampak |
|---|---|
| NFR-03 | Ukuran sumber daya mengikuti pemakaian Railway; dihitung di `tco-12-bulan.md` |
| NFR-07, NFR-08 | Satu layanan aplikasi, satu domain, dan satu database per sekolah (ADR-001, Pilihan A) |
| NFR-10 | HTTPS dan jaringan privat disediakan Railway; tim menjaga akun, variabel, dan pengaturan jaringan MySQL (`deployment-diagram.md`) |
| NFR-12 | Dump database per sekolah dan jadwal uji restore (P15) |
