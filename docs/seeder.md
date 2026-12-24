# seeder.md — Rencana Seeder

Mengacu ke PRD.md dan mvc.md. Dua jalur: **ProductionSeeder** (aman dijalankan di server) dan **DemoSeeder** (hanya lokal).

```
DatabaseSeeder
 ├─ ProductionSeeder   → SettingSeeder, MemberTierSeeder, OwnerSeeder, CatalogSeeder
 └─ DemoSeeder         → hanya jika app()->environment('local')
      → DemoCashierSeeder, DemoCustomerSeeder, DemoTransactionSeeder
```

Aturan umum:
- Semua seeder **idempoten** (`updateOrCreate` / `firstOrCreate`), aman dijalankan ulang.
- Seeder produksi **tidak boleh menimpa** nilai yang sudah diubah owner. Setting dan tier hanya dibuat bila belum ada (`firstOrCreate`).
- DemoSeeder diblokir di production: `throw` bila `app()->isProduction()`.

---

## 1. SettingSeeder

Hanya membuat key yang belum ada.

| key | value awal | Catatan |
|---|---|---|
| `store_name` | `Nama Usaha (ubah di Pengaturan)` | dummy |
| `store_address` | `` | |
| `store_phone` | `` | |
| `receipt_footer` | `Terima kasih` | |
| `receipt_width` | `32` | 32 = kertas 58mm, 48 = 80mm |
| `gym_bonus_min_total` | `65000` | dari brief |
| `gym_close_time` | `21:00` | **dummy**, ganti sesuai jam tutup gym |
| `gym_bonus_requires_product` | `0` | asumsi A2 |
| `spend_includes_menu` | `0` | asumsi A1 |
| `allow_negative_stock` | `0` | |
| `ktp_required` | `0` | |

## 2. MemberTierSeeder — 4 aturan diskon

> Nama tier sekarang langsung memakai besar diskon. Owner mengubahnya di **Admin → Pengaturan → Atur Diskon Member**.

| level | name | min_spend (Rp) | discount_percent |
|---|---|---|---|
| 1 | Diskon 25% | 600.000 | 25 |
| 2 | Diskon 35% | 3.000.000 | 35 |
| 3 | Diskon 42% | 9.000.000 | 42 |
| 4 | Diskon 50% | 20.000.000 | 50 |

Kolom `is_active = true`. Nama tier otomatis mengikuti besar diskon saat disimpan dari halaman admin.

## 3. OwnerSeeder

Password **ditulis langsung di seeder** agar mudah dipakai untuk demo/lokal. Wajib diganti saat dipakai di server.

```php
class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'owner'],
            ['name' => 'Owner', 'password' => 'owner123',
             'role' => Role::Owner, 'is_active' => true, 'must_change_password' => false]
        );
    }
}
```

---

## 4. DemoSeeder (lokal saja)

### DemoCashierSeeder
- 1 kasir: username `kasir`, password `kasir123` (hanya lokal).

### CatalogSeeder — produk

Nama produk disimpan **HURUF BESAR (CAPSLOCK)**. Harga retail mengikuti daftar harga Inner Nutrition **16 Desember 2026**. Modal (HPP) dan stok sengaja dikosongkan (0) dulu; owner mengisinya lewat halaman Produk. Harga diskon manual per produk untuk 25%, 35%, 42%, dan 50% (tabel `product_tier_prices`) diisi dari daftar harga yang sama, contoh F1 SHAKE: 485.764 / 429.786 / 390.602 / 345.821; SHARPSPEARMINT: 148.110 / 130.660 / 118.478 / 95.880. Owner dapat mengubahnya di halaman **Daftar Harga**.

| Nama | VP | Harga retail | Cost | Stok |
|---|---|---|---|---|
| F1 SHAKE | 23,95 | 625.710 | 0 | 0 |
| F2 MULTIVITAMIN | 24,70 | 669.660 | 0 | 0 |
| F3 PPP | 17,95 | 587.300 | 0 | 0 |
| NRG INSTANT TEA | 14,75 | 386.500 | 0 | 0 |
| HERBAL CONCENTRATE HC HONEY GINGER | 21,50 | 588.740 | 0 | 0 |
| GREEN TEA POMEGRANATE | 28,25 | 766.120 | 0 | 0 |
| HERBAL ALOE CONT. ORI/MANGO/MANDARIN | 24,95 | 576.200 | 0 | 0 |
| NUTRITION ACTIVE | 21,95 | 601.070 | 0 | 0 |
| CELL-U-LOSS | 15,75 | 352.090 | 0 | 0 |
| HERBALIFELINE 1000 | 25,75 | 723.610 | 0 | 0 |
| MIXED FIBER APPLE | 22,95 | 517.150 | 0 | 0 |
| NITEWORKS | 29,90 | 924.300 | 0 | 0 |
| COLLAGEN PLUS POWDER | 43,55 | 1.258.410 | 0 | 0 |
| IMMUNO TURMERIC | 22,30 | 592.070 | 0 | 0 |
| IMMU LIFT | 26,50 | 694.530 | 0 | 0 |
| SHARPSPEARMINT | 15,75 | 191.760 | 0 | 0 |
| H24 RS PRO | 39,65 | 1.370.960 | 0 | 0 |

### CatalogSeeder — menu Darling Team

Menu tidak memakai varian/add-on. Setiap menu langsung punya harga jual, HPP (modal), dan stok. Modal dan stok awal sengaja dikosongkan (0) dulu; owner mengisinya lewat halaman Menu.

| Menu | Harga Jual | Modal (HPP) | Stok awal |
|---|---|---|---|
| Paket Sarapan | 70.000 | 0 | 0 |
| Paket 10 Hari | 650.000 | 0 | 0 |
| Smoothies | 55.000 | 0 | 0 |
| Power Drink | 35.000 | 0 | 0 |
| Fat Killer / Jet Drink | 50.000 | 0 | 0 |
| Beauty Drink | 60.000 | 0 | 0 |
| Nutrisi Jantung | 65.000 | 0 | 0 |
| Protein Waffle | 63.000 | 0 | 0 |
| Paket Protein Dimsum | 65.000 | 0 | 0 |
| Dimsum | 60.000 | 0 | 0 |
| Imunitas Booster | 50.000 | 0 | 0 |
| Sport Nutrition | 70.000 | 0 | 0 |
| RS Pro 10 Hari | 700.000 | 0 | 0 |

### DemoCustomerSeeder

| Nama | HP | Kondisi |
|---|---|---|
| Budi Contoh | 6281200000001 | Non-member, spend 0 |
| Sari Contoh | 6281200000002 | Member Diskon 25%, opening_spend 600.000 |
| Andi Contoh | 6281200000003 | Member Diskon 42%, opening_spend 9.500.000 (member lama) |
| Dewi Contoh | 6281200000004 | Non-member, spend 550.000 (hampir jadi member) |

Isi `member_tier_histories` dengan reason `import` untuk member lama.

### DemoTransactionSeeder
Buat ±40 transaksi 30 hari terakhir **lewat `CheckoutService`** (bukan insert langsung) agar spend, tier, pass gym, stok, dan log ikut tervalidasi. Variasikan: member/non-member, produk/menu/campuran, tiga metode bayar, 2 transaksi di-void. Karena katalog produksi berstok 0, seeder demo lokal mengisi stok sementara lebih dulu agar transaksi demo bisa berjalan.

---

## 5. Perintah

```bash
# Lokal (semua)
php artisan migrate:fresh --seed

# Server produksi (hanya data dasar)
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force
# ProductionSeeder sekarang ikut mengisi katalog produk & menu Darling Team (idempoten, tidak menimpa data yang sudah ada)
# ganti password owner setelah login pertama
```

Jika hosting tidak punya SSH: jalankan seeder lewat route/command sementara yang dilindungi, atau import SQL hasil seeding lokal (tanpa data demo) via phpMyAdmin; hapus route sementara setelahnya.

## 6. Verifikasi Seeder (test)

- Seeder produksi dijalankan dua kali → tidak ada duplikat, tidak menimpa tier yang sudah diedit.
- `DemoSeeder` melempar error saat `APP_ENV=production`.
- Setelah `DemoTransactionSeeder`: `customers.lifetime_spend` = `opening_spend` + Σ `spend_amount` transaksi selesai (jalankan `spend:recalculate --dry-run` dan pastikan selisih 0).
