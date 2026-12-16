# Skenario Presentasi Client — Gym Herbalife POS

Durasi: 60–75 menit. Format: demo langsung + narasi manfaat, bukan tur kode.

## 1. Persiapan (H-1)

**Data demo** (hanya staging/lokal, **jangan** `migrate:fresh` di database produksi — perintah ini menghapus semua data):

```bash
php artisan migrate:fresh --seed
```

Pastikan `.env` sudah dikonfigurasi (database). Kredensial sudah tertulis langsung di seeder.

**Akun demo:**

| Peran | Username | Password |
|---|---|---|
| Owner | `owner` | `owner123` |
| Kasir | `kasir` | `kasir123` |

**Data yang sudah ada setelah seed:**

- 5 tier dummy: T1 ≥600rb diskon 22%, T2 ≥3jt 28%, T3 ≥9jt 35%, T4 ≥20jt 42%, T5 ≥40jt 50%.
- 6 produk + 2 menu dengan varian/add-on.
- Member demo: Dewi Lestari (T1), Andi Pratama (T3).
- Non-member: Rina Wijaya, Sari Anggraini.
- 40 transaksi demo 30 hari terakhir (sebagian belum lunas, 2 void).
- Stok menipis: Herbalife Fiber & Herb (sisa 4).

**Checklist teknis:**

- Buka di HP/tablet Android untuk demo POS (responsif + RawBT).
- Tes printer thermal RawBT sebelum acara.
- Login owner sekali untuk ganti password paksa, lalu logout.
- Pastikan shift **belum** dibuka, supaya bisa didemokan.

## 2. Susunan Demo

| Waktu | Segmen | Pesan utama |
|---|---|---|
| 0–5 | Pembuka | Masalah usaha: catatan manual, member lupa tier, bonus gym sulit dicek |
| 5–10 | Login + shift | Sistem tahu siapa kasir dan uang kas awal |
| 10–25 | POS 4 skenario | Transaksi cepat, diskon otomatis, bonus gym otomatis, struk |
| 25–35 | Member | Sistem ingat customer, tier naik sendiri |
| 35–45 | Transaksi selesai | Cek pass gym hari ini, detail, pelunasan, void |
| 45–60 | Owner | Dashboard, laporan, keuangan/HPP, CSV, master data, log |
| 60–70 | Penutup + Q&A | Batasan v1, langkah UAT |

## 3. Detail Skenario

### Segmen 1 — Pembuka (5 menit)

Narasi:

> "Sistem ini bukan aplikasi gym. Ini kasir Herbalife. Gym jadi bonus otomatis: belanja cukup, langsung dapat akses gym hari itu. Sistem juga mengingat member dan diskonnya."

Sebut 3 nilai: transaksi cepat, diskon/tier otomatis, owner punya angka dan audit.

### Segmen 2 — Login dan shift (5 menit)

1. Buka `/login`, login `kasir`.
2. Tunjukkan menu kasir: Shift, POS, Transaksi. Menu owner tidak muncul.
3. Buka `/shift`, isi kas awal `200000`, klik **Buka shift**.
4. Narasi:

> "Kasir wajib buka shift. Kas awal tercatat. Nanti saat tutup shift, sistem hitung kas seharusnya dan selisihnya."

Catatan: POS terkunci bila shift belum dibuka.

### Segmen 3 — POS (15 menit)

**Skenario A — non-member, produk + menu, dapat bonus gym**

1. `/pos`, cari customer `Rina Wijaya` (HP `081356712201`).
2. Tambah: **Herbalife Fiber & Herb** Rp145.000 + menu **Shake Vanila** varian **Regular** Rp28.000.
3. Tunjukkan: subtotal Rp173.000, diskon Rp0, total Rp173.000, info **Dapat bonus gym**.
4. Pilih **Tunai**, nominal Rp200.000, tunjukkan kembalian Rp27.000.
5. Klik **Selesaikan transaksi** → modal struk → **Cetak**.
6. Narasi:

> "Bonus gym dihitung dari subtotal sebelum diskon, minimal Rp65.000, dan hanya berlaku hari ini sampai jam tutup gym."

**Skenario B — member T1, diskon otomatis**

1. Cari `Dewi Lestari` (`081356712202`). Tunjukkan badge Tier 1 dan diskon 22%.
2. Tambah produk **Formula 1 Vanila** Rp395.000 + menu **Teh Herbal Lemon** varian **Dingin** Rp18.000 + add-on **Tambah Madu** Rp3.000.
3. Tunjukkan: subtotal Rp416.000; diskon hanya produk = 22% × 395.000 = **Rp86.900**; total **Rp329.100**; menu tidak didiskon.
4. Selesaikan **QRIS**, tunjukkan struk.
5. Narasi:

> "Diskon hanya untuk produk. Menu tidak pernah didiskon. Angka final selalu dihitung ulang server."

**Skenario C — customer baru jadi member**

1. Cari `Sari Anggraini` (`081356712204`), status non-member.
2. Tambah **Formula 1 Vanila qty 2** = Rp790.000, tanpa diskon.
3. Selesaikan (Tunai/QRIS).
4. Buka `/admin/members`, cari Sari → tunjukkan sudah jadi **Tier 1**, lifetime spend Rp790.000.
5. Narasi:

> "Tier baru berlaku transaksi berikutnya. Ini mencegah diskon mundur."

**Skenario D — menu saja / di bawah threshold**

1. Transaksi baru tanpa customer, menu **Shake Vanila Large** qty 2 = Rp70.000 → **dapat bonus gym**, spend tidak dihitung.
2. Transaksi lain menu **Teh Herbal Lemon Dingin** + madu = Rp21.000 → **tidak dapat pass**.
3. Narasi:

> "Menu boleh dapat bonus gym, tapi tidak menaikkan tier. Aturan ini bisa diubah di Pengaturan."

**Skenario E — belum lunas**

1. Buat satu transaksi harga besar, pilih status **Belum lunas**.
2. Selesaikan. Tunjukkan struk berstatus belum lunas.

### Segmen 4 — Member (10 menit)

1. `/admin/members`: tunjukkan tab per tier, pencarian, spend, tombol WhatsApp.
2. Buka detail Dewi: identitas, tier, spend, riwayat tier, riwayat transaksi, KTP (owner).
3. `/admin/tiers`: tunjukkan tier bisa diubah owner. Jelaskan:
   - angka masih **dummy**, ganti sebelum go-live;
   - perubahan tier tidak mengubah transaksi lama;
   - ada aksi **Evaluasi ulang tier** (hanya menaikkan).
4. `/admin/members/create`: tunjukkan form input **member lama** (tier + opening spend), untuk migrasi pelanggan lama.

### Segmen 5 — Transaksi selesai (10 menit)

1. `/transactions`: filter preset **Hari ini**.
2. Centang **Pass gym aktif hari ini** → tunjukkan daftar orang yang boleh masuk gym. Narasi:

> "Kasir cek pass di sini. Tidak perlu halaman gym terpisah."

3. Filter metode bayar, status bayar, jenis member, kasir.
4. Buka detail transaksi → **Cetak ulang**.
5. Lunasi transaksi **Belum lunas** dari detail (pilih metode, simpan).
6. Login owner, buka transaksi hari ini → **Void** dengan alasan.
7. Tunjukkan: stok kembali, pass batal, spend dihitung ulang, tier tidak turun, tercatat di log.
8. Login balik kasir, tunjukkan tombol void tidak ada.

### Segmen 6 — Owner (15 menit)

1. `/admin/dashboard`: omzet, jumlah transaksi, member baru, belum lunas, produk terlaris, stok menipis. Ganti filter Hari ini / Minggu / Bulan / kustom.
2. `/admin/reports/daily`, `/admin/reports/top-products`, `/admin/reports/members`: laporan penjualan harian, produk terlaris, daftar member per tier.
3. `/admin/finance`: omzet bersih, HPP, laba kotor, belum dibayar, kas seharusnya, tunai/QRIS/transfer, catat kas masuk/keluar.
4. Export CSV: transaksi, member, produk terlaris, stok, log, shift. Buka di Excel.
5. `/admin/products`: produk + HPP + stok + penyesuaian stok + riwayat pergerakan.
6. `/admin/menus`: menu dengan varian dan add-on, masing-masing harga.
7. `/admin/settings`: threshold bonus gym, jam tutup gym, aturan spend menu, stok negatif, KTP wajib, identitas struk, lebar kertas 58/80mm.
8. `/admin/cashiers`: tambah/nonaktifkan kasir, reset password.
9. `/admin/logs`: login, transaksi, void, perubahan setting/stok/member, export. Tidak bisa diedit.
10. Tutup shift sebagai kasir: hitung kas, tunjukkan selisih dan catatan wajib bila selisih.

### Segmen 7 — Penutup (5 menit)

Narasi:

> "Yang sudah jalan: POS, bonus gym, tier otomatis, struk, shift, pelunasan, void, dashboard, laporan, keuangan, CSV, log, pengaturan."
>
> "Yang belum ada di versi ini: check-in gym via QR, manajemen gym penuh, payment gateway, multi-outlet, potong stok bahan menu. Ini roadmap, bukan bug."

Langkah berikut:

1. Konfirmasi angka tier, jam tutup gym, data struk.
2. Input member lama + produk/menu asli.
3. UAT dengan kasir 1–2 hari.
4. Pelatihan kasir 1 halaman.
5. Go-live + pantau log dan selisih kas minggu pertama.

## 4. Jawaban untuk Pertanyaan Umum

| Pertanyaan client | Jawaban |
|---|---|
| Bisa edit transaksi salah? | Tidak. Koreksi lewat void owner dengan alasan, semua tercatat. |
| Kalau internet mati? | Aplikasi butuh koneksi ke server; pembayaran offline belum didukung. |
| Bisa diskon manual? | Tidak di v1. Diskon hanya dari tier. |
| Bisa lihat KTP? | Hanya owner, file privat, akses tercatat di log. |
| Bisa dipakai 2 kasir bersamaan? | Bisa; stok/spend dikunci di database agar konsisten. |
| Cetak pakai printer apa? | Printer thermal Android via RawBT, plus fallback print browser. |
| Data aman? | Role terpisah, password wajib ganti, log aktivitas, backup harian saat deploy. |

## 5. Yang Jangan Diklaim

- Grafik omzet harian: **belum ada** di dashboard saat ini. Jangan janjikan di demo.
- Check-in gym QR, multi-outlet, payment gateway, resep stok bahan: roadmap.
- Angka tier default adalah contoh. Tegaskan client harus mengganti.
