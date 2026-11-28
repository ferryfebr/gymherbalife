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

## 2. MemberTierSeeder — 5 tier DUMMY

> Semua angka di bawah **dummy**. Owner mengubahnya di **Admin → Tier Member** setelah sistem jalan.

| level | name | min_spend (Rp) | discount_percent |
|---|---|---|---|
| 1 | Tier 1 | 600.000 | 22 |
| 2 | Tier 2 | 3.000.000 | 28 |
| 3 | Tier 3 | 9.000.000 | 35 |
| 4 | Tier 4 | 20.000.000 | 42 |
| 5 | Tier 5 | 40.000.000 | 50 |

Kolom `is_active = true`. Di UI Pengaturan tier tampilkan banner: "Angka awal adalah contoh, silakan sesuaikan."

```php
class MemberTierSeeder extends Seeder
{
    public function run(): void
    {
        $tiers = [
            [1, 'Tier 1',    600_000, 22],
            [2, 'Tier 2',  3_000_000, 28],
            [3, 'Tier 3',  9_000_000, 35],
            [4, 'Tier 4', 20_000_000, 42],
            [5, 'Tier 5', 40_000_000, 50],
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

Password **tidak ditulis di kode**. Diambil dari `.env` saat seeding, lalu wajib diganti saat login pertama.

```env
SEED_OWNER_USERNAME=owner
SEED_OWNER_NAME="Owner"
SEED_OWNER_PASSWORD=   # isi sementara, hapus dari .env setelah seeding
```

```php
class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('SEED_OWNER_PASSWORD');
        if (!$password || strlen($password) < 12) {
            throw new RuntimeException('Set SEED_OWNER_PASSWORD (min 12 karakter) di .env sebelum seeding.');
        }
        User::firstOrCreate(
            ['username' => env('SEED_OWNER_USERNAME', 'owner')],
            ['name' => env('SEED_OWNER_NAME', 'Owner'), 'password' => Hash::make($password),
             'role' => Role::Owner, 'is_active' => true, 'must_change_password' => true]
        );
    }
}
```
Catatan: tambahkan kolom `must_change_password` (bool) di `users` dan paksa halaman ganti password saat login pertama.

---

## 4. DemoSeeder (lokal saja)

### DemoCashierSeeder
- 1 kasir: username `kasir1`, password `password-demo-123` (hanya lokal).

### CatalogSeeder — produk dummy

| SKU | Nama | Harga | Stok | Stok min |
|---|---|---|---|---|
| P-001 | Produk Contoh 1 | 350.000 | 20 | 3 |
| P-002 | Produk Contoh 2 | 280.000 | 15 | 3 |
| P-003 | Produk Contoh 3 | 120.000 | 40 | 5 |
| P-004 | Produk Contoh 4 | 95.000 | 30 | 5 |
| P-005 | Produk Contoh 5 | 60.000 | 50 | 5 |
| P-006 | Produk Contoh 6 | 45.000 | 2 | 5 | ← uji stok menipis |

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

# Server produksi (hanya data dasar, SEED_OWNER_PASSWORD terisi)
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force
# lalu hapus SEED_OWNER_PASSWORD dari .env
```

Jika hosting tidak punya SSH: jalankan seeder lewat route/command sementara yang dilindungi, atau import SQL hasil seeding lokal (tanpa data demo) via phpMyAdmin; hapus route sementara setelahnya.

## 6. Verifikasi Seeder (test)

- Seeder produksi dijalankan dua kali → tidak ada duplikat, tidak menimpa tier yang sudah diedit.
- `DemoSeeder` melempar error saat `APP_ENV=production`.
- Setelah `DemoTransactionSeeder`: `customers.lifetime_spend` = `opening_spend` + Σ `spend_amount` transaksi selesai (jalankan `spend:recalculate --dry-run` dan pastikan selisih 0).
