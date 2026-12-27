# Changelog

## [Belum Rilis]
### Ditambahkan
- Inisialisasi proyek Laravel 13
- Dokumentasi fase 1 (perencanaan): gambaran proyek, kebutuhan, tech stack, ERD, kontrak API,
  metode analisis & rekomendasi, rancangan UI, roadmap 3 fase, spesifikasi fitur 001–006
- Data dummy Instagram (@papiama: 46 postingan, 2.160 snapshot insight, 90 hari insight akun) + generator
- Halaman Kategori (kata kunci klasifikasi + pratinjau klasifikasi ulang) dan ubah kategori manual di detail postingan
- Tampilan grid ala Instagram di halaman Postingan
- **Perencana & Kalender Konten** ([fitur 007](02-fitur/007-perencana-konten.md)): rencana konten yang akan dibuat
  (brief, draf caption, hashtag, PIC) dengan tanggal & jam tayang, status Ide → Draf → Siap → Tayang → Batal,
  penanda "Lewat Jadwal", serta kalender bulanan `/kalender` dengan panel detail per tanggal dan antrean tayang.
  Tabel baru `content_plans` + `ContentPlanSeeder` (9 contoh rencana, tanggal relatif terhadap hari eksekusi).
  **Catatan deploy:** auto-migrate di `api/index.php` tidak menjalankan migrasi ini pada database Neon yang sudah ada —
  lihat [bagian 8](02-fitur/007-perencana-konten.md#8-deployment--migrasi-data-dummy).
- **Analisis AI (Google Gemini)** (`GeminiAnalysisService`): ringkasan, temuan utama, rekomendasi aksi, dan pertanyaan kustom berbasis data performa aktif pada halaman `/analisis`.
- **Integrasi Instagram Graph API v22.0** (`InstagramGraphService`): uji koneksi token `IGAA`/`EAA`, sinkronisasi profil, daftar media, insight akun terpisah (*time-series* & *total-value*), insight media, laporan hasil sinkronisasi detail, serta fitur **Reset Data Analitik** pada halaman `/akun`.
- **Mesin Rekomendasi Instan** (`RecommendationEngineService`): menghasilkan rekomendasi konten langsung dari data postingan aktual di halaman `/rekomendasi`.
- **Pembaruan Dokumentasi Skripsi & Diagram UML Bab 3**: pembaruan `dokumentasi-skripsi.html`, `dokumentasi-skripsi-papiama.pdf`, serta ekspor ulang PNG HD & SVG (Arsitektur, Use Case Diagram `UC-01`–`UC-12`, Activity Diagram Swimlane, dan Class Diagram UML 10 Model + 5 Service).

### Diubah
- Ruang lingkup difokuskan **hanya ke Instagram** ([ADR 005](04-keputusan/005-fokus-instagram.md)):
  `sources` → `instagram_accounts`, `contents` → `posts`, `tags` → `hashtags`,
  `content_metrics` → `post_metrics` (snapshot kumulatif), tambah `account_metrics`
- Fitur 002 menjadi "Akun Instagram", 005 menjadi "Analisis Postingan"
- **UI fase 2 disesuaikan ke Instagram**: Konten → Postingan (`/postingan`), Sumber Data → Akun Instagram (`/akun`),
  dashboard memakai insight akun (views, reach, followers) dan views per format; analisis per format/hashtag/panjang caption;
  skor popularitas memakai views 7 hari pertama; nama aplikasi "Papiama Instagram Analytics", locale `id`, zona waktu Asia/Jakarta
