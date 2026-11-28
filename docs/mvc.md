# mvc.md — Arsitektur, Model Data, dan Struktur MVC

Mengacu ke PRD.md. Aturan emas: **controller tipis, logika bisnis di Service, validasi di FormRequest, otorisasi di Policy/Middleware.**

---

## 1. Enum (PHP backed enum, `app/Enums`)

| Enum | Nilai |
|---|---|
| `Role` | `owner`, `cashier` |
| `PaymentMethod` | `cash`, `qris`, `transfer` |
| `TransactionStatus` | `completed`, `void` |
| `ItemType` | `product`, `menu` |
| `MenuOptionKind` | `variant`, `addon` |
| `StockMovementType` | `in`, `sale`, `adjustment`, `void_return` |
| `GymPassStatus` | `active`, `void` |
| `TierChangeReason` | `auto_join`, `auto_upgrade`, `manual`, `import` |

## 2. Skema Database

Semua uang `BIGINT UNSIGNED` (rupiah). Persen `DECIMAL(5,2)`. Timestamp mengikuti `APP_TIMEZONE=Asia/Makassar`.

### users
`id, name, username (unique), email (nullable, unique), password, role, is_active (default true), must_change_password (default false), last_login_at, remember_token, timestamps`

### customers
`id, name, phone (unique, format 62xxxxxxxxxx), ktp_photo_path (nullable), notes (nullable), is_member (bool, default false), member_tier_id (FK nullable), opening_spend (default 0), lifetime_spend (default 0, cache), member_since (nullable date), created_by (FK users), timestamps`
Index: `phone` unique, `member_tier_id`, `is_member`, `name`.

### member_tiers
`id, name, level (unique, urut naik), min_spend, discount_percent, is_active, timestamps`
Validasi: `min_spend` harus naik seiring `level`.

### member_tier_histories
`id, customer_id, from_tier_id (nullable), to_tier_id, reason (TierChangeReason), transaction_id (nullable), changed_by (nullable), created_at`

### products
`id, sku (nullable, unique), name, price, stock (int, default 0), min_stock (int, default 0), is_active, timestamps, softDeletes`

### menus
`id, name, description (nullable), is_active, timestamps, softDeletes`

### menu_options
`id, menu_id, kind (variant|addon), name, price, is_active, sort_order, timestamps`
Aturan: menu aktif wajib punya ≥ 1 varian aktif. Add-on opsional.

### stock_movements
`id, product_id, type, qty (signed int), stock_after, reference_type (nullable), reference_id (nullable), note (nullable), user_id, created_at`
Tidak ada update/delete dari UI.

### transactions
`id, invoice_no (unique), client_token (unique, idempotency), cashier_id, customer_id (nullable), customer_label (nullable), subtotal, discount_total, grand_total, spend_amount, payment_method, amount_paid (nullable), change_amount (default 0), tier_id_applied (nullable), discount_percent_applied (default 0), gym_pass_issued (bool), status, paid_at, void_reason (nullable), voided_by (nullable), voided_at (nullable), notes (nullable), timestamps`
Index: `paid_at`, `status`, `customer_id`, `cashier_id`, `(status, paid_at)`.

### transaction_items
`id, transaction_id, item_type, product_id (nullable), menu_id (nullable), menu_option_id (nullable; varian terpilih), name_snapshot, variant_snapshot (nullable), unit_price, qty, line_subtotal, discount_percent, discount_amount, line_total, is_discountable`
`line_subtotal = (unit_price + total add-on per unit) × qty`

### transaction_item_addons
`id, transaction_item_id, menu_option_id, name_snapshot, price`

### gym_passes
`id, transaction_id (unique), customer_id (nullable), holder_label (nullable), valid_date, expires_at (datetime), status, timestamps`
Index: `(valid_date, status)`.

### settings
`key (PK string), value (text), updated_by, updated_at`
Key: `store_name, store_address, store_phone, receipt_footer, receipt_width (32|48), gym_bonus_min_total, gym_close_time, gym_bonus_requires_product, spend_includes_menu, allow_negative_stock, ktp_required`

### activity_logs
`id, user_id (nullable), action, subject_type (nullable), subject_id (nullable), description, meta (json nullable), ip_address, user_agent, created_at`
Index: `created_at`, `user_id`, `action`.

### invoice_sequences
`date (PK), last_number`

## 3. Relasi Eloquent

- `User` hasMany `Transaction` (cashier), hasMany `ActivityLog`
- `Customer` belongsTo `MemberTier`; hasMany `Transaction`, `MemberTierHistory`, `GymPass`
- `MemberTier` hasMany `Customer`
- `Product` hasMany `StockMovement`, `TransactionItem`
- `Menu` hasMany `MenuOption`
- `Transaction` belongsTo `User` (cashier), `Customer`, `MemberTier` (tier_id_applied); hasMany `TransactionItem`; hasOne `GymPass`
- `TransactionItem` belongsTo `Transaction`, `Product`, `Menu`, `MenuOption`; hasMany `TransactionItemAddon`
- `GymPass` belongsTo `Transaction`, `Customer`

Semua model: `$fillable` eksplisit (tanpa `$guarded = []`), `casts()` untuk enum/bool/date.

## 4. Services (`app/Services`)

| Service | Tanggung jawab | Method utama |
|---|---|---|
| `CheckoutService` | Orkestrasi satu transaksi dalam DB transaction | `complete(CheckoutData $data, User $cashier): Transaction` |
| `PricingService` | Hitung harga final dari item + tier (server-side) | `price(array $items, ?Customer $c): PricedCart` |
| `MembershipService` | Spend, auto-join, auto-upgrade, histori tier | `applySpend(Customer, int $amount, Transaction): void`, `recalculate(Customer): void`, `reevaluateAllTiers(): int` |
| `GymPassService` | Syarat dan penerbitan pass | `issueIfEligible(Transaction): ?GymPass`, `voidFor(Transaction)` |
| `StockService` | Kurangi/kembalikan/sesuaikan stok + movement | `deduct(array $lines)`, `restore(Transaction)`, `adjust(Product, int, string, User)` |
| `InvoiceNumberGenerator` | Nomor invoice harian dengan lock | `next(Carbon $date): string` |
| `VoidService` | Void transaksi | `void(Transaction, string $reason, User $owner)` |
| `ReceiptService` | Teks struk monospaced + URL RawBT | `render(Transaction): string`, `rawbtUrl(string): string` |
| `CsvExporter` | Stream CSV + sanitasi | `stream(string $filename, array $headers, iterable $rows)` |
| `ActivityLogger` | Tulis log | `log(string $action, ?Model $subject, string $desc, array $meta = [])` |
| `SettingService` | Baca/tulis setting dengan cache | `get(string $key, $default)`, `set(...)` |
| `PhoneNormalizer` | `0812…`/`+62…` → `62812…` | `normalize(string): string` |
| `KtpStorage` | Validasi, re-encode, simpan ke disk privat | `store(UploadedFile): string`, `delete(string)` |

### Pseudo-code `CheckoutService::complete`

```
DB::transaction(function () {
  // 0. Idempotency
  if ($existing = Transaction::where('client_token', $token)->first()) return $existing;

  // 1. Kunci customer
  $customer = $customerId ? Customer::lockForUpdate()->find($customerId) : null;

  // 2. Kunci produk (urut id agar tidak deadlock), validasi stok & aktif
  $products = Product::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();

  // 3. Hitung harga di server (abaikan harga dari klien)
  $cart = PricingService::price($items, $customer);   // tier snapshot = tier customer SEKARANG

  // 4. Validasi pembayaran (tunai: amount_paid >= grand_total)

  // 5. Simpan transaction + items + addons (invoice via InvoiceNumberGenerator)

  // 6. StockService::deduct

  // 7. GymPassService::issueIfEligible  (pakai subtotal sebelum diskon)

  // 8. MembershipService::applySpend($customer, $cart->spendAmount, $trx)
  //    → lifetime_spend += spend; auto_join / auto_upgrade + histori

  // 9. ActivityLogger::log('transaction.completed', ...)
  return $trx;
});
```

### Pseudo-code `PricingService`

```
foreach item:
  unit = produk ? product.price : (menu_option(variant).price)
  addons = sum(price addon valid milik menu yang sama)
  line_subtotal = (unit + addons) * qty
  discountable = item_type == product
  percent = discountable ? tier?.discount_percent ?? 0 : 0
  discount = round_half_up(line_subtotal * percent / 100)   // hanya produk
  line_total = line_subtotal - discount
subtotal = Σ line_subtotal ; discount_total = Σ discount ; grand_total = Σ line_total
spend_amount = Σ line_total (produk) + (setting spend_includes_menu ? Σ line_total (menu) : 0)
```

## 5. Controllers (`app/Http/Controllers`)

| Controller | Method | Role |
|---|---|---|
| `Auth\LoginController` | show, store, destroy | publik/auth |
| `DashboardController` | index | owner |
| `PosController` | index, searchCustomers, searchItems, store | owner, kasir |
| `CustomerQuickController` | store (nama, HP, KTP opsional) | owner, kasir |
| `TransactionController` | index, show, receipt (JSON/teks untuk modal), void | index/show/receipt: owner+kasir; void: owner |
| `ProductController` | resource CRUD | owner |
| `StockController` | index (riwayat), store (penyesuaian) | owner |
| `MenuController` | resource CRUD (+ varian/add-on dalam satu form) | owner |
| `MemberController` | index (tab tier), show, create, store, edit, update, destroy, reevaluate | owner |
| `MemberKtpController` | show (stream gambar privat) | owner |
| `TierController` | resource CRUD | owner |
| `SettingController` | edit, update | owner |
| `CashierController` | resource CRUD + reset password | owner |
| `ReportController` | daily, topProducts, members | owner |
| `ExportController` | transactions, members, daily, topProducts, activityLogs, stock | owner |
| `ActivityLogController` | index (filter user/aksi/tanggal) | owner |

## 6. FormRequests (`app/Http/Requests`)

`CheckoutRequest`, `QuickCustomerRequest`, `MemberRequest`, `ProductRequest`, `MenuRequest`, `StockAdjustRequest`, `TierRequest`, `SettingRequest`, `CashierRequest`, `VoidRequest`, `DateRangeRequest`.
Setiap request memakai `authorize()` + rules ketat (tipe, min/max, `exists`, `unique`, mime KTP `jpg,jpeg,png` maks 4 MB).

## 7. Middleware dan Policy

- `EnsureRole:owner` dan `EnsureRole:owner,cashier` (alias `role`).
- `EnsureActiveUser` (logout paksa bila `is_active=false`).
- `SecurityHeaders` (lihat security.md).
- Policy: `TransactionPolicy` (void), `CustomerPolicy` (viewKtp), `UserPolicy`.
- Throttle: `login` (5/menit per username+IP), `exports` (10/menit), `checkout` (30/menit per user).

## 8. Routes (`routes/web.php`)

```
GET  /login                         LoginController@show       (guest)
POST /login                         LoginController@store      (guest, throttle:login)
POST /logout                        LoginController@destroy    (auth)

# owner + kasir
GET  /pos                           PosController@index
GET  /pos/customers?q=              PosController@searchCustomers
GET  /pos/items?q=                  PosController@searchItems
POST /pos/customers                 CustomerQuickController@store
POST /pos/checkout                  PosController@store        (throttle:checkout)
GET  /transactions                  TransactionController@index
GET  /transactions/{trx}            TransactionController@show
GET  /transactions/{trx}/receipt    TransactionController@receipt

# owner saja (prefix /admin, middleware role:owner)
GET  /admin/dashboard
POST /admin/transactions/{trx}/void
resource /admin/products, /admin/menus, /admin/tiers, /admin/cashiers
GET/POST /admin/stock
resource /admin/members        + POST /admin/members/reevaluate
GET  /admin/members/{c}/ktp     MemberKtpController@show   (stream, tanpa URL publik)
GET/PUT /admin/settings
GET  /admin/reports/daily | top-products | members
GET  /admin/export/{type}       ExportController          (throttle:exports)
GET  /admin/logs
```

## 9. Views (`resources/views`)

```
layouts/app.blade.php            (nav sesuai role, flash, CSRF meta)
auth/login.blade.php
pos/index.blade.php              (grid item + keranjang + customer panel)
pos/_receipt-modal.blade.php     (preview struk + tombol Cetak)
transactions/index|show.blade.php
admin/dashboard.blade.php
admin/products|menus|tiers|cashiers|members|stock|reports|logs|settings/*
components/                      (date-range-filter, pagination, money, badge-tier, wa-button)
```
- Alpine.js untuk keranjang dan modal; tidak ada framework SPA.
- Komponen `date-range-filter` berisi shortcut **Hari ini / Minggu ini / Bulan ini** + input tanggal; dipakai di dashboard, transaksi, laporan.
- Helper `rupiah($n)` untuk format; HTML selalu lewat `{{ }}` (escaped).

## 10. Cetak Struk (RawBT)

1. Klik **Cetak Struk** → `GET /transactions/{trx}/receipt` mengembalikan teks monospaced (32/48 kolom sesuai setting) → tampil di modal preview.
2. Klik **Cetak** di modal → tombol memicu URL/intent RawBT (`rawbt:`) berisi teks base64.
3. Fallback: `window.print()` dengan CSS `@media print` lebar kertas.
4. **Spike di fase 0**: verifikasi format URL/intent RawBT terbaru di rawbt.ru dengan printer asli sebelum fase POS selesai.

## 11. Struktur Folder Tambahan

```
app/Enums/  app/Services/  app/Http/Requests/  app/Policies/
app/Console/Commands/RecalculateSpend.php     (artisan spend:recalculate)
database/seeders/                              (lihat seeder.md)
tests/Feature/  tests/Unit/
```
