# task.md — Rencana Kerja Bertahap

Mengacu ke PRD.md, mvc.md, security.md, seeder.md, agent.md. Kerjakan berurutan; tiap fase punya **hasil yang bisa dicoba**. Centang `[x]` saat selesai. Estimasi kasar untuk satu developer yang terbiasa dengan Laravel.

| Fase | Fokus | Estimasi |
|---|---|---|
| 0 | Persiapan dan spike | 0,5–1 hari |
| 1 | Fondasi: auth, role, setting, log | 1–2 hari |
| 2 | Katalog: produk, menu, stok | 2 hari |
| 3 | Tier dan customer/member | 2 hari |
| 4 | Mesin transaksi dan POS | 3–4 hari |
| 5 | Struk dan cetak RawBT | 1 hari |
| 6 | Transaksi selesai, void, pass gym | 1–2 hari |
| 7 | Dashboard, laporan, CSV | 2 hari |
| 8 | Hardening dan pengujian | 1–2 hari |
| 9 | Deploy cPanel | 1 hari |
| 10 | UAT dan go-live | 1–2 hari |

---

## Fase 0 — Persiapan dan Spike

- [x] Cek versi PHP di cPanel (MultiPHP Manager / Select PHP Version), ekstensi (`gd`, `mbstring`, `pdo_mysql`, `fileinfo`, `intl` bila ada), ketersediaan SSH dan Composer. — Lokal: PHP 8.3.16 (Laragon); `gd`, `mbstring`, `pdo_mysql`, `fileinfo`, `intl`, `zip` tersedia; Composer 2.8.11. cPanel dicek saat deploy (Fase 9).
- [x] Putuskan versi Laravel: PHP ≥ 8.3 → Laravel 13; PHP 8.2 → Laravel 12. — PHP 8.3.16 → Laravel 13.44.1.
- [x] Buat proyek, repo git, `.gitignore`, `.env.example`; set `APP_TIMEZONE=Asia/Makassar`, `APP_LOCALE=id`.
- [x] Pasang Tailwind + Alpine.js via Vite; layout dasar responsif.
- [ ] **Spike RawBT**: cetak teks dari halaman web (Android Chrome) ke printer thermal asli; catat format URL/intent yang bekerja dan lebar karakter (32/48). Hasil dicatat di mvc.md §10. — Dikerjakan developer.
- [ ] **Spike deploy**: deploy halaman "hello" ke cPanel dengan struktur kode di luar `public_html` untuk memastikan alur deploy sebelum fitur banyak. — Dikerjakan developer.
- [x] Siapkan Pint, PHPUnit/Pest, dan database test (SQLite in-memory untuk test cepat atau MySQL test, konsisten). — PHPUnit + MySQL test `gym_herbalife_test`; guard `_test` di `tests/TestCase.php`.

**Selesai bila:** halaman hello online di cPanel, dan satu struk contoh tercetak dari web.

## Fase 1 — Fondasi

- [x] Migration `users` (+ `username`, `role`, `is_active`, `must_change_password`, `last_login_at`), enum `Role`.
- [x] Login/logout, rate limit, regenerate sesi, `EnsureRole`, `EnsureActiveUser`, `SecurityHeaders`. — Plus `EnsurePasswordChanged` untuk paksa ganti password.
- [x] Migration dan `SettingService` (cache), halaman Pengaturan (aturan gym, spend, stok, KTP, struk).
- [x] `activity_logs` + `ActivityLogger`; catat login/logout/login gagal.
- [x] Halaman log aktivitas (owner) dengan filter tanggal/user/aksi.
- [x] CRUD akun kasir (owner): buat, nonaktifkan, reset password.
- [x] Halaman ganti password wajib untuk `must_change_password`.
- [x] `ProductionSeeder`: Setting, Owner (lihat seeder.md).
- [x] Test: login benar/salah, lockout, kasir → `/admin/*` 403, user nonaktif ditolak. — 34 test lulus, termasuk setting/log/kasir/seeder.

**Selesai bila:** owner dan kasir bisa login, owner bisa membuat kasir dan melihat log.

## Fase 2 — Katalog

- [x] Migration `products`, `stock_movements`; CRUD produk (soft delete, aktif/nonaktif).
- [x] `StockService` (deduct/restore/adjust) + halaman penyesuaian stok + riwayat.
- [x] Migration `menus`, `menu_options`; form menu dengan varian dan add-on dinamis (Alpine).
- [x] Validasi: menu aktif minimal 1 varian aktif.
- [x] Penanda stok menipis.
- [x] Test: penyesuaian stok mencatat movement; menu tanpa varian ditolak. — 56 test lulus, termasuk CRUD produk/menu, stok negatif, dan otorisasi kasir.

**Selesai bila:** owner bisa mengisi katalog dan stok lengkap dengan varian/add-on menu.

## Fase 3 — Tier dan Customer/Member

- [x] Migration `member_tiers`, `member_tier_histories`, `customers`; `MemberTierSeeder` (4 tier: 25/35/42/50).
- [x] CRUD tier dengan validasi `min_spend` naik terhadap `level`; larang hapus tier berisi member; banner "angka contoh".
- [x] `PhoneNormalizer`, `KtpStorage` (validasi mime, re-encode GD, disk privat).
- [x] CRUD customer/member; **form input member lama** (tier + `opening_spend` + riwayat `import`).
- [x] `MemberKtpController` (stream privat, hanya owner, tercatat di log).
- [x] Halaman **Daftar Member** dengan tab per tier, pencarian nama/HP, tombol WhatsApp.
- [x] Detail member: identitas, KTP, spend, riwayat tier, riwayat transaksi (menyusul fase 4).
- [x] `MembershipService::applySpend`, `recalculate`, `reevaluateAllTiers` + command `spend:recalculate`.
- [x] Test: HP unik/normalisasi, auto-join, lompat tier, tier tidak turun, upload `.php` ditolak, kasir tidak bisa lihat KTP. — 73 test lulus; UI memakai token dari `docs/design (1).md`.

**Selesai bila:** owner bisa mendaftarkan member lama dan melihat daftar per tier.

## Fase 4 — Mesin Transaksi dan POS

- [x] Migration `transactions`, `transaction_items`, `transaction_item_addons`, `invoice_sequences`. — Plus `gym_passes` untuk integritas pass di checkout.
- [x] `PricingService` (diskon hanya produk, snapshot tier, pembulatan half-up).
- [x] `InvoiceNumberGenerator` dengan lock.
- [x] `CheckoutService` sesuai pseudo-code mvc.md (idempotency, lock, stok, spend, tier, log). — Termasuk `GymPassService` dan `VoidService` backend untuk data demo.
- [x] UI POS: cari customer + quick-create (nama, HP, KTP opsional), grid/cari item, keranjang (qty, varian, add-on), panel ringkasan (subtotal, diskon, total, info bonus gym), pembayaran + kembalian, pengingat "tautkan customer". — Alpine, mobile tab Item/Keranjang, desktop 2 kolom.
- [x] `CheckoutRequest` dan throttle.
- [x] Test **tabel contoh PRD §10** satu per satu + konkurensi + idempotency + stok kurang. — 89 test lulus; idempotency, dua checkout berurutan, stok kurang, manipulasi harga, void.

**Selesai bila:** semua contoh perhitungan PRD lulus sebagai test dan kasir bisa menyelesaikan transaksi dari HP.

## Fase 5 — Struk dan Cetak

- [x] `ReceiptService::render` (32/48 kolom, nama usaha, invoice, kasir, item + varian + add-on, diskon, total, bayar, kembalian, info pass gym berlaku sampai jam X, footer).
- [x] Endpoint `GET /transactions/{trx}/receipt`; modal **preview** + tombol **Cetak** (RawBT) + fallback `window.print()`.
- [x] Cetak otomatis menawarkan modal setelah transaksi selesai; cetak ulang dari detail transaksi. — Modal sukses POS menampilkan struk; halaman detail transaksi dan tombol cetak ulang menyusul di Fase 6.
- [x] Test: format struk (lebar baris, pemotongan nama panjang), tidak ada data sensitif di struk (tanpa KTP). — 93 test lulus; RawBT URL `rawbt:base64,...` belum diuji di printer asli (spike developer).

**Selesai bila:** struk tampil di modal dan tercetak di printer asli.

## Fase 6 — Transaksi Selesai, Void, Pass Gym

- [x] Migration `gym_passes`; `GymPassService` (syarat: subtotal ≥ setting, opsi wajib produk, `expires_at` = tanggal + `gym_close_time`).
- [x] Halaman **Transaksi Selesai**: tabel, filter rentang tanggal + shortcut Hari ini/Minggu ini/Bulan ini, cari invoice/nama/HP, filter metode/status/member-umum/kasir, filter **Pass gym aktif hari ini**, kolom badge pass.
- [x] Detail transaksi.
- [x] `VoidService` + UI void (owner, alasan wajib): stok kembali, spend dihitung ulang, pass `void`, tier tetap, log.
- [x] Test: pass hanya di tanggal sama dan sebelum jam tutup, pass batal saat void, kasir tidak bisa void, minggu dimulai Senin. — 99 test lulus; filter kasir & preset minggu diuji.

**Selesai bila:** kasir bisa melihat siapa saja yang punya pass aktif hari ini dan owner bisa void dengan benar.

## Fase 7 — Dashboard, Laporan, CSV

- [ ] Dashboard owner: omzet, jumlah transaksi, rata-rata, pass terbit, member baru, grafik harian, produk terlaris, stok menipis; filter hari ini/minggu ini/bulan ini/kustom.
- [ ] Laporan: penjualan harian, produk terlaris, daftar member (dengan filter tier).
- [ ] `CsvExporter` (streaming, BOM, sanitasi formula) + `ExportController` untuk: transaksi selesai, daftar member, penjualan harian, produk terlaris, log aktivitas, pergerakan stok.
- [ ] Export mengikuti filter yang sedang aktif; tercatat di log.
- [ ] Test: angka dashboard sama dengan jumlah transaksi uji, CSV injection, kasir 403 untuk export.

**Selesai bila:** owner dapat melihat omzet dan mengunduh CSV yang rapi di Excel.

## Fase 8 — Hardening dan Pengujian

- [ ] Telusuri seluruh checklist security.md; centang yang selesai, kerjakan yang tersisa.
- [ ] Jalankan `composer audit`; perbarui dependensi.
- [ ] Cek N+1 (aktifkan `Model::preventLazyLoading()` di lokal) dan tambahkan indeks yang kurang.
- [ ] Uji performa dengan data 10.000 transaksi (seed demo besar) di halaman transaksi dan dashboard.
- [ ] Uji tampilan di HP (layar 360px) untuk POS dan Transaksi Selesai.
- [ ] Siapkan error page 403/404/500 berbahasa Indonesia.
- [ ] Siapkan `spend:recalculate --dry-run` sebagai pemeriksa konsistensi.

**Selesai bila:** semua test hijau, tidak ada temuan keamanan terbuka.

## Fase 9 — Deploy cPanel

- [ ] Buat database + user MySQL khusus di cPanel; catat kredensial hanya di `.env` server.
- [ ] Atur versi PHP domain sesuai kebutuhan Laravel.
- [ ] Struktur: upload kode ke folder di luar `public_html` (mis. `~/app-gym`), isi `public/` ke `public_html` (atau document root subdomain), sesuaikan path `index.php` (`__DIR__.'/../app-gym/...'`).
- [ ] Build lokal: `composer install --no-dev -o`, `npm run build`; upload `vendor` bila Composer tidak ada di server.
- [ ] `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, `SESSION_SECURE_COOKIE=true`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=database|file`.
- [ ] `php artisan migrate --force`, `db:seed --class=ProductionSeeder --force` (atau alternatif import SQL), lalu ganti password owner hasil seeder.
- [ ] `config:cache`, `route:cache`, `view:cache`; atur izin folder (storage 775).
- [ ] Pasang HTTPS (AutoSSL) + redirect; uji `domain/.env` tidak bisa diakses.
- [ ] Cron: `* * * * * /usr/local/bin/php /home/USER/app-gym/artisan schedule:run` (bila dipakai) dan backup harian.
- [ ] Jadwalkan backup DB + KTP, unduh salinan di luar server, **uji restore**.

**Selesai bila:** aplikasi berjalan di domain, HTTPS aktif, backup terjadwal dan teruji.

## Fase 10 — UAT dan Go-Live

- [ ] Owner mengganti angka tier dummy, jam tutup gym, data struk.
- [ ] Input member lama satu per satu (opening_spend + tier).
- [ ] Input produk, stok awal, menu beserta varian/add-on.
- [ ] Skenario UAT dengan kasir: transaksi member, non-member, menu saja, produk saja, void, cetak ulang, cek pass gym, export CSV.
- [ ] Konfirmasi asumsi PRD §9 (A1–A8) dan perbaiki setting bila perlu.
- [ ] Pelatihan singkat kasir (1 halaman panduan: alur POS, tautkan customer, cetak, cek pass).
- [ ] Pantau 1 minggu pertama: periksa log, selisih kas vs sistem, `spend:recalculate --dry-run`.

---

## Matriks Test Prioritas

| ID | Skenario | Ekspektasi |
|---|---|---|
| T1 | Member T1 beli produk 300k + menu 40k | total 274.000; pass ✅ |
| T2 | Customer baru belanja produk 650k | tanpa diskon; jadi member T1 |
| T3 | Transaksi berikutnya produk 100k | diskon 22.000; total 78.000 |
| T4 | Menu saja 70k | tanpa diskon; pass ✅ (A2); spend 0 (A1) |
| T5 | Produk 60k | tidak dapat pass |
| T6 | Spend melompati beberapa tier | langsung ke tier tertinggi yang terpenuhi |
| T7 | Void transaksi | stok kembali, pass batal, spend turun, tier tetap |
| T8 | Dua checkout paralel customer sama | spend benar, tidak ada tier ganda |
| T9 | Klien memanipulasi harga/diskon | server mengabaikan |
| T10 | Stok kurang | transaksi ditolak, tidak ada perubahan data |
| T11 | Ubah angka tier | transaksi lama tak berubah; member tak otomatis pindah |
| T12 | Pass lewat jam tutup / hari berbeda | tidak aktif |
| T13 | Kasir ke URL owner | 403 |
| T14 | CSV dengan sel berawalan `=` | disanitasi |
