# PRD — Sistem Penjualan Herbalife dengan Bonus Gym & Membership Berjenjang

Versi: 1.0 (draft siap build) · Tanggal: 26 Nov 2026 · Stack: Laravel + MySQL, deploy ke cPanel (Domainesia 2GB SSD)

---

## 1. Ringkasan

Aplikasi web kasir (POS) untuk usaha penjualan Herbalife (produk dan menu minuman) yang juga mengelola gym sebagai **bonus**, bukan bisnis utama.

Tiga mekanisme inti:
1. **Bonus gym harian**: satu transaksi dengan total pesanan ≥ Rp65.000 memberi akses gym sepuasnya pada hari itu sampai gym tutup.
2. **Membership berjenjang**: akumulasi belanja seumur hidup menentukan tier (1..5). Setiap tier punya threshold dan persen diskon yang bisa diubah owner di menu Pengaturan.
3. **Sistem mengingat customer**: kasir cukup mencari nama/nomor HP, spend bertambah otomatis, tier naik otomatis.

## 2. Tujuan dan Non-Goals

**Tujuan**
- Kasir bisa menyelesaikan transaksi cepat (cari customer → pilih item → bayar → cetak struk).
- Diskon, spend, tier, dan gym pass dihitung otomatis dan konsisten.
- Owner punya visibilitas penuh: omzet, member, log aktivitas kasir.

**Non-Goals (v1)**
- Manajemen gym (personal trainer, jadwal, membership gym bulanan).
- Paket/bundle dengan harga sendiri.
- Payment gateway (pembayaran hanya dicatat).
- Multi-outlet.
- QR/check-in gym.
- Pengurangan stok bahan dari menu (resep).

## 3. Pengguna dan Hak Akses

| Fitur | Owner | Kasir |
|---|---|---|
| Login / logout | ✅ | ✅ |
| POS (buat transaksi, cetak struk) | ✅ | ✅ |
| Transaksi selesai (lihat, filter, cetak ulang) | ✅ | ✅ (read-only) |
| Void transaksi | ✅ | ❌ |
| Dashboard omzet | ✅ | ❌ |
| Produk, menu, stok | ✅ | ❌ |
| Daftar member, detail, CRUD, input member lama | ✅ | ❌ |
| Tambah customer cepat di POS (nama + HP, KTP opsional) | ✅ | ✅ |
| Lihat foto KTP | ✅ | ❌ |
| Pengaturan (tier, gym, struk) | ✅ | ❌ |
| Laporan dan export CSV | ✅ | ❌ |
| Log aktivitas dan login | ✅ | ❌ |
| CRUD akun kasir | ✅ | ❌ |

Catatan: kasir mengecek pass gym lewat kolom/filter **"Pass gym aktif hari ini"** di halaman Transaksi Selesai, tanpa halaman tambahan.

## 4. Aturan Bisnis

### Bonus gym
- **BR-01** Pass gym terbit bila **subtotal sebelum diskon** satu transaksi ≥ `gym_bonus_min_total` (default Rp65.000). Karena subtotal ≥ total setelah diskon, ini sekaligus memenuhi "sebelum atau sesudah diskon tetap dapat bonus".
- **BR-02** Syarat harus dipenuhi dalam **satu transaksi** (tidak diakumulasi antar transaksi).
- **BR-03** Pass berlaku **hanya pada tanggal transaksi**, sampai `gym_close_time` (zona waktu Asia/Makassar, WITA).
- **BR-04** Satu transaksi menghasilkan maksimal satu pass. Pass tidak bisa diperpanjang atau dipindahkan.
- **BR-05** Void transaksi membatalkan pass-nya.
- **BR-06** Pass boleh terbit untuk customer non-member maupun transaksi tanpa customer (diidentifikasi via nomor invoice/nama di struk).
- **BR-07** Jika `gym_bonus_requires_product` aktif, transaksi hanya-menu tidak dapat pass. Default **nonaktif** (menu saja pun dapat pass, sesuai brief awal).

### Membership dan spend
- **BR-10** Tier didefinisikan di tabel `member_tiers`: urutan (`level`), `min_spend`, `discount_percent`. Jumlah tier fleksibel (seed awal 5, dummy).
- **BR-11** **Spend transaksi** = total **setelah diskon** dari item Produk. Menu ikut dihitung hanya bila `spend_includes_menu` aktif (default **nonaktif**).
- **BR-12** **Akumulasi seumur hidup** = `opening_spend` + jumlah `spend_amount` semua transaksi selesai customer. Tidak ada reset periode.
- **BR-13** Customer non-member otomatis menjadi **member** ketika akumulasi ≥ `min_spend` tier terendah. Jika sekaligus melewati beberapa threshold, langsung masuk tier tertinggi yang terpenuhi.
- **BR-14** Member **naik tier otomatis** ke tier tertinggi dengan `min_spend` ≤ akumulasi. Tier **tidak pernah turun otomatis**.
- **BR-15** Tier yang baru dicapai **berlaku mulai transaksi berikutnya**. Transaksi pemicu memakai tier sebelum transaksi itu.
- **BR-16** Member lama (sebelum sistem ada) diinput owner satu per satu: nama, HP, KTP, tier, dan `opening_spend`.
- **BR-17** Perubahan angka tier **tidak mengubah transaksi lama** (snapshot tersimpan di transaksi) dan **tidak otomatis memindahkan member**. Tersedia aksi owner "Evaluasi ulang tier" yang hanya menaikkan.
- **BR-18** Tier tidak boleh dihapus bila masih ada member di dalamnya. Validasi: `min_spend` harus naik seiring `level`.

### Diskon
- **BR-20** Diskon member berlaku untuk item **Produk** dan **Menu**. Pembeli non-member tidak mendapat diskon. Untuk produk, harga setelah diskon memakai harga manual per aturan diskon di tabel `product_tier_prices` (diisi dari Daftar Harga, bukan hitungan persen otomatis); menu memakai persentase diskon.
- **BR-21** Persen diskon = `discount_percent` tier member **saat transaksi dibuat**. Non-member/umum = 0%.
- **BR-22** Diskon dihitung per baris item produk, dibulatkan ke rupiah terdekat (half-up). Seluruh uang disimpan sebagai integer rupiah.

### Menu
- **BR-30** Menu punya **varian** (pilih satu, mis. "Paket Shake + Teh", "Shake saja", "Teh saja") dan **add-on** (opsional, boleh banyak), masing-masing dengan harga sendiri.
- **BR-31** Varian dan add-on dibuat saat create menu dan bisa diubah di manajemen menu. Harga disalin (snapshot) ke transaksi.

### Stok
- **BR-40** Stok hanya untuk Produk. Stok berkurang saat transaksi selesai. Penjualan ditolak bila stok kurang (kecuali `allow_negative_stock` aktif).
- **BR-41** Setiap perubahan stok tercatat di `stock_movements` (masuk, terjual, penyesuaian, retur void).

### Transaksi
- **BR-50** Transaksi selesai **tidak bisa diedit**. Koreksi hanya lewat **void** oleh owner dengan alasan wajib.
- **BR-51** Void mengembalikan stok, menghitung ulang spend, membatalkan pass, dan menambah log. Tier **tidak turun** akibat void (owner bisa koreksi manual, tercatat di log).
- **BR-52** Transaksi tanpa customer = "Umum": tidak mengakumulasi spend dan tidak bisa menjadikan siapa pun member. POS menampilkan pengingat agar kasir menautkan customer.
- **BR-53** Pembayaran: tunai, QRIS, atau transfer. Hanya dicatat. Tunai menghitung kembalian.
- **BR-54** Nomor invoice unik per hari: `INV-YYYYMMDD-NNNN`.

### Customer
- **BR-60** Nomor HP **unik** (dinormalisasi ke format 62xxxxxxxxxx). Nama tidak unik.
- **BR-61** Foto KTP opsional saat quick-create di POS; owner bisa menambahkan kemudian. `ktp_required` (default nonaktif) bisa diaktifkan untuk mewajibkannya saat customer menjadi member.
- **BR-62** Tombol WhatsApp membuka `https://wa.me/<nomor>` langsung ke nomor member.

## 5. Alur Utama

**Transaksi di POS**
1. Kasir (opsional) mencari customer by nama/HP, atau tambah cepat.
2. Kasir memilih produk dan/atau menu (varian + add-on).
3. Sistem menampilkan subtotal, diskon tier, total, dan info "Dapat bonus gym" bila memenuhi.
4. Kasir memilih metode bayar, memasukkan nominal tunai bila perlu, lalu **Selesaikan**.
5. Server menghitung ulang semua angka, mengurangi stok, menerbitkan pass, memperbarui spend/tier, dan menulis log.
6. Muncul modal **preview struk** → klik **Cetak** → dikirim ke printer via RawBT.

**Customer baru jadi member**
Customer baru (belum member) belanja besar → transaksi tanpa diskon → spend ≥ threshold tier 1 → otomatis member tier 1 → transaksi berikutnya mendapat diskon tier 1.

## 6. Kebutuhan Fungsional per Modul

**Auth dan akun**
- FR-01 Login username/email + password, logout, rate limit.
- FR-02 Owner CRUD akun kasir (aktif/nonaktif, reset password).

**Katalog**
- FR-10 CRUD produk (nama, SKU opsional, harga, stok, stok minimum, aktif).
- FR-11 CRUD menu beserta varian dan add-on (harga masing-masing).
- FR-12 Penyesuaian stok manual (masuk/koreksi) dengan catatan; riwayat pergerakan stok.
- FR-13 Peringatan stok menipis di dashboard.

**Customer dan member**
- FR-20 CRUD customer/member (nama, HP, foto KTP, catatan).
- FR-21 Input member lama: tier + opening_spend.
- FR-22 Halaman **Daftar Member** dengan tab per tier, pencarian, jumlah spend, tombol WhatsApp.
- FR-23 Detail member: identitas, KTP (owner), spend, riwayat tier, riwayat transaksi.
- FR-24 Pengaturan tier: tambah/ubah/nonaktifkan tier (nama, min_spend, persen).

**POS**
- FR-30 Pencarian customer + quick-create.
- FR-31 Keranjang produk dan menu (varian, add-on, qty).
- FR-32 Kalkulasi live di klien (hanya tampilan) dan kalkulasi final di server.
- FR-33 Pembayaran dan kembalian.
- FR-34 Preview dan cetak struk via RawBT; cetak ulang dari Transaksi Selesai.

**Transaksi selesai**
- FR-40 Daftar semua transaksi (member dan non-member).
- FR-41 Filter rentang tanggal, shortcut **Hari ini / Minggu ini / Bulan ini**, pencarian invoice/nama/HP, filter metode bayar, status, jenis (member/umum), pass gym aktif hari ini, dan kasir (owner).
- FR-42 Detail transaksi dan cetak ulang struk.
- FR-43 Void (owner).

**Dashboard dan laporan (owner)**
- FR-50 Dashboard: omzet, jumlah transaksi, rata-rata nilai transaksi, pass gym terbit, member baru, grafik per hari, produk terlaris, stok menipis. Filter: hari ini, minggu ini, bulan ini, rentang kustom.
- FR-51 Laporan: penjualan harian, transaksi selesai, daftar member, produk terlaris.
- FR-52 **Export CSV** untuk transaksi selesai, daftar member, penjualan harian, produk terlaris, log aktivitas, pergerakan stok.

**Log (owner)**
- FR-60 Log aktivitas: login/logout/login gagal, transaksi, void, perubahan tier/setting/stok/member, export. Tidak bisa diedit/dihapus dari UI.

**Pengaturan (owner)**
- FR-70 Aturan gym: `gym_bonus_min_total`, `gym_close_time`, `gym_bonus_requires_product`.
- FR-71 Aturan spend: `spend_includes_menu`.
- FR-72 Stok: `allow_negative_stock`. Member: `ktp_required`.
- FR-73 Struk: nama usaha, alamat, telepon, footer, lebar kertas (58mm/80mm).

## 7. Non-Functional

- **Performa**: halaman utama < 2 detik pada hosting shared; semua daftar memakai pagination server-side.
- **Perangkat**: responsif (POS dipakai di HP/tablet Android; RawBT berjalan di Android).
- **Integritas data**: semua langkah checkout dalam satu DB transaction dengan row locking; idempotency token untuk mencegah dobel submit.
- **Waktu**: `APP_TIMEZONE=Asia/Makassar`. Minggu dimulai Senin.
- **Uang**: integer rupiah (BIGINT), tanpa float.
- **Backup**: backup harian database dan folder penyimpanan KTP (lihat security.md).
- **Privasi**: foto KTP adalah data pribadi sensitif; ditangani sesuai security.md.
- **Tanpa library berat**: Blade + Tailwind + Alpine.js, CSV native; hindari paket tambahan yang butuh worker/Redis.

## 8. Teknologi dan Deploy

- **Laravel**: Laravel 13 butuh PHP ≥ 8.3; Laravel 12 mendukung PHP 8.2–8.5 dengan security fix sampai 24 Feb 2027. **Pilih berdasarkan PHP yang tersedia di cPanel** (menu *MultiPHP Manager* / *Select PHP Version*). Jika ≥ 8.3 → Laravel 13; jika hanya 8.2 → Laravel 12.
- **Database**: MySQL (bukan SQLite).
- **Front-end**: Blade + Tailwind + Alpine.js; build di lokal (`npm run build`), upload hasil `public/build`.
- **Queue**: `sync` (tanpa worker). **Cache/session**: `file` atau `database`.
- **Struktur cPanel**: kode Laravel di luar `public_html`; isi folder `public/` ditaruh di `public_html` (atau document root subdomain) dengan penyesuaian path di `index.php`. Detail di task.md fase 9.
- **Cetak**: RawBT di Android; struk dibuat server-side sebagai teks monospaced (lebar 32/48 karakter) + fallback `window.print()`.
- **Cron (opsional)**: `php artisan schedule:run` tiap menit untuk backup/pembersihan.

## 9. Asumsi dan Hal yang Perlu Dikonfirmasi

Asumsi berikut diambil karena belum dijawab eksplisit. Semuanya bisa diubah lewat Pengaturan tanpa ubah kode.

| # | Asumsi | Setting | Default |
|---|---|---|---|
| A1 | Spend untuk tier hanya dari item **produk** (menu tidak dihitung) | `spend_includes_menu` | nonaktif |
| A2 | Transaksi hanya-menu ≥ Rp65.000 **tetap** dapat pass gym | `gym_bonus_requires_product` | nonaktif |
| A3 | Jam tutup gym | `gym_close_time` | 21:00 (dummy, ganti sesuai kenyataan) |
| A4 | Void hanya owner | — | tetap |
| A5 | Export CSV hanya owner | — | tetap |
| A6 | KTP opsional saat quick-create, bisa dilengkapi owner | `ktp_required` | nonaktif |
| A7 | Transaksi tanpa customer tidak mengakumulasi spend | — | tetap |
| A8 | Menu tidak mengurangi stok produk | — | tetap (roadmap) |

## 10. Contoh Perhitungan (untuk test)

Tier dummy: T1 min Rp600.000 → 22%.

| Kasus | Hasil |
|---|---|
| Member T1 beli produk Rp300.000 + menu Rp40.000 | Subtotal 340.000; diskon 22% × 300.000 = 66.000; total **274.000**; pass gym ✅; spend (A1) = 234.000 |
| Customer baru, belanja produk Rp650.000 | Total 650.000 (belum member, tanpa diskon); spend 650.000 ≥ 600.000 → **jadi member T1**; pass gym ✅ |
| Customer yang sama transaksi berikutnya: produk Rp100.000 | Diskon 22% = 22.000; total 78.000 |
| Menu saja Rp70.000 (non-member) | Tanpa diskon; pass gym ✅ (A2); spend 0 (A1) |
| Produk Rp60.000 | Subtotal < 65.000 → **tidak dapat pass** |
| Void transaksi pemicu member | Spend dihitung ulang, pass batal, stok kembali, tier tetap, tercatat di log |

## 11. Kriteria Penerimaan (ringkas)

1. Semua contoh di bagian 10 lulus sebagai automated test.
2. Tidak ada angka uang yang diterima dari klien sebagai kebenaran; semuanya dihitung ulang server.
3. Kasir tidak bisa membuka URL owner (diuji dengan test otorisasi).
4. Foto KTP tidak bisa diakses tanpa login owner, termasuk lewat URL langsung.
5. Dua kasir membuat transaksi bersamaan untuk customer yang sama → spend dan tier konsisten.
6. Struk dapat dicetak dari Android + RawBT dengan preview modal.
7. Export CSV terbuka benar di Excel (UTF-8 dengan BOM) dan aman dari formula injection.
8. Deploy berjalan di cPanel dengan `APP_DEBUG=false` dan `.env` di luar document root.

## 12. Roadmap Setelah v1

Tautkan transaksi lama ke customer, paket/bundle, stok bahan untuk menu, check-in gym, laporan laba (HPP), notifikasi WhatsApp otomatis, multi-outlet, manajemen gym penuh.
