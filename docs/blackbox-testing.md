# Skenario Blackbox Testing — Uji Kelayakan Hosting & Penggunaan Client

Gunakan dokumen ini saat UAT di staging/hosting. Catat status: **PASS / FAIL / BLOCKED** beserta bukti (screenshot/log).

## 0. Persiapan Pengujian

- URL staging/hosting sudah HTTPS.
- Database production sudah dimigrasikan: `php artisan migrate --force`.
- Seeder produksi dijalankan: `php artisan db:seed --class=ProductionSeeder --force`.
- Password owner default sudah diganti.
- Cron hosting terpasang: `* * * * * /usr/local/bin/php /home/USER/app-gym/artisan schedule:run`.
- Data uji minimal: 2 akun kasir, 2 produk, 1 menu dengan 2 varian + 2 add-on, 50k/100k.
- Browser: Chrome/Edge desktop dan Chrome Android; printer thermal 80 mm + RawBT untuk uji cetak.

---

## A. Autentikasi & Hak Akses

| ID | Skenario | Langkah | Hasil yang diharapkan |
|---|---|---|---|
| A-01 | Login owner | Buka `/login`, isi username & password owner | Redirect ke `/admin/dashboard`, nama owner tampil |
| A-02 | Login kasir | Login dengan akun kasir | Redirect ke halaman Shift/POS, bukan halaman admin |
| A-03 | Password salah | Login dengan password salah | Tetap di login, pesan generik, tercatat di log `auth.login_failed` |
| A-04 | Rate limit login | Salah password 6x berturut-turut | Percobaan ke-6 mendapat 429 / diblokir sementara |
| A-05 | Akun nonaktif | Owner nonaktifkan kasir; kasir login | Login ditolak |
| A-06 | Sesi nonaktif di tengah jalan | Kasir login, owner nonaktifkan, kasir refresh | Kasir logout otomatis dan diarahkan ke login |
| A-07 | Akses URL admin oleh kasir | Kasir buka `/admin/dashboard`, `/admin/settings`, `/admin/logs` | HTTP 403 |
| A-08 | Akses tanpa login | Guest buka `/pos`, `/transactions`, `/admin/dashboard` | Redirect ke `/login` |
| A-09 | Logout | Klik keluar dan konfirmasi | Sesi berakhir, kembali ke login, log `auth.logout` tercatat |
| A-10 | Ganti password | User ganti password; coba password lemah (<10 kasir / <12 owner) | Password lemah ditolak; password valid tersimpan dan login berikutnya pakai password baru |

## B. Shift Kasir

| ID | Skenario | Langkah | Hasil yang diharapkan |
|---|---|---|---|
| B-01 | Wajib buka shift | Kasir login lalu buka POS sebelum buka shift | Diarahkan ke halaman Shift dengan pesan buka shift |
| B-02 | Buka shift | Isi kas awal 50.000 lalu simpan | Shift terbuka, POS bisa diakses |
| B-03 | Buka shift dua kali | Buka shift lagi saat masih ada shift terbuka | Ditolak dengan pesan masih ada shift terbuka |
| B-04 | Tutup shift sesuai | Tutup shift dengan kas akhir = kas seharusnya | Shift tertutup, selisih 0 |
| B-05 | Tutup shift selisih | Tutup dengan kas akhir berbeda tanpa catatan | Ditolak, catatan wajib diisi |
| B-06 | Tutup shift selisih + catatan | Ulangi dengan catatan | Berhasil, selisih tersimpan |
| B-07 | Kas negatif | Isi kas awal/akhir negatif | Validasi menolak |
| B-08 | Shift kemarin | Buat shift terbuka bertanggal kemarin | POS diblokir sampai shift kemarin ditutup |
| B-09 | Riwayat shift | Kasir lihat riwayat shift; owner lihat semua | Kasir hanya melihat shift sendiri; owner melihat semua |

## C. POS & Transaksi

| ID | Skenario | Langkah | Hasil yang diharapkan |
|---|---|---|---|
| C-01 | Cari customer | Cari nama atau nomor HP (0812... / 62812...) | Customer ditemukan, tidak ada data path KTP di respons |
| C-02 | Tambah customer cepat | Tambah nama + HP baru dari POS | Customer tersimpan, nomor dinormalisasi ke 62... |
| C-03 | HP duplikat | Tambah customer dengan HP yang sudah ada | Ditolak validasi |
| C-04 | Produk + menu | Masukkan 1 produk member diskon + menu varian + add-on | Subtotal, diskon produk saja, total, dan info gym sesuai |
| C-05 | Non-member | Transaksi tanpa customer | Tidak ada diskon, spend tidak tercatat |
| C-06 | Menu saja | Transaksi menu saja ≥ Rp65.000 | Tidak ada diskon; pass gym terbit (kecuali setting wajib produk aktif) |
| C-07 | Produk di bawah threshold | Produk Rp60.000 | Tidak dapat pass gym |
| C-08 | Member threshold | Customer baru belanja ≥ threshold tier 1 | Otomatis jadi member tier 1; transaksi berikutnya dapat diskon |
| C-09 | Stok kurang | Tambah qty melebihi stok lalu checkout | Ditolak, tidak ada transaksi/stok/spend yang berubah |
| C-10 | Manipulasi harga | Kirim request checkout dengan `price`/`line_total` palsu | Server mengabaikan; total sesuai harga katalog |
| C-11 | Double submit | Klik selesaikan dua kali cepat / refresh | Hanya 1 transaksi (idempotent client token) |
| C-12 | Tunai | Bayar tunai dengan nominal > total | Kembalian dihitung benar |
| C-13 | Tunai kurang | Bayar tunai < total | Ditolak |
| C-14 | QRIS/Transfer | Checkout paid via QRIS dan transfer | Tersimpan sebagai lunas, tanpa kembalian |
| C-15 | Bayar nanti | Checkout status belum lunas | Transaksi tersimpan, stok berkurang, muncul outstanding |
| C-16 | Pelunasan | Buka detail transaksi belum lunas, lunasi via tunai/QRIS | Status jadi lunas, metode tercatat, tidak bisa dilunasi dua kali |
| C-17 | Stok berkurang | Cek stok produk setelah checkout | Stok berkurang sesuai qty dan ada pergerakan stok |
| C-18 | Mobile POS | Buka POS di layar 360px | Tab Item/Keranjang berfungsi, tombol bayar terlihat |
| C-19 | Preview struk | Setelah checkout / detail transaksi klik Lihat Struk | Modal preview tampil rapi sebagai kertas termal |
| C-20 | Cetak RawBT 80 mm | Klik Cetak Struk di Android dengan printer 80 mm | Struk memakai lebar penuh 80 mm, teks tidak terpotong, auto-cut memotong setelah struk selesai |
| C-21 | Cetak ulang | Buka detail transaksi lama lalu cetak ulang | Struk sama dengan transaksi awal |
| C-22 | Struk batal | Void transaksi lalu preview/cetak | Ada penanda transaksi batal |

## D. Member, Tier, Poin, KTP

| ID | Skenario | Langkah | Hasil yang diharapkan |
|---|---|---|---|
| D-01 | Tambah member lama | Owner buat customer + tier + opening spend | Member tersimpan, lifetime spend = opening spend, riwayat import tercatat |
| D-02 | Opening spend tanpa tier | Isi opening spend tanpa tier | Ditolak validasi |
| D-03 | Naik tier otomatis | Transaksi membuat spend melewati tier berikutnya | Tier langsung naik ke tier tertinggi yang terpenuhi |
| D-04 | Tier tidak turun | Void transaksi pemicu | Spend dihitung ulang, tier tetap |
| D-05 | Validasi tier | Buat tier dengan min spend tidak naik seiring level | Ditolak validasi |
| D-06 | Hapus tier | Hapus tier yang masih punya member | Ditolak, sarankan pindahkan member/nonaktifkan |
| D-07 | Poin produk | Checkout produk berpoin | Poin bertambah sesuai qty; void mengurangi poin |
| D-08 | Reset poin tahunan | Jalankan `php artisan points:reset --dry-run` lalu tanpa dry-run | Poin tahun lama direset, tier tidak berubah |
| D-09 | KTP opsional/privasi | Upload KTP member, buka URL KTP sebagai owner dan kasir | Owner bisa melihat (no-store), kasir 403, file tidak bisa diakses langsung dari public |
| D-10 | KTP wajib | Aktifkan setting KTP wajib, buat member tanpa KTP | Ditolak validasi |
| D-11 | Ganti foto KTP | Ganti foto lama dengan foto baru | Foto lama terhapus, foto baru tampil |
| D-12 | Hapus customer tanpa transaksi | Hapus customer yang belum punya transaksi | Berhasil, KTP terhapus |
| D-13 | Hapus customer bertransaksi | Coba hapus customer yang punya transaksi | Ditolak dengan pesan memiliki transaksi |

## E. Produk, Menu, Stok

| ID | Skenario | Langkah | Hasil yang diharapkan |
|---|---|---|---|
| E-01 | Buat produk | Isi nama, harga, cost, points, stok awal | Produk tersimpan, stok awal tercatat di pergerakan stok |
| E-02 | Edit produk | Ubah harga/nama tanpa mengubah stok | Stok tidak berubah |
| E-03 | Hapus produk | Hapus produk yang belum/tidak dipakai | Produk hilang dari daftar/POS (soft delete) |
| E-04 | Penyesuaian stok | Stok masuk +10 dan stok keluar -3 dengan catatan | Stok berubah, riwayat tercatat, catatan wajib |
| E-05 | Stok keluar berlebih | Keluar sampai stok negatif | Ditolak |
| E-06 | Buat menu | Buat menu dengan 2 varian + 1 add-on | Menu tampil di POS dengan varian/add-on |
| E-07 | Menu aktif tanpa varian aktif | Nonaktifkan semua varian pada menu aktif | Ditolak validasi |
| E-08 | Edit menu | Ubah harga varian/add-on | Perubahan tampil di POS; transaksi lama tetap memakai snapshot harga lama |

## F. Transaksi, Void, Pass Gym

| ID | Skenario | Langkah | Hasil yang diharapkan |
|---|---|---|---|
| F-01 | Daftar transaksi | Buka menu Transaksi | Semua transaksi tampil, total & belum lunas sesuai |
| F-02 | Filter transaksi | Coba filter hari ini/minggu/bulan, tanggal kustom, metode, status bayar, status transaksi, jenis customer, kasir (owner), pass gym hari ini | Hasil filter sesuai |
| F-03 | Pencarian transaksi | Cari invoice, nama customer, atau HP | Hasil sesuai, wildcard tidak error |
| F-04 | Detail transaksi | Buka detail transaksi | Item, diskon, total, pembayaran, pass gym tampil benar |
| F-05 | Void oleh kasir | Kasir coba akses/void transaksi | 403 / tombol tidak tersedia |
| F-06 | Void oleh owner | Owner void transaksi dengan alasan | Transaksi berstatus Batal, stok kembali, pass batal, spend dihitung ulang, tier tetap, tercatat di log |
| F-07 | Void tanpa alasan | Owner submit void kosong | Ditolak validasi |
| F-08 | Void dua kali | Void transaksi yang sudah batal | Ditolak |
| F-09 | Void produk terhapus | Soft-delete produk yang sudah terjual lalu void transaksinya | Void tetap berhasil dan stok kembali |
| F-10 | Pass gym aktif | Cek filter "pass gym aktif hari ini" sebelum/sesudah jam tutup | Hanya pass aktif hari ini yang tampil; lewat jam tutup tidak aktif |

## G. Dashboard, Laporan, Keuangan, Export CSV

| ID | Skenario | Langkah | Hasil yang diharapkan |
|---|---|---|---|
| G-01 | Dashboard | Buka dashboard dengan filter hari ini/minggu/bulan/kustom | Omset, jumlah transaksi, member baru, belum lunas, produk terlaris, stok menipis sesuai data |
| G-02 | Laporan harian | Buka laporan penjualan harian | Rekap per hari sesuai transaksi selesai |
| G-03 | Produk terlaris | Buka laporan produk terlaris | Qty dan nilai sesuai transaksi selesai |
| G-04 | Laporan member | Buka laporan member, filter tier/cari | Data customer/member sesuai |
| G-05 | Keuangan | Buka laporan keuangan | Omset, HPP, laba kotor, tunai/QRIS/transfer diterima, kas seharusnya sesuai |
| G-06 | Kas masuk/keluar | Catat kas masuk dan kas keluar ≤ saldo | Berhasil; kas keluar melebihi saldo ditolak |
| G-07 | Kas terhubung shift | Catat kas keluar saat ada shift aktif lalu cek shift | Kas seharusnya shift berkurang sesuai nominal |
| G-08 | Export transaksi | Export CSV transaksi, buka di Excel | UTF-8 terbaca benar, kolom header sinkron (termasuk Status bayar), baris lengkap |
| G-09 | Export mengikuti filter | Export transaksi dengan filter status bayar/metode/tanggal | Isi CSV hanya data yang sesuai filter |
| G-10 | Export member/harian/produk/log/stok | Unduh semua jenis export | Semua file terunduh, data sesuai, tercatat di log |
| G-11 | Formula injection | Buat customer bernama `=cmd|calc`, export member/transaksi | Sel diawali `'`, bukan formula aktif di Excel |
| G-12 | Export >500 baris | Export transaksi >500 row (bila tersedia data/seed) | Semua baris ikut terunduh, tidak ada yang terlewat |

## H. Log Aktivitas & Auto-clean

| ID | Skenario | Langkah | Hasil yang diharapkan |
|---|---|---|---|
| H-01 | Log aktivitas | Owner buka menu Log, filter tanggal/user/aksi | Log tampil sesuai filter |
| H-02 | Log tidak bisa diubah | Coba akses PUT/DELETE `/admin/logs/{id}` | 404, tidak ada aksi edit/hapus di UI |
| H-03 | Auto-clean dry-run | Jalankan `php artisan system:prune --dry-run` | Menampilkan jumlah cache/session/log/jobs/log file tanpa menghapus data |
| H-04 | Auto-clean nyata | Jalankan `php artisan system:prune` | Data teknis kedaluwarsa terhapus; transaksi, member, stok, shift tetap utuh |
| H-05 | Scheduler | Jalankan `php artisan schedule:list` | `system:prune` terjadwal tiap jam; `points:reset` tahunan |
| H-06 | Fallback tanpa cron | Hapus `storage/framework/system-prune.at`, akses aplikasi | File marker muncul dan pembersihan berjalan di latar belakang |
| H-07 | Log penting aman | Buat activity log bertanggal lama (uji staging) lalu jalankan prune dengan setting default | Activity log penting tetap ada (tidak terhapus otomatis karena default retensi 0/permanen) |
| H-08 | Data bisnis aman | Setelah prune, cek transaksi/member/stok/laporan | Semua data bisnis utuh dan laporan tetap benar |

## I. Keamanan & Kesiapan Hosting

| ID | Skenario | Langkah | Hasil yang diharapkan |
|---|---|---|---|
| I-01 | Proteksi `.env` | Akses `https://domain/.env` | 403/404, bukan isi file |
| I-02 | Debug off | Akses halaman error/URL tidak valid | Tidak ada stack trace / detail server |
| I-03 | HTTPS & cookie | Akses via HTTPS, cek cookie session | Redirect HTTPS, cookie `Secure`, `HttpOnly`, `SameSite=Lax` |
| I-04 | Header keamanan | Cek response header | Ada `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy` |
| I-05 | CSRF | Submit form tanpa token CSRF | Ditolak 419 |
| I-06 | XSS | Simpan nama customer `<script>alert(1)</script>` lalu lihat daftar/detail/struk | Teks ditampilkan escaped, tidak ada alert |
| I-07 | SQL injection | Cari `' OR 1=1 --` di customer/produk/transaksi | Tidak error, tidak membocorkan data |
| I-08 | Foto KTP privat | Cari path file di public/storage | Tidak bisa diakses langsung |
| I-09 | Asset production | Cek halaman tanpa Vite dev server | CSS/JS termuat dari build production (`public/build`) |
| I-10 | Backup & restore | Backup DB + storage KTP, restore ke lingkungan uji | Aplikasi dan data kembali normal |
| I-11 | Cron | Tunggu jadwal berikutnya / jalankan manual `schedule:run` | Command terjadwal berjalan tanpa error |
| I-12 | Performa | Ukur buka dashboard, transaksi, POS | Halaman utama responsif (< 2 detik pada koneksi wajar) |

## J. Kriteria Go-Live

Sistem layak di-hosting dan digunakan client jika:

- Semua skenario prioritas tinggi (A, B, C, F, G, H, I) berstatus PASS.
- Cetak struk 80 mm via RawBT berhasil termasuk auto-cut.
- Auto-clean berjalan dan data bisnis tetap utuh setelah prune.
- Backup database + KTP sudah diuji restore.
- Password owner default sudah diganti, `APP_DEBUG=false`, HTTPS aktif, cron terpasang.
- Tidak ada bug kritis/blocker yang masih terbuka.
