# security.md — Standar Keamanan

Mengacu ke PRD.md dan mvc.md. Data sensitif utama: **foto KTP**, nomor HP, riwayat belanja customer. Catatan: ini panduan teknis, bukan nasihat hukum. Karena KTP termasuk data pribadi, pastikan owner memberi tahu customer tujuan penyimpanannya dan hanya menyimpan seperlunya.

---

## 1. Autentikasi dan Sesi

- [ ] Password di-hash (`Hash::make`, bcrypt/argon2 bawaan Laravel). Minimal 10 karakter untuk kasir, 12 untuk owner.
- [ ] Login rate limit: 5 percobaan/menit per kombinasi username+IP, lalu lockout sementara.
- [ ] Pesan error login generik ("username atau password salah").
- [ ] `session()->regenerate()` setelah login; invalidasi sesi + regenerate token saat logout.
- [ ] Cookie sesi: `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, `SESSION_LIFETIME` 120 menit (idle).
- [ ] Akun `is_active=false` langsung ditolak di middleware `EnsureActiveUser` (sesi berjalan ikut terputus).
- [ ] `must_change_password` untuk owner awal dan setiap reset password kasir.
- [ ] Tidak ada registrasi publik. Akun hanya dibuat owner.
- [ ] Login, logout, dan login gagal masuk `activity_logs` (tanpa menyimpan password).

## 2. Otorisasi

- [ ] Semua route di balik `auth`; route owner di balik `role:owner`.
- [ ] Cek peran **di server** pada setiap aksi, bukan hanya menyembunyikan menu.
- [ ] Policy untuk void transaksi, lihat KTP, kelola akun.
- [ ] Kasir tidak bisa mengakses `/admin/*` (test otomatis: kasir → 403).
- [ ] Kasir tidak menerima field sensitif di respons pencarian customer: hanya `id, nama, HP, tier, persen diskon`. Tanpa path KTP.

## 3. Integritas Transaksi (anti-fraud dan anti-race)

- [ ] **Harga, diskon, subtotal, total tidak pernah diambil dari klien.** Klien hanya kirim `item id`, `qty`, `varian/add-on id`, `customer id`, `metode bayar`, `amount_paid`.
- [ ] Seluruh checkout dalam `DB::transaction` dengan `lockForUpdate` pada customer dan produk (urut id).
- [ ] `client_token` unik per submit untuk mencegah dobel klik / retry jaringan.
- [ ] Transaksi selesai immutable: tidak ada endpoint update; hanya void oleh owner dengan alasan.
- [ ] Void menulis log dan membalik stok/pass/spend dalam satu DB transaction.
- [ ] Uang pakai integer; validasi `qty` 1..999, harga ≥ 0.
- [ ] `activity_logs` dan `stock_movements` tidak punya UI edit/hapus. Pertimbangkan user DB terpisah tanpa hak DELETE bila hosting mengizinkan.
- [ ] Perubahan setting dan tier dicatat (nilai lama → baru).

## 4. Validasi Input dan Serangan Web

- [ ] Semua input lewat FormRequest dengan rules ketat (tipe, panjang, `exists`, `unique`).
- [ ] Mass assignment: `$fillable` eksplisit di semua model; tidak ada `$guarded = []`.
- [ ] **XSS**: output memakai `{{ }}`; larang `{!! !!}` kecuali untuk HTML hasil sanitasi sendiri (idealnya tidak ada).
- [ ] **CSRF**: `@csrf` di semua form; AJAX mengirim header `X-CSRF-TOKEN`.
- [ ] **SQL injection**: hanya Eloquent/Query Builder dengan binding; larang `DB::raw` berisi input user.
- [ ] Pencarian: escape karakter wildcard `%` dan `_` pada LIKE.
- [ ] Tautan WhatsApp: nomor dari data ter-normalisasi (digit saja) → `https://wa.me/{digits}`; tidak menyisipkan teks bebas tanpa `urlencode`; `rel="noopener noreferrer"`.
- [ ] Security headers via middleware: `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `Permissions-Policy` minimal, `Strict-Transport-Security` (setelah HTTPS stabil). CSP bertahap (mulai `report-only`, perhatikan Alpine.js).

## 5. Foto KTP (prioritas tinggi)

- [ ] Simpan di **disk privat** (`storage/app/private/ktp`), bukan `public/` dan **tidak** lewat `storage:link`.
- [ ] Tampilkan hanya via `MemberKtpController@show` (auth + role owner) yang men-stream file; tidak ada URL statis.
- [ ] Validasi: ekstensi `jpg,jpeg,png`, MIME asli (cek isi file, bukan hanya ekstensi), maks 4 MB.
- [ ] **Re-encode** gambar dengan GD (hapus EXIF/metadata lokasi, batasi sisi terpanjang ±1600px, kualitas JPEG ~80) → hemat disk 2GB dan menghapus payload tersembunyi.
- [ ] Nama file acak (`Str::uuid()`), jangan memakai nama asli upload.
- [ ] Respons gambar: `Cache-Control: private, no-store`, `Content-Disposition: inline`, `X-Content-Type-Options: nosniff`.
- [ ] Setiap akses lihat/unduh/hapus KTP tercatat di `activity_logs`.
- [ ] Hapus file lama saat KTP diganti/customer dihapus.
- [ ] Batasi di `.htaccess` folder storage agar tidak bisa diakses langsung (cadangan kalau struktur salah).
- [ ] Backup KTP disimpan terpisah dari `public_html` dan tidak dibagikan.

## 6. Export CSV

- [ ] Hanya owner. Throttle 10/menit.
- [ ] **CSV/formula injection**: sel yang diawali `=`, `+`, `-`, `@`, tab, atau CR diberi awalan `'`.
- [ ] Kirim UTF-8 dengan BOM agar terbuka benar di Excel.
- [ ] Streaming per chunk (hindari memuat semua baris ke memori shared hosting).
- [ ] Export tidak menyertakan path/foto KTP; HP boleh karena fungsi bisnis, tapi export dicatat di log.
- [ ] Batasi rentang export (mis. maks 12 bulan per file) bila data besar.

## 7. Konfigurasi dan Deployment (cPanel)

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` unik (jangan pakai key dev).
- [ ] **Kode Laravel di luar `public_html`**; hanya isi `public/` yang terbuka. `.env` tidak boleh bisa diakses via browser (uji: buka `domain/.env` → harus 404/403).
- [ ] Paksa HTTPS (AutoSSL cPanel + redirect di `.htaccess`), `APP_URL=https://…`.
- [ ] Izin file: folder 755, file 644, `storage` dan `bootstrap/cache` 775 (bukan 777).
- [ ] `.htaccess`: nonaktifkan directory listing (`Options -Indexes`), blok akses ke file dotfile dan `*.log`.
- [ ] `composer install --no-dev --optimize-autoloader`; jalankan `config:cache`, `route:cache`, `view:cache`.
- [ ] Hapus file tidak perlu di server: `phpinfo.php`, `.git`, `tests`, `node_modules`.
- [ ] Log error ke `storage/logs` dengan rotasi (`LOG_CHANNEL=daily`, simpan 14 hari); jangan menampilkan stack trace ke user.
- [ ] Rahasia (password DB, key) hanya di `.env`; `.env` tidak pernah di-commit (`.gitignore`).
- [ ] User database MySQL khusus aplikasi, hak minimum pada satu database.
- [ ] Update dependency berkala (`composer audit`) dan ikuti patch keamanan Laravel/PHP.

## 8. Backup dan Pemulihan

- [ ] Backup database harian (cron `mysqldump` atau fitur Backup cPanel), simpan 14 hari + 1 per bulan.
- [ ] Backup folder `storage/app/private` (KTP) mingguan.
- [ ] Salinan backup **di luar server** (unduh ke penyimpanan owner/drive pribadi).
- [ ] Uji restore minimal sekali sebelum go-live dan tiap 3 bulan.
- [ ] Pantau sisa disk (paket 2GB): batas peringatan di 80%.

## 9. Privasi Data

- [ ] Kumpulkan seperlunya: nama, HP, foto KTP. Tidak ada NIK yang diketik terpisah kecuali dibutuhkan.
- [ ] Tampilkan HP lengkap hanya untuk owner; kasir hanya lihat saat memilih customer di POS.
- [ ] Prosedur hapus data customer atas permintaan: hapus KTP dan anonimkan identitas, transaksi tetap ada untuk pembukuan.
- [ ] Jangan memasukkan data customer ke layanan eksternal (analytics/pihak ketiga) tanpa persetujuan.

## 10. Test Keamanan Wajib (otomatis)

| Test | Ekspektasi |
|---|---|
| Kasir akses `/admin/*` | 403 |
| Tamu akses `/pos` | redirect ke login |
| Kasir akses `/admin/members/{id}/ktp` | 403 |
| Tamu akses URL KTP langsung | 403/redirect |
| Checkout dengan harga/total dari klien | diabaikan; hasil sesuai hitungan server |
| Checkout dobel dengan `client_token` sama | satu transaksi |
| Dua checkout paralel, customer sama | spend & tier konsisten |
| Upload `.php` yang dinamai `.jpg` | ditolak |
| Export dengan nama `=cmd\|...` | sel diawali `'` |
| Login 6× salah | lockout |
| Void oleh kasir | 403 |
| User nonaktif dengan sesi aktif | ditolak di request berikutnya |
