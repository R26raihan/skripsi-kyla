# [007] Perencana & Kalender Konten

| | |
|---|---|
| Status | Dikerjakan |
| PIC | — |
| Dibuat | 2026-12-26 |
| Kebutuhan terkait | — |

> **Untuk AI agent yang menangani deployment:** langkah migrasi & data dummy ada di
> [bagian 8](#8-deployment--migrasi-data-dummy). **Migrasi tabel `content_plans` TIDAK
> berjalan otomatis di Vercel** — baca bagian 8.1 sebelum melakukan apa pun.

## 1. Tujuan

Modul Rekomendasi (fitur 006) menjawab *konten apa yang sebaiknya dibuat*. Fitur ini
menjawab lanjutannya: *konten itu dibuat siapa, dan tayang kapan*. Tanpa ini,
rekomendasi berhenti sebagai saran dan tidak pernah jadi jadwal kerja.

Dua halaman:

- **Perencana Konten** (`/perencanaan`) — daftar konten yang ingin dibuat, lengkap
  dengan brief, draf caption, PIC, dan jadwal tayang.
- **Kalender Konten** (`/kalender`) — grid bulanan yang menampilkan konten
  terjadwal per tanggal.

## 2. User Story

- Sebagai **tim marketing**, saya ingin **mencatat konten yang akan dibuat beserta
  tanggal & jam tayangnya**, agar **tidak ada slot kosong dan tidak ada konten yang
  terlewat jadwalnya**.
- Sebagai **tim marketing**, saya ingin **melihat seluruh jadwal dalam satu kalender
  bulanan**, agar **sebaran konten per minggu terlihat sekilas**.
- Sebagai **admin**, saya ingin **tahu konten mana yang sudah lewat jadwal tapi belum
  tayang**, agar **bisa segera ditindaklanjuti**.

## 3. Kriteria Penerimaan

- [x] Rencana konten bisa dibuat, diubah, dan dihapus
- [x] Setiap rencana punya tanggal **dan** jam tayang; keduanya boleh dikosongkan
      selama konten masih sebatas ide
- [x] Status mengalir: **Ide → Draf → Siap Tayang → Sudah Tayang**, plus **Batal**
- [x] Status bisa diubah langsung dari daftar maupun dari kalender, tanpa buka form
- [x] Kalender bulanan Senin–Minggu dengan navigasi bulan maju/mundur dan tombol
      "Hari ini"
- [x] Konten di kalender diwarnai menurut status, lengkap dengan jam tayang
- [x] Klik tanggal membuka panel detail; dari situ status bisa diubah dan tanggal
      bisa digeser
- [x] Tombol `+` pada sebuah tanggal membuka form dengan tanggal itu sudah terisi
- [x] Konten yang tanggalnya sudah lewat tapi belum tayang ditandai **Lewat Jadwal**
- [x] Daftar bisa difilter per status, format, kategori, dan dicari
- [x] Hashtag dinormalkan: huruf kecil, tanpa `#`, duplikat dibuang

## 4. Desain Teknis

### Route

Keduanya di dalam grup middleware `demo.auth` — **bukan** `demo.admin`, karena
perencanaan konten adalah pekerjaan tim marketing, bukan administrasi sistem.

| Method | URL | Komponen | Keterangan |
|---|---|---|---|
| GET | `/perencanaan` | `App\Livewire\Planner\Index` | Daftar + form rencana konten |
| GET | `/perencanaan?date=YYYY-MM-DD` | `App\Livewire\Planner\Index` | Idem, form terbuka dengan tanggal terisi |
| GET | `/kalender` | `App\Livewire\Planner\Calendar` | Kalender bulanan |

### Database

Satu tabel baru, `content_plans`. Migrasi:
`database/migrations/2026_12_26_000001_create_content_plans_table.php`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `instagram_account_id` | FK nullable | `cascadeOnDelete` |
| `category_id` | FK nullable | `nullOnDelete` |
| `title` | varchar(255) | Wajib |
| `format` | enum | `foto`, `carousel`, `reels` — sama persis dengan `DummyAnalyticsService::FORMATS` |
| `status` | enum | `ide`, `draf`, `siap`, `tayang`, `batal` |
| `brief` | text nullable | Konsep konten yang ingin dibuat |
| `caption` | text nullable | Draf caption, maks. 2.200 karakter (batas Instagram) |
| `hashtags` | json nullable | Array string tanpa `#` |
| `pic` | varchar(100) nullable | Siapa yang membuat |
| `notes` | text nullable | Catatan internal |
| `scheduled_for` | timestamp nullable | **Tanggal + jam tayang.** `null` = belum dijadwalkan |
| `created_at` / `updated_at` | timestamp | |

Index pada `scheduled_for` dan `status` — keduanya dipakai di hampir setiap query
kalender dan filter.

**Catatan zona waktu.** Kolom `scheduled_for` disimpan tanpa timezone. Seluruh
baca/tulis melewati `ContentPlannerService::TIMEZONE` (`Asia/Jakarta`), mengikuti
pola yang sudah dipakai `DummyAnalyticsService`. Jangan mengonversi manual di luar
service.

### Komponen

- **Model:** `app/Models/ContentPlan.php` — berisi konstanta `STATUSES` (label, kelas
  Tailwind, warna titik), helper `statusLabel()` dan `isOverdue()`
- **Service:** `app/Services/ContentPlannerService.php` — seluruh akses data,
  termasuk `calendarGrid()` yang menyusun grid Senin–Minggu
- **Livewire:** `app/Livewire/Planner/Index.php`, `app/Livewire/Planner/Calendar.php`
- **View:** `resources/views/livewire/planner/index.blade.php`, `calendar.blade.php`
- **Validasi:** di dalam `Planner\Index::save()`

`ContentPlannerService` sengaja dipisah dari `DummyAnalyticsService` agar file
analitik yang sudah besar itu tidak ikut tersentuh. Daftar format tetap diambil dari
`DummyAnalyticsService::FORMATS` supaya tidak ada duplikasi sumber kebenaran.

Dua sisipan kecil di file lama:

- `routes/web.php` — dua route
- `resources/views/layouts/app.blade.php` — dua menu sidebar, di bawah Rekomendasi
- `app/Support/IndonesianFormatter.php` — `MONTHS_LONG` + `monthYear()` untuk judul
  kalender ("Desember 2026")
- `database/seeders/DatabaseSeeder.php` — mendaftarkan `ContentPlanSeeder`

Tidak ada dependency baru. `composer.json` dan `composer.lock` tidak tersentuh.

## 5. Tampilan (UI)

Mengikuti token desain yang sudah ada: `bg-cream`, `border-stone-border`,
`brand-500/600/700`, kartu `rounded-2xl shadow-2xs`, modal `bg-stone-900/45
backdrop-blur-xs`. Badge format memakai komponen `<x-format-badge>` yang sudah ada.

**Perencana Konten** — baris kartu hitung per status (bisa diklik untuk memfilter) +
kartu "Lewat Jadwal", lalu bar filter, lalu tabel. Form dalam modal.

**Kalender Konten** — grid bulanan di kolom kiri (2/3 lebar), panel detail tanggal
terpilih + "Antrean Tayang Terdekat" di kolom kanan. Tiap sel tanggal menampilkan
maksimal 3 konten, sisanya diringkas jadi "+N lagi".

## 6. Pengujian

- [x] Feature test: `tests/Feature/ContentPlannerTest.php` — 10 tes, mencakup
      proteksi guest, akses peran analis, pembuatan dengan jadwal, rencana tanpa
      tanggal, validasi judul kosong & jam `25:99`, normalisasi hashtag, ganti
      status, hapus, filter + pencarian, navigasi bulan, reschedule, prefill dari
      tombol `+`, dan logika "Lewat Jadwal"
- [x] Seluruh suite: `php artisan test` → 22 tes, 177 asersi, lolos
- [x] Gaya kode: `vendor/bin/pint --test` lolos
- [x] Uji manual MySQL lokal: migrasi + seed + build Vite
- [x] Uji PostgreSQL 17: migrasi, kedua seeder, dan seluruh query service
      (`plans()`, `calendarGrid()`, `statusCounts()`, `overdueCount()`, `upcoming()`)

## 7. Catatan & Pertanyaan Terbuka

- Rencana konten belum tertaut ke `recommendations`. Alur "terima rekomendasi →
  otomatis jadi rencana konten" adalah lanjutan yang paling masuk akal, tapi sengaja
  belum dibuat agar tidak jadi fitur setengah jadi.
- Status `tayang` belum tertaut ke `posts`. Saat fase 3 (Instagram Graph API)
  aktif, rencana yang sudah tayang idealnya dicocokkan dengan postingan aslinya.
- Belum ada drag-and-drop di kalender. Penggeseran tanggal lewat input `date` di
  panel detail.

---

## 8. Deployment & Migrasi Data Dummy

Bagian ini ditujukan untuk agent/operator yang menangani deployment Vercel.

### 8.1 Peringatan: auto-migrate TIDAK akan menjalankan migrasi ini

`api/index.php` menjalankan migrasi & seed otomatis, tapi dengan dua syarat:

```php
if (! Schema::hasTable('users')) {
    $kernel->call('migrate', ['--force' => true]);
}

if (User::query()->count() === 0) {
    $kernel->call('db:seed', ['--force' => true]);
}
```

Pada database Neon yang **sudah pernah ter-deploy**, tabel `users` sudah ada dan
jumlah user sudah > 0. Akibatnya kedua blok itu dilewati, sehingga:

- tabel `content_plans` **tidak pernah dibuat**, dan
- `ContentPlanSeeder` **tidak pernah dijalankan**.

Gejalanya: `/perencanaan` dan `/kalender` membalas **HTTP 500** dengan
`SQLSTATE[42P01]: Undefined table: ... relation "content_plans" does not exist`.

Ada juga marker file `/tmp/.pg_initialized`. Marker ini **bukan** solusi — menghapus
marker tidak membantu, karena pengecekannya tetap pada `Schema::hasTable('users')`
yang sudah bernilai true. Lagipula `/tmp` di Vercel bersifat ephemeral per instance.

**Kesimpulan: migrasi harus dijalankan manual satu kali terhadap database Neon.**
Vercel serverless tidak menyediakan shell, jadi perintah dijalankan dari mesin lain
yang punya PHP + ekstensi `pdo_pgsql`.

### 8.2 Langkah yang harus dilakukan

**1. Ambil connection string Neon.**

```bash
vercel env pull .env.vercel
grep -E 'DB_URL|DATABASE_URL|POSTGRES_URL' .env.vercel
```

Atau salin dari dashboard Vercel → Project → Settings → Environment Variables.
`api/index.php` membaca variabel ini secara berurutan: `DB_URL` → `DATABASE_URL` →
`POSTGRES_URL` → `POSTGRES_URL_NON_POOLING`.

Untuk migrasi, **pakai koneksi non-pooling** bila tersedia
(`POSTGRES_URL_NON_POOLING`). Koneksi pooled lewat PgBouncer bisa bermasalah dengan
DDL dalam transaksi.

**2. Jalankan migrasi.**

```bash
cd papiama

DB_CONNECTION=pgsql \
DB_URL="postgresql://USER:PASSWORD@HOST/DBNAME?sslmode=require" \
php artisan migrate --force
```

Keluaran yang diharapkan — hanya satu migrasi yang jalan, sisanya sudah ada:

```
2026_12_26_000001_create_content_plans_table .. DONE
```

**3. Isi data dummy.**

```bash
DB_CONNECTION=pgsql \
DB_URL="postgresql://USER:PASSWORD@HOST/DBNAME?sslmode=require" \
php artisan db:seed --class=ContentPlanSeeder --force
```

> **Gunakan `--class=ContentPlanSeeder`, jangan `db:seed` polos.** `db:seed` tanpa
> argumen ikut menjalankan `DummyDataSeeder`, yang akan menulis ulang seluruh user,
> akun, kategori, postingan, dan rekomendasi. Seeder itu memang idempoten
> (`updateOrCreate` dengan id eksplisit) jadi tidak merusak, tapi tidak ada alasan
> menyentuhnya hanya untuk menambah data perencana.

**4. Verifikasi.**

```bash
DB_CONNECTION=pgsql DB_URL="..." php artisan tinker --execute='
  echo \App\Models\ContentPlan::count()." rencana konten\n";
'
```

Harus mengembalikan **9**. Lalu buka `/perencanaan` dan `/kalender` di URL produksi.

### 8.3 Isi data dummy

`database/seeders/ContentPlanSeeder.php` membuat **9 rencana konten**. Tanggalnya
dihitung **relatif terhadap hari eksekusi** (`Carbon::now()` ± offset hari), bukan
tanggal mati, supaya kalender selalu terisi di bulan berjalan kapan pun seeder
dijalankan.

| Offset hari | Jam | Status | Format | Judul |
|---|---|---|---|---|
| −8 | 15:00 | batal | foto | Foto kolaborasi dengan food blogger |
| −6 | 19:30 | tayang | reels | Reels behind the scene dapur Papiama |
| −3 | 12:00 | tayang | carousel | Carousel 5 menu terlaris bulan ini |
| −1 | 18:00 | siap | foto | Foto menu baru: Es Kopi Gula Aren |
| +1 | 19:00 | draf | reels | Reels testimoni pelanggan akhir pekan |
| +3 | 11:00 | draf | carousel | Carousel promo paket hemat berdua |
| +6 | 20:00 | ide | reels | Reels resep rahasia sambal Papiama |
| +10 | 17:00 | ide | foto | Foto suasana cafe jam golden hour |
| — | — | ide | carousel | Carousel edukasi asal-usul biji kopi |

Sebarannya disengaja agar setiap kondisi UI langsung terlihat: ada yang sudah tayang,
satu **Lewat Jadwal** (offset −1 berstatus `siap`), ada yang dibatalkan, dan satu
tanpa tanggal untuk menguji urutan "tanpa jadwal di paling belakang".

Kategori di-assign bergilir (`$i % count($categories)`) dari kategori yang sudah ada,
jadi seeder ini **bergantung pada `DummyDataSeeder` sudah jalan lebih dulu**. Bila
tabel `categories` dan `instagram_accounts` kosong, rencana tetap dibuat tapi dengan
`category_id` dan `instagram_account_id` bernilai `null` — tidak error.

> **`ContentPlanSeeder` menghapus seluruh isi `content_plans` lebih dulu**
> (`ContentPlan::query()->delete()`) agar aman dijalankan berulang tanpa
> menggandakan data. Konsekuensinya: **kalau tim sudah memasukkan rencana konten
> sungguhan di produksi, menjalankan seeder ini akan menghapusnya.** Dalam kondisi
> itu, jalankan `migrate` saja dan lewati langkah 3.

### 8.4 Catatan khusus PostgreSQL

Sudah diuji langsung di PostgreSQL 17.6, bukan sekadar diasumsikan.

**Kolom `enum` menjadi varchar + CHECK constraint.** Laravel menerjemahkan
`$table->enum()` ke `varchar(255)` dengan `CHECK (... in (...))` di PostgreSQL. Ini
normal dan berfungsi. Yang perlu diingat: **menambah nilai status baru di masa depan
berarti mengubah constraint**, bukan sekadar mengubah konstanta PHP. Urutannya:
ubah `ContentPlan::STATUSES`, lalu buat migrasi baru yang men-drop dan membuat ulang
`content_plans_status_check`.

**Sequence tidak perlu disinkronkan.** `DummyDataSeeder` punya blok `setval(...)`
untuk 9 tabel karena seeder itu menulis id eksplisit dari file JSON. `content_plans`
**sengaja tidak masuk daftar itu** dan memang tidak perlu — `ContentPlanSeeder`
memakai `ContentPlan::create()` tanpa id eksplisit, jadi sequence-nya ikut terisi
normal. Sudah diverifikasi: setelah seeding, `last_value = 9` dan `max(id) = 9`.

**Fallback bila `artisan` tidak bisa dijalankan.** Bila hanya tersedia akses `psql`,
berikut SQL persis yang dihasilkan migrasi ini di PostgreSQL. Sumber kebenaran tetap
file migrasi — SQL di bawah bisa diregenerasi kapan saja dengan
`php artisan migrate --force --pretend`.

```sql
create table "content_plans" (
  "id" bigserial not null primary key,
  "instagram_account_id" bigint null,
  "category_id" bigint null,
  "title" varchar(255) not null,
  "format" varchar(255) check ("format" in ('foto', 'carousel', 'reels')) not null default 'foto',
  "status" varchar(255) check ("status" in ('ide', 'draf', 'siap', 'tayang', 'batal')) not null default 'ide',
  "brief" text null,
  "caption" text null,
  "hashtags" json null,
  "pic" varchar(100) null,
  "notes" text null,
  "scheduled_for" timestamp(0) without time zone null,
  "created_at" timestamp(0) without time zone null,
  "updated_at" timestamp(0) without time zone null
);

alter table "content_plans"
  add constraint "content_plans_instagram_account_id_foreign"
  foreign key ("instagram_account_id") references "instagram_accounts" ("id") on delete cascade;

alter table "content_plans"
  add constraint "content_plans_category_id_foreign"
  foreign key ("category_id") references "categories" ("id") on delete set null;

create index "content_plans_scheduled_for_index" on "content_plans" ("scheduled_for");
create index "content_plans_status_index" on "content_plans" ("status");
```

Bila tabel dibuat lewat SQL manual, **catat migrasinya agar `artisan migrate`
berikutnya tidak mencoba membuat ulang**:

```sql
insert into migrations (migration, batch)
values ('2026_12_26_000001_create_content_plans_table',
        (select coalesce(max(batch), 0) + 1 from migrations));
```

### 8.5 Build aset

Perubahan Blade menambah kelas Tailwind baru, jadi CSS **wajib di-build ulang**.
`vercel.json` sudah menjalankan `npm run build` pada setiap deploy, jadi di Vercel
hal ini otomatis. Untuk lokal:

```bash
cd papiama && npm run build
```

Bila native binding Vite hilang (`Cannot find module '@rolldown/binding-darwin-arm64'`),
perbaikannya `rm -rf node_modules && npm install` — bug optional-dependency npm,
bukan masalah proyek. Jangan menambahkan binding itu ke `package.json`.

### 8.6 Ringkasan berkas

Berkas baru:

```
app/Models/ContentPlan.php
app/Services/ContentPlannerService.php
app/Livewire/Planner/Index.php
app/Livewire/Planner/Calendar.php
resources/views/livewire/planner/index.blade.php
resources/views/livewire/planner/calendar.blade.php
database/migrations/2026_12_26_000001_create_content_plans_table.php
database/seeders/ContentPlanSeeder.php
tests/Feature/ContentPlannerTest.php
docs/02-fitur/007-perencana-konten.md
```

Berkas lama yang disisipi (semuanya aditif, tidak ada yang dihapus):

```
routes/web.php
resources/views/layouts/app.blade.php
app/Support/IndonesianFormatter.php
database/seeders/DatabaseSeeder.php
```

Tidak tersentuh: `composer.json`, `composer.lock`, `vercel.json`, `api/index.php`.
