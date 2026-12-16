# seeder.md — Rencana Seeder

Mengacu ke PRD.md dan mvc.md. Dua jalur: **ProductionSeeder** (aman dijalankan di server) dan **DemoSeeder** (hanya lokal).

```
DatabaseSeeder
 ├─ ProductionSeeder   → SettingSeeder, MemberTierSeeder, OwnerSeeder
 └─ DemoSeeder         → hanya jika app()->environment('local')
      → DemoCashierSeeder, CatalogSeeder, DemoCustomerSeeder, DemoTransactionSeeder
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

## 2. MemberTierSeeder — 4 tier

> Semua angka di bawah **dummy**. Owner mengubahnya di **Admin → Tier Member** setelah sistem jalan.

| level | name | min_spend (Rp) | discount_percent |
|---|---|---|---|
| 1 | Tier 1 | 600.000 | 25 |
| 2 | Tier 2 | 3.000.000 | 35 |
| 3 | Tier 3 | 9.000.000 | 42 |
| 4 | Tier 4 | 20.000.000 | 50 |

Kolom `is_active = true`. Di UI Pengaturan tier tampilkan banner: "Angka awal adalah contoh, silakan sesuaikan."

```php
class MemberTierSeeder extends Seeder
{
    public function run(): void
    {
        $tiers = [
            [1, 'Tier 1',    600_000, 25],
            [2, 'Tier 2',  3_000_000, 35],
            [3, 'Tier 3',  9_000_000, 42],
            [4, 'Tier 4', 20_000_000, 50],
        ];
        foreach ($tiers as [$level, $name, $min, $pct]) {
            MemberTier::firstOrCreate(
                ['level' => $level],
                ['name' => $name, 'min_spend' => $min, 'discount_percent' => $pct, 'is_active' => true]
            );
        }
    }
}
```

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

Harga retail mengikuti daftar harga Inner Nutrition; `cost` diisi harga kolom diskon 50%.

| Nama | VP | Harga retail | Cost (50%) | Stok |
|---|---|---|---|---|
| F1 - Shake | 20,00 | 614.100 | 334.166 | 20 |
| F2 - Multivitamin | 24,70 | 657.300 | 357.920 | 15 |
| F3 - PPP | 17,95 | 576.400 | 313.853 | 12 |
| NRG Instan Tea | 14,75 | 379.300 | 206.516 | 30 |
| Herbal Concentrate HC Honey Ginger | 21,50 | 577.800 | 314.630 | 12 |
| Green Tea Pomegranate | 28,25 | 751.900 | 409.368 | 10 |
| Herbal Aloe Cont. Ori/Mango/Mandarin | 24,95 | 565.500 | 307.914 | 15 |
| Nutrition Active | 21,95 | 589.900 | 321.179 | 10 |
| Cell-U-Loss | 15,75 | 345.600 | 188.145 | 15 |
| Herbalifeline 1000 | 25,75 | 710.100 | 386.669 | 8 |
| Mixed Fiber - Apple | 22,95 | 507.500 | 276.335 | 10 |
| Niteworks | 29,90 | 907.100 | 493.950 | 8 |
| Collagen Plus Powder | 43,55 | 1.235.000 | 672.494 | 6 |
| Immunoturmeric | 22,30 | 561.100 | 316.406 | 8 |
| ImmuLift | 26,50 | 681.600 | 371.628 | 6 |
| H24 - RS Pro | 38,00 | 1.641.800 | 804.362 | 4 |

### CatalogSeeder — menu dummy

**Menu "Paket Shake + Teh (Contoh)"**
| kind | name | price |
|---|---|---|
| variant | Paket Shake + Teh | 40.000 |
| variant | Shake saja | 28.000 |
| variant | Teh saja | 15.000 |
| addon | Extra Protein | 8.000 |
| addon | Tambah Es | 2.000 |

**Menu "Teh Herbal (Contoh)"**
| kind | name | price |
|---|---|---|
| variant | Teh Regular | 15.000 |
| variant | Teh Large | 20.000 |
| addon | Tambah Madu | 3.000 |

### DemoCustomerSeeder

| Nama | HP | Kondisi |
|---|---|---|
| Budi Contoh | 6281200000001 | Non-member, spend 0 |
| Sari Contoh | 6281200000002 | Member Tier 1, opening_spend 600.000 |
| Andi Contoh | 6281200000003 | Member Tier 3, opening_spend 9.500.000 (member lama) |
| Dewi Contoh | 6281200000004 | Non-member, spend 550.000 (hampir jadi member) |

Isi `member_tier_histories` dengan reason `import` untuk member lama.

### DemoTransactionSeeder
Buat ±40 transaksi 30 hari terakhir **lewat `CheckoutService`** (bukan insert langsung) agar spend, tier, pass gym, stok, dan log ikut tervalidasi. Variasikan: member/non-member, produk/menu/campuran, tiga metode bayar, 2 transaksi di-void.

---

## 5. Perintah

```bash
# Lokal (semua)
php artisan migrate:fresh --seed

# Server produksi (hanya data dasar)
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force
# ganti password owner setelah login pertama
```

Jika hosting tidak punya SSH: jalankan seeder lewat route/command sementara yang dilindungi, atau import SQL hasil seeding lokal (tanpa data demo) via phpMyAdmin; hapus route sementara setelahnya.

## 6. Verifikasi Seeder (test)

- Seeder produksi dijalankan dua kali → tidak ada duplikat, tidak menimpa tier yang sudah diedit.
- `DemoSeeder` melempar error saat `APP_ENV=production`.
- Setelah `DemoTransactionSeeder`: `customers.lifetime_spend` = `opening_spend` + Σ `spend_amount` transaksi selesai (jalankan `spend:recalculate --dry-run` dan pastikan selisih 0).
