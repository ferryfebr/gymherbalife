# Panduan Deployment ke DomaiNesia (Paket Nimbus One / 2 GB SSD NVMe)

Panduan ini disusun untuk hosting cPanel DomaiNesia paket **2 GB SSD NVMe (Nimbus One)**.
Paket ini memiliki: 1 website, 2 database MySQL, 3 email, disk 2 GB, RAM 512 MB, CPU 75%, EP 8,
cPanel + CloudLinux, PHP 8.x, MySQL, phpMyAdmin, dan SSL gratis (Let's Encrypt/AutoSSL).
Fitur SSH/Bash/Git/Node.js berada di paket **Nimbus Go/Plus**; kalau di cPanel Anda ternyata ada
Terminal/SSH, boleh dipakai, tetapi panduan utama ini **tidak membutuhkan SSH**.

## Status Kesiapan Sistem

Hasil pengecekan proyek:

- Laravel 13, butuh **PHP 8.3+** (wajib dipilih di cPanel).
- 134 test lulus (921 assertion).
- Aset frontend sudah di-build ke `public/build` (`npm run build`).
- Tidak butuh queue worker (`QUEUE_CONNECTION=sync`), tidak butuh Redis.
- Foto KTP disimpan di disk privat `storage/app/private/ktp` (di luar `public_html`), jadi tidak butuh `storage:link`.
- Auto-prune data teknis berjalan lewat middleware saat ada request; cron hosting hanya pelengkap.
- Yang **belum otomatis siap** dan harus dikerjakan saat deployment:
  1. Isi `.env` produksi (jangan pakai `.env` lokal).
  2. Upload `vendor/` dari lokal (karena Nimbus One umumnya tanpa SSH/Composer).
  3. Buat database & impor `docs/deploy/database-production.sql`.
  4. Pisahkan aplikasi (di luar `public_html`) dari folder `public/` (isi ke `public_html`).
  5. Atur permission `storage` dan `bootstrap/cache`, SSL, serta ganti password owner.

File pendukung di repo:

- `docs/deploy/database-production.sql` — skema lengkap + data awal produksi (37 migration,
  11 setting, 4 aturan diskon, akun owner, 17 produk Inner Nutrition, 13 menu Darling Team).
- `docs/deploy/update-2026-12-19-hosting.sql` — patch SQL untuk database yang **sudah berjalan**
  (tier → diskon, harga produk baru CAPSLOCK, menu tanpa varian + stok, modal & stok dikosongkan).
- `docs/deploy/update-2026-12-19-zero-modal-stok.sql` — patch tambahan bila patch di atas sudah
  pernah di-import sebelumnya (mengosongkan modal/HPP dan stok produk & menu).
- `docs/deploy/update-2026-12-24-daftar-harga.sql` — patch tambahan 24 Desember 2026 untuk
  tabel harga diskon manual per produk (25%, 35%, 42%, 50%) sesuai Daftar Harga Inner Nutrition.
- `docs/deploy/update-2026-12-24-perbaiki-harga-diskon.sql` — patch perbaikan bila kolom harga
  diskon tertentu kosong (misalnya setelah typo nama diskon 31 → 35). Hanya mengisi yang kosong,
  tidak menimpa harga manual yang sudah ada.
- `docs/deploy/public_html-index.php` — template `public_html/index.php`.
- `.env.production.example` — contoh isi `.env` produksi.

---

## A. Login cPanel & Atur PHP

### A1. Login cPanel

1. Buka https://my.domainesia.com lalu login.
2. Masuk menu **My Services** → pilih hosting Anda → klik **Login to cPanel**.
   Alternatif: buka URL Control Panel di email DomaiNesia, lalu login dengan username/password cPanel.
3. Di dalam cPanel ada kolom pencarian (kiri atas); gunakan untuk mencari menu seperti
   `Select PHP Version`, `MySQL Database Wizard`, `phpMyAdmin`, `File Manager`, `SSL/TLS Status`.

### A2. Set PHP 8.3 dan ekstensi

1. Cari dan buka **Select PHP Version** (atau **MultiPHP Manager** jika yang tersedia menu itu).
2. Pilih versi **PHP 8.3** (jangan 8.2 ke bawah; Laravel 13 tidak akan jalan). Simpan/Apply.
3. Buka tab **Extensions** (di Select PHP Version), pastikan aktif:
   `pdo_mysql`, `mysqli`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `curl`, `dom`, `xml`,
   `xmlwriter`, `xmlreader`, `simplexml`, `ctype`, `tokenizer`, `bcmath`, `intl`.
   `gd` wajib untuk kompres foto KTP; `pdo_mysql` wajib untuk database.
4. Buka tab **Options** (atau menu php.ini di PHP Selector), sesuaikan:
   - `upload_max_filesize = 8M` (foto KTP maks 4 MB)
   - `post_max_size = 16M`
   - `memory_limit = 256M`
   - `max_execution_time = 120`
   Simpan.

### A3. Aktifkan SSL/HTTPS

1. Cari menu **SSL/TLS Status** (atau **Let's Encrypt SSL** / **AutoSSL**).
2. Jalankan **Run AutoSSL** / **Issue** untuk domain Anda sampai status SSL aktif.
3. Aktifkan **Force HTTPS Redirect** bila tersedia (bisa juga di menu **Domains**).
4. Pastikan `https://domainanda.com` bisa dibuka tanpa peringatan sertifikat.
   Jangan set `SESSION_SECURE_COOKIE=true` di `.env` sebelum HTTPS benar-benar aktif.

---

## B. Upload Kode Aplikasi

Struktur target di server:

```
/home/USER/gymherbalife/          <-- seluruh kode Laravel (di LUAR public_html)
/home/USER/public_html/           <-- hanya isi folder public + index.php yang diarahkan
```

`USER` adalah username cPanel Anda.

### B1. Buat ZIP bersih di komputer lokal (PowerShell)

Jalankan dari `C:\laragon\www\gymherbalife` (pastikan `public/build` sudah ada; kalau ragu
jalankan `npm run build` dulu):

```powershell
$stage = Join-Path $env:TEMP 'gymherbalife-deploy'
Remove-Item $stage -Recurse -Force -ErrorAction SilentlyContinue
New-Item -ItemType Directory -Path $stage -Force | Out-Null

$items = @('app','bootstrap','config','database','lang','public','resources','routes',
           'storage','vendor','artisan','composer.json','composer.lock')
foreach ($item in $items) {
    Copy-Item -LiteralPath $item -Destination $stage -Recurse -Force
}

# buang cache/log lokal; .gitignore tetap ikut sehingga folder tetap ada
Remove-Item "$stage\storage\logs\*.log" -Force -ErrorAction SilentlyContinue
Remove-Item "$stage\storage\framework\views\*.php" -Force -ErrorAction SilentlyContinue
Remove-Item "$stage\storage\framework\system-prune.at" -Force -ErrorAction SilentlyContinue
Remove-Item "$stage\bootstrap\cache\*.php" -Force -ErrorAction SilentlyContinue

New-Item -ItemType Directory -Force -Path "docs\deploy" | Out-Null
Remove-Item "docs\deploy\gymherbalife-upload.zip" -Force -ErrorAction SilentlyContinue
tar.exe -a -c -f "docs\deploy\gymherbalife-upload.zip" -C "$stage" .
Remove-Item $stage -Recurse -Force
```

ZIP ini tidak berisi `node_modules`, `tests`, `docs`, `.git`, maupun `.env` lokal.
Ukurannya sekitar 18 MB karena membawa `vendor/` (wajib, karena server tanpa SSH/Composer).
Proses kompresi bisa memakan sekitar 1 menit karena jumlah file di `vendor/` banyak; tunggu sampai selesai.

### B2. Upload & ekstrak di cPanel File Manager

1. Buka **File Manager**.
2. Masuk ke folder home: `/home/USER` (dari `public_html`, klik **Up One Level** / ikon panah naik).
3. Klik **New Folder**, buat folder `gymherbalife`.
4. Buka folder `gymherbalife`, klik **Upload**, pilih `docs/deploy/gymherbalife-upload.zip`, tunggu selesai.
5. Kembali ke daftar file, klik kanan ZIP → **Extract** → isi path tujuan `/home/USER/gymherbalife` → **Extract File(s)**.
6. Pastikan isi folder menjadi `/home/USER/gymherbalife/app`, `/home/USER/gymherbalife/vendor`, `/home/USER/gymherbalife/artisan`, dst.
7. Hapus file ZIP dari folder tersebut setelah ekstrak (hemat disk & keamanan).

### B3. Pasang isi `public/` ke `public_html`

1. Masuk ke `/home/USER/gymherbalife/public/`.
2. Copy/salin ke `/home/USER/public_html/`:
   - `.htaccess`
   - `favicon.ico`
   - `robots.txt`
   - folder `build` (berisi `manifest.json` dan `assets/`)
3. Di `public_html`, hapus file halaman default hosting jika ada (`index.html`, `default.php`, dsb).
   Jangan hapus `.htaccess` Laravel yang baru disalin.
4. Buka template `docs/deploy/public_html-index.php`, salin seluruh isinya, lalu buat/edit
   `/home/USER/public_html/index.php` dan tempel isi tersebut. Template ini mengarahkan Laravel
   ke `/home/USER/gymherbalife` (lewat path relatif `../gymherbalife`).
5. Pastikan `public_html/index.php` dan `.htaccess` berada langsung di dalam `public_html`.

> Jangan menaruh `.env`, `app/`, `vendor/`, `storage/`, atau `database/` di dalam `public_html`.

---

## C. Buat Database & Impor Data Produksi

### C1. Buat database dan user (MySQL Database Wizard)

1. Di cPanel cari dan buka **MySQL Database Wizard**.
2. **Step 1 – Create A Database**: isi nama pendek, misal `gym`. Nama lengkap akan menjadi
   `USER_gym` (contoh: `abcdef_gym`). Catat nama lengkapnya.
3. **Step 2 – Create Database User**: isi nama user pendek, misal `gymuser` → nama lengkap
   `USER_gymuser`. Klik **Password Generator** atau isi password kuat, lalu catat.
4. **Step 3 – Grant Privileges**: centang **ALL PRIVILEGES**.
5. Selesai. Paket Nimbus One punya jatah 2 database, ini memakai 1.

### C2. Impor `database-production.sql` via phpMyAdmin

1. Cari dan buka **phpMyAdmin** dari cPanel (menu **Databases** → phpMyAdmin).
2. Di panel kiri, klik database `USER_gym`.
3. Klik tab **Import**.
4. Bagian **File to import**: klik **Choose File** → pilih file
   `docs/deploy/database-production.sql` dari komputer Anda.
5. Format tetap **SQL**, centang boleh dibiarkan default, klik **Import** (Go / Import di bawah).
6. Tunggu sampai muncul pesan sukses. Pastikan di panel kiri ada tabel-tabel seperti
   `users`, `settings`, `products`, `customers`, `transactions`, `migrations`, `sessions`, dll.
7. Buka tabel `users` untuk memastikan ada 1 baris `username = owner`, `role = owner`,
   `must_change_password = 1`.

Isi data awal pada SQL ini: pengaturan default (11 key), 4 aturan diskon member (Diskon 25%,
35%, 42%, 50%), akun owner awal, 17 produk Inner Nutrition (nama CAPSLOCK), dan 13 menu
Darling Team (harga jual; modal/HPP dan stok dikosongkan dulu). Semua tetap bisa diubah dari menu Admin.

> Alternatif bagi yang punya SSH/Cron Jobs: tidak perlu impor SQL, cukup jalankan
> `php artisan migrate --force` lalu `php artisan db:seed --class=ProductionSeeder --force`
> memakai PHP CLI 8.3. Jangan pernah menjalankan `migrate:fresh` atau `DemoSeeder` di server.

---

## D. Buat `.env` Produksi

1. Di cPanel File Manager, buka `/home/USER/gymherbalife`.
2. Aktifkan tampilan file tersembunyi: **Settings** (kanan atas) → centang **Show Hidden Files** → Save.
3. Buat file baru bernama `.env` di folder tersebut (atau upload lalu rename dari `.env.production.example`).
4. Isi dengan template berikut, ganti semua nilai `GANTI_...`:

```env
APP_NAME="Amy Bugar Fitness Club"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://domainanda.com
APP_TIMEZONE=Asia/Makassar

APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

APP_MAINTENANCE_DRIVER=file
PHP_CLI_SERVER_WORKERS=4
BCRYPT_ROUNDS=12

LOG_CHANNEL=daily
LOG_DAILY_DAYS=14
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=USER_gym
DB_USERNAME=USER_gymuser
DB_PASSWORD=password_database_yang_dibuat

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync

CACHE_STORE=file

MAIL_MAILER=log
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

VITE_APP_NAME="${APP_NAME}"

RETENTION_ACTIVITY_LOGS_DAYS=0
RETENTION_JOBS_DAYS=30
RETENTION_FAILED_JOBS_DAYS=30
RETENTION_JOB_BATCHES_DAYS=30
RETENTION_PASSWORD_RESET_HOURS=24
RETENTION_LOG_FILES_DAYS=14
RETENTION_LOG_FILE_MAX_MB=5
RETENTION_AUTO_PRUNE_ON_REQUEST=true
RETENTION_AUTO_PRUNE_INTERVAL_HOURS=24
```

5. Isi `APP_KEY`: di komputer lokal jalankan perintah berikut pada folder proyek:

   ```powershell
   php artisan key:generate --show
   ```

   Salin output `base64:...` ke `APP_KEY=` di `.env` server. Ini harus key baru, bukan key `.env` lokal.
6. Catatan:
   - Jika HTTPS belum aktif, set `SESSION_SECURE_COOKIE=false` sementara, lalu ubah ke `true` setelah SSL jalan.
   - `APP_DEBUG` wajib `false` dan `APP_ENV` wajib `production`.
   - Jangan pernah upload `.env` lokal ke server.

---

## E. Permission Folder

1. Di File Manager, klik kanan `/home/USER/gymherbalife/storage` → **Permissions**:
   - Set `755` atau `775`, centang **Recurse into subdirectories** / Apply to directories & files → **Change Permissions**.
   - Pastikan `storage`, `storage/app`, `storage/app/private`, `storage/logs`, `storage/framework`, dan subfoldernya bisa ditulis.
2. Klik kanan `/home/USER/gymherbalife/bootstrap/cache` → **Permissions** → `775`, centang recurse.
3. File `.env` boleh `600` atau `644`; file lain `644`, folder `755`. Jangan pakai `777`.
4. Jika nanti ada Terminal/SSH, cukup jalankan:

   ```bash
   cd /home/USER/gymherbalife
   chmod -R 775 storage bootstrap/cache
   ```

---

## F. Uji Website & Login Pertama

1. Buka `https://domainanda.com`. Seharusnya muncul halaman login aplikasi (bukan daftar file / halaman default).
   Cek juga `https://domainanda.com/up` → health check Laravel membalas `OK`/200.
2. Jika muncul error 500 / blank:
   - Buka `/home/USER/gymherbalife/storage/logs/laravel-YYYY-MM-DD.log`, baca pesan error terakhir.
   - Cek error umum: PHP belum 8.3, ekstensi kurang (`pdo_mysql`, `gd`), permission `storage`/`bootstrap/cache`,
     kredensial DB salah, `APP_KEY` kosong, atau path `../gymherbalife` di `public_html/index.php` salah.
   - Cek `https://domainanda.com/.env` harus 404/403 (tidak boleh membuka isi `.env`).
3. Login dengan akun awal dari SQL:
   - Username: `owner`
   - Password: `owner123`
4. Karena `must_change_password = 1`, sistem akan langsung meminta ganti password.
   Buat password owner baru yang kuat (minimal 8 karakter) dan unik. Jangan lewati langkah ini.
5. Setelah masuk Admin:
   - **Pengaturan Diskon**: atur besar diskon member (25%, 35%, 42%, 50%, dst), minimal belanja,
     jam tutup gym, akses gym gratis, batas stok menipis, dan opsi KTP. Identitas usaha & struk
     sudah paten dan tidak perlu diatur lagi dari form.
   - **Pengaturan Diskon → Atur Besar Diskon Member**: sesuaikan aturan diskon member.
   - **Produk** & **Menu**: katalog sudah terisi. Produk memakai nama CAPSLOCK dan punya halaman
     **Daftar Harga** untuk mengisi HPP, VP, retail, serta harga diskon manual 25%, 35%, 42%, 50%.
     Menu langsung berisi harga jual, HPP (modal), dan stok (tanpa varian/add-on). Stok otomatis
     berkurang saat checkout. Owner juga bisa mengubah diskon langsung dari halaman detail member.
   - **Kasir**: buat akun kasir.
6. Uji fitur: buka shift → transaksi POS (produk + menu, member/non-member, bayar cash/QRIS/transfer) →
   lihat struk, void transaksi oleh owner, laporan harian/keuangan, export CSV, upload foto KTP
   (jika fitur KTP dipakai), lalu cek file ada di `storage/app/private/ktp` (bukan di `public_html`).
7. Hapus/bersihkan file ZIP upload dari home jika belum dihapus.

---

## G. Cron Jobs (Opsional, jika menu tersedia di cPanel)

Aplikasi sudah bisa berjalan tanpa cron:

- Pembersihan data teknis/log berjalan otomatis lewat middleware `PruneSystemDataIfDue` saat ada request.
- Reset poin tahunan (`points:reset`) dan prune terjadwal idealnya lewat scheduler.

Jika cPanel paket Anda menyediakan **Cron Jobs**:

1. Cari menu **Cron Jobs** di cPanel → **Add New Cron Job**.
2. Pilih **Once Per Minute** (`* * * * *`).
3. Isi command (ganti `USER` dan cek path PHP CLI 8.3 ke support DomaiNesia jika command gagal):

   ```bash
   /usr/local/bin/ea-php83 /home/USER/gymherbalife/artisan schedule:run >> /dev/null 2>&1
   ```

   Di CloudLinux PHP Selector, path alternatifnya bisa `/opt/alt/php83/usr/bin/php`.
   Jika ragu, tanya support DomaiNesia: "path PHP CLI 8.3 dan apakah Cron Jobs tersedia di paket Nimbus One".
4. Alternatif lain: jalankan `php artisan points:reset` manual tiap awal tahun bila cron tidak tersedia.

---

## H. Backup & Perawatan

- **Backup otomatis hosting**: cPanel menyediakan JetBackup/Remote Backup (mingguan & bulanan). Pastikan
  fitur ini aktif dan sesekali coba restore.
- **Backup manual berkala**: unduh database lewat phpMyAdmin → tab **Export** → Go, dan backup folder
  `/home/USER/gymherbalife/storage/app/private` (foto KTP, jangan dibagikan publik). Simpan salinan di luar server.
- **Disk 2 GB**: aplikasi + vendor sekitar 50 MB; sisa banyak untuk foto KTP (terkompresi ±1600px).
  Pantau **Disk Space Usage** di cPanel, jaga pemakaian di bawah 80%.
- **Update aplikasi** di kemudian hari: build aset di lokal (`npm run build`), siapkan ZIP,
  upload & timpa folder aplikasi (jangan timpa `.env` dan `storage/`), lalu cek log.
  Jika ada migration baru dan server tidak punya SSH: buka phpMyAdmin → database → tab **Import** →
  impor file patch SQL di `docs/deploy/` (untuk update 19 Desember 2026: `update-2026-12-19-hosting.sql`),
  lalu hapus cache config/view jika ada (`bootstrap/cache/*.php` boleh dihapus lewat File Manager).
  Jika punya SSH: cukup `php artisan migrate --force`.
- Jika suatu saat upgrade ke **Nimbus Go/Plus** (ada SSH), Anda bisa menjalankan `php artisan optimize`
  (config/route/view cache) dan composer langsung di server. Di Nimbus One, aplikasi tetap berjalan normal
  tanpa cache tersebut.
- Jangan menaruh file `phpinfo.php`, `.git`, `tests`, `node_modules`, atau file seeder demo di server.

---

## Ringkasan Urutan Cepat

1. cPanel → **Select PHP Version** → PHP 8.3 + ekstensi + opsi upload/memory.
2. cPanel → **SSL/TLS Status** → aktifkan SSL & Force HTTPS.
3. Lokal → buat `gymherbalife-upload.zip` bersih (script B1).
4. cPanel File Manager → buat `/home/USER/gymherbalife` → upload ZIP → extract.
5. Copy isi `public/` ke `public_html` + ganti `public_html/index.php` dengan template.
6. cPanel → **MySQL Database Wizard** → buat database + user + All Privileges.
7. phpMyAdmin → pilih database → **Import** → `docs/deploy/database-production.sql`.
8. Buat `.env` di `/home/USER/gymherbalife/.env` (template D + `APP_KEY` dari `php artisan key:generate --show`).
9. Set permission `storage` dan `bootstrap/cache` → 775 recursive; hapus ZIP.
10. Buka `https://domainanda.com` → login `owner` / `owner123` → ganti password (wajib) →
    atur Pengaturan Diskon, Produk, Menu, Kasir → uji transaksi.
11. Opsional: pasang Cron Jobs scheduler; siapkan rutinitas backup.
