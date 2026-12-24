# agent.md — Panduan untuk AI Coding Agent

Dokumen ini dibaca agent (Claude Code atau sejenisnya) sebelum menulis kode. Sumber kebenaran: **PRD.md** (apa), **mvc.md** (struktur), **security.md** (aturan keamanan), **seeder.md** (data awal), **task.md** (urutan kerja). Jika dokumen bertentangan dengan permintaan baru, berhenti dan tanyakan ke developer.

---

## 1. Konteks Singkat

Aplikasi POS penjualan Herbalife (produk + menu minuman) dengan: bonus gym harian bila subtotal satu transaksi ≥ Rp65.000, membership berjenjang berbasis akumulasi belanja seumur hidup, diskon member berlaku untuk **produk dan menu**. Satu outlet, dua peran (owner, kasir), deploy ke cPanel shared hosting.

## 2. Stack dan Batasan

- Laravel (13 bila PHP ≥ 8.3, selain itu 12), PHP sesuai server, **MySQL**.
- Blade + Tailwind + Alpine.js. **Tanpa** Livewire/Inertia/SPA, **tanpa** Redis, **tanpa** queue worker (`QUEUE_CONNECTION=sync`).
- Tambahan paket Composer/NPM harus minimal dan disetujui developer. Jangan memasang paket hanya untuk hal yang bisa dilakukan native (CSV, role sederhana, pagination).
- Build aset dilakukan di lokal; server tidak menjalankan `npm`.
- Zona waktu `Asia/Makassar`. Bahasa UI: **Indonesia**. Kode, nama tabel/kolom/class: **Inggris**.
- Uang: integer rupiah. **Dilarang float** untuk uang.

## 3. Aturan Bisnis yang Tidak Boleh Dilanggar

1. Diskon member berlaku untuk item `product` dan `menu`. Harga produk setelah diskon memakai harga manual per aturan diskon di `product_tier_prices`; menu memakai persentase diskon.
2. Diskon memakai tier customer **sebelum** transaksi berjalan; tier baru berlaku di transaksi berikutnya.
3. Gym pass: subtotal **sebelum diskon** ≥ `gym_bonus_min_total`, satu transaksi, berlaku tanggal itu sampai `gym_close_time`.
4. Spend = total setelah diskon item produk (+ menu hanya bila `spend_includes_menu`). Akumulasi seumur hidup: `opening_spend + Σ spend_amount`.
5. Tier hanya naik otomatis. Void tidak menurunkan tier.
6. Transaksi selesai tidak bisa diedit; koreksi = void (owner, alasan wajib).
7. Semua angka uang dihitung ulang di server (`PricingService`); jangan percaya angka dari klien.
8. Angka tier, threshold, aturan gym ada di database (settings/tiers). **Jangan hardcode** angka 65000, 600000, 22%, dsb. di kode selain seeder.

## 4. Konvensi Kode

- Controller tipis (≤ ~30 baris per method); logika di `app/Services`.
- Validasi di FormRequest. Otorisasi di Policy/middleware.
- Eloquent dengan `$fillable` eksplisit, `casts()` untuk enum/bool/tanggal, eager loading untuk hindari N+1.
- Operasi multi-tabel dalam `DB::transaction`; gunakan `lockForUpdate` sesuai mvc.md.
- Query pencarian: parameter binding; escape `%` dan `_`.
- Blade: `{{ }}` saja. Komponen UI kecil dipakai ulang (`date-range-filter`, `wa-button`, `badge-tier`).
- Migration: satu migration per tabel, indeks sesuai mvc.md, FK dengan `restrictOnDelete` untuk data transaksi.
- PSR-12, jalankan `./vendor/bin/pint` sebelum commit.
- Nama commit: `feat:`, `fix:`, `test:`, `docs:`, `chore:`.

## 5. Larangan

- Jangan menyimpan foto KTP di `public/` atau lewat `storage:link`. Gunakan disk privat + controller stream.
- Jangan menulis `$guarded = []`, `DB::raw` dengan input user, atau `{!! !!}` untuk data user.
- Jangan membuat endpoint update untuk transaksi selesai, `activity_logs`, atau `stock_movements`.
- Jangan menaruh password/secret asli di kode, seeder, atau repo. Kredensial seeder (`owner`/`owner123`, `kasir`/`kasir123`) hanya untuk lokal/demo, ganti saat produksi.
- Jangan menjalankan `migrate:fresh` atau perintah destruktif terhadap database non-lokal.
- Jangan menambahkan fitur di luar PRD (manajemen gym, paket/bundle, payment gateway, multi-outlet, stok bahan menu) tanpa persetujuan.
- Jangan menyembunyikan fitur owner hanya lewat UI; selalu cek di server.

## 6. Cara Bekerja (loop per tugas)

1. Baca tugas di **task.md**; kerjakan **satu tugas** (atau satu fase kecil) sekali waktu.
2. Tulis test dulu untuk aturan bisnis/keamanan terkait (lihat tabel test di task.md dan security.md §10).
3. Implementasi minimal yang membuat test lulus.
4. Jalankan: `php artisan test`, `./vendor/bin/pint --test`.
5. Centang tugas di task.md, ringkas perubahan (file utama + keputusan penting) dalam 3–5 baris.
6. Bila ada ketidakjelasan aturan bisnis, **tanya**; jangan menebak. Catat jawaban di PRD bagian Asumsi.

## 7. Definisi Selesai (per tugas)

- Test relevan ada dan lulus; test lama tidak rusak.
- Tidak ada N+1 pada halaman daftar (cek dengan `preventLazyLoading` di lokal).
- Otorisasi diuji (kasir vs owner).
- Pesan error dan label UI berbahasa Indonesia, tampilan nyaman di layar HP.
- Aksi penting menulis `activity_logs`.
- Tidak ada `dd()`, `dump()`, `console.log`, atau data dummy tertinggal.

## 8. Perintah Berguna

```bash
composer install && cp .env.example .env && php artisan key:generate
php artisan migrate:fresh --seed          # LOKAL saja
php artisan test
./vendor/bin/pint
npm run dev | npm run build
php artisan spend:recalculate --dry-run   # cek konsistensi spend
```

## 9. Pertanyaan yang Harus Diajukan Agent ke Developer (bila belum terjawab)

- Versi PHP di cPanel Domainesia? (menentukan Laravel 12/13)
- Apakah SSH/Terminal cPanel tersedia? (menentukan cara migrate/seed)
- Jam tutup gym sebenarnya, nama dan alamat usaha untuk struk?
- Lebar kertas printer (58mm/80mm) dan hasil uji RawBT dengan printer asli?
- Konfirmasi asumsi A1 (spend hanya produk) dan A2 (menu-saja dapat pass gym).

## 10. Template Prompt Awal untuk Agent

> Baca PRD.md, mvc.md, security.md, seeder.md, task.md, agent.md. Kerjakan Fase 1 di task.md. Ikuti aturan di agent.md. Tulis test lebih dulu, jalankan test dan pint, centang tugas, lalu ringkas hasilnya. Jangan mengerjakan fase berikutnya sebelum saya setujui.
