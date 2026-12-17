# Laporan Whitebox Testing

Tanggal: 17 Desember 2026
Stack: Laravel 13, PHP 8.3, MySQL, Blade + Tailwind + Alpine.js

## 1. Ringkasan eksekusi

- Automated test suite: **134 test lulus, 917 assertion**.
- Test lama: 121 test (semua tetap lulus).
- Test tambahan: 13 test pada `AutoPruneTest`, `ExportWhiteboxTest`, `WhiteboxRegressionTest`, `CashierDashboardTest`, `DemoPurgeTest`.
- `php artisan system:prune --dry-run`: berjalan normal dan melaporkan semua tabel yang diperiksa.
- `php artisan schedule:list`: `points:reset` (tahunan) dan `system:prune` (setiap jam menit ke-15) terdaftar.
- Perilaku cetak RawBT (lebar 80 mm/576 dot, ESC/POS, feed + auto-cut) **tidak diubah** karena sudah terverifikasi di printer asli.

## 2. Area yang direview (whitebox)

| Modul | File/fokus utama | Hasil |
|---|---|---|
| Autentikasi & otorisasi | LoginController, middleware role/active/password, route admin | Sesuai |
| Checkout & pricing | CheckoutService, PricingService, InvoiceNumberGenerator | Sesuai (row lock, idempotency, harga server) |
| Stok | StockService, ProductController | Ditemukan bug soft-delete (diperbaiki) |
| Void | VoidService, CashLedgerService, GymPassService | Ditemukan bug soft-delete produk (diperbaiki) |
| Membership & poin | MembershipService, TierRequest | Sesuai |
| Shift & kas | ShiftService, FinancialController, CashLedgerService | Ditemukan bug relasi kas ke shift (diperbaiki) |
| Laporan & export | ReportingService, ExportController, ShiftController, CsvExporter | Ditemukan bug header CSV, filter, dan pagination export (diperbaiki) |
| Struk & RawBT | ReceiptService, CSS print, modal preview | Dipertahankan, test lulus |
| Log & retensi data | SystemPruneService, command, scheduler, middleware | Ditambahkan dan diuji |

## 3. Bug yang ditemukan dan diperbaiki

### BUG-01 — Void gagal jika produk sudah di-soft-delete (High)
- **Penyebab:** `StockService::applyLines()` memakai `Product::query()` yang otomatis mengecualikan produk terhapus. Saat transaksi yang berisi produk terhapus di-void, stok tidak bisa dikembalikan dan proses void gagal.
- **Perbaikan:** gunakan `Product::withTrashed()->lockForUpdate()->find(...)`.
- **Regression test:** `WhiteboxRegressionTest::test_void_transaction_succeeds_even_if_product_was_soft_deleted`.

### BUG-02 — Header CSV transaksi tidak sinkron dengan isi baris (Medium)
- **Penyebab:** baris export berisi 15 kolom (termasuk status bayar), tetapi header hanya 14 kolom. Akibatnya kolom Metode/Status/Pass gym/Alasan void bergeser saat dibuka di Excel.
- **Perbaikan:** tambahkan header `Status bayar` sebelum `Metode`.
- **Regression test:** `ExportWhiteboxTest::test_transactions_csv_header_matches_row_columns`.

### BUG-03 — Filter status bayar tidak diterapkan pada export transaksi (Medium)
- **Penyebab:** halaman transaksi mengirim `payment_status`, tetapi `ExportController` belum memvalidasi/menerapkan filter tersebut.
- **Perbaikan:** tambahkan rule `Rule::enum(PaymentStatus::class)` dan kondisi query.
- **Regression test:** `ExportWhiteboxTest::test_transactions_csv_applies_payment_status_filter`.

### BUG-04 — Export CSV berpotensi melewatkan baris saat data >500 dan urutan tanggal berbeda dari ID (High)
- **Penyebab:** `lazyById(500)` dipakai bersama `orderBy('paid_at')`/`orderBy('created_at')`/`orderBy('name')`. `lazyById` mem-paginate berdasarkan ID sehingga baris dengan ID lebih kecil yang urutannya di belakang bisa terlewat.
- **Perbaikan:** gunakan `lazy(500)` pada export transaksi, member, log aktivitas, pergerakan stok, dan shift.
- **Regression test:** `ExportWhiteboxTest::test_transactions_csv_does_not_skip_rows_when_date_order_differs_from_id_order` (505 transaksi dengan urutan tanggal terbalik dari ID).

### BUG-05 — Pencatatan kas owner tidak terhubung ke shift aktif yang dipakai untuk cek saldo (Medium)
- **Penyebab:** `FinancialController` mengecek saldo dari shift aktif, tetapi `CashLedgerService::record()` dipanggil tanpa parameter shift sehingga `shift_id` kosong bila owner tidak punya shift sendiri.
- **Perbaikan:** teruskan `$activeShift` ke `CashLedgerService::record()`. Kas keluar/masuk kini mengurangi/menambah kas shift yang sama dengan yang ditampilkan.
- **Regression test:** `WhiteboxRegressionTest::test_owner_cash_movement_is_attached_to_the_active_shift_used_for_balance_check`.

## 4. Fitur auto-clean data/log

Tujuan: database hosting tidak penuh karena data teknis/log yang terus tumbuh, tanpa menghapus data bisnis penting (transaksi, member, stok, shift, kas, KTP).

### Yang dibersihkan otomatis
| Data | Aturan default | Config env |
|---|---|---|
| Cache kedaluwarsa | `expiration <= now` | — |
| Cache lock kedaluwarsa | `expiration <= now` | — |
| Session kedaluwarsa | lebih tua dari `SESSION_LIFETIME` (120 menit) | `SESSION_LIFETIME` |
| Token reset password | > 24 jam | `RETENTION_PASSWORD_RESET_HOURS` |
| Job antrean lama | > 30 hari | `RETENTION_JOBS_DAYS` |
| Failed jobs | > 30 hari | `RETENTION_FAILED_JOBS_DAYS` |
| Job batches selesai/batal | > 30 hari | `RETENTION_JOB_BATCHES_DAYS` |
| Activity log (log aktivitas penting) | **Tidak dihapus otomatis** (default `0` = permanen). Bila owner secara sadar mengisi angka > 0, baru dibersihkan setelah umur tersebut | `RETENTION_ACTIVITY_LOGS_DAYS=0` |
| File log di `storage/logs` | file > 14 hari dihapus; file > 5 MB dipangkas menyisakan bagian akhir | `RETENTION_LOG_FILES_DAYS`, `RETENTION_LOG_FILE_MAX_MB` |

Data transaksi, item transaksi, member, tier, produk, menu, stok, pergerakan stok, shift, kas, file KTP, dan **activity log / log aktivitas penting** tidak pernah dihapus otomatis secara default.

### Cara kerja
1. **Command manual:** `php artisan system:prune` (tambah `--dry-run` untuk simulasi).
2. **Scheduler:** `system:prune` dijadwalkan setiap jam menit ke-15 (`routes/console.php`).
3. **Fallback tanpa cron:** middleware `PruneSystemDataIfDue` menjalankan pembersihan sekali per 24 jam setelah request web selesai (ditandai file `storage/framework/system-prune.at`). Bisa dimatikan dengan `RETENTION_AUTO_PRUNE_ON_REQUEST=false` bila cron sudah berjalan.
4. Pembersihan memakai batch/chunk agar aman untuk tabel besar.

Test: `tests/Feature/AutoPruneTest.php` (5 test lulus).

## 5. Catatan risiko yang tersisa (untuk hosting)

- Ganti password default owner seeder (`owner123`) segera setelah deploy dan pastikan `APP_ENV=production`, `APP_DEBUG=false`.
- Backup rutin database + folder KTP tetap wajib; auto-clean bukan pengganti backup.
- Data transaksi sengaja tidak dihapus. Untuk operasional bertahun-tahun, pantau ukuran database dan pertimbangkan arsip/export berkala.
- Uji beban multi-user nyata (beberapa kasir bersamaan) di staging sebelum go-live; kode sudah memakai `lockForUpdate` dan idempotency token, namun pengujian race nyata tetap disarankan.
- Pastikan cron hosting menjalankan `php artisan schedule:run` tiap menit agar `points:reset` tahunan dan `system:prune` berjalan optimal.
