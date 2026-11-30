# design.md — Panduan Desain Antarmuka

Mengacu ke PRD.md dan mvc.md. Dibaca agent sebelum membuat atau mengubah tampilan apa pun.

Aplikasi ini alat kerja kasir dan owner, bukan situs promosi. Tampilannya harus tenang, cepat dibaca, dan nyaman dipakai berjam-jam di HP atau tablet. Kalau sebuah elemen tidak membantu orang menyelesaikan pekerjaan, hapus.

---

## 1. Prinsip

1. **Kecepatan kasir di atas segalanya.** Transaksi umum harus selesai dengan sedikit ketukan. Aksi utama selalu terlihat tanpa scroll.
2. **Angka adalah isi utama.** Total, diskon, dan kembalian harus paling mudah dibaca di layar.
3. **Satu halaman, satu tujuan.** Jangan menumpuk banyak fungsi dalam satu layar.
4. **Konsisten.** Aksi yang sama selalu terlihat dan terletak sama di semua halaman.
5. **Jujur.** Tampilkan keadaan sebenarnya: stok habis, pass berakhir, transaksi dibatalkan. Jangan dihias.
6. **Mobile dulu.** Rancang untuk lebar 360px, baru perluas ke tablet dan desktop.

## 2. Yang Dilarang

Bagian ini sama pentingnya dengan panduan lain. Jika ragu, jangan tambahkan.

- **Emoji dan ikon dekoratif** di teks, tombol, judul, pesan, atau data. Tidak ada tanda centang, api, bintang, atau roket dalam bentuk emoji.
- Gradien, efek kaca (glassmorphism), glow, bayangan tebal berwarna, animasi memantul, dan latar bertekstur.
- Hero banner, ilustrasi besar, dan kartu statistik berbaris dengan ikon bulat berwarna-warni.
- Teks bernada promosi atau basa-basi: "Selamat datang kembali!", "Luar biasa!", "Yuk mulai!", tanda seru berlebihan.
- Kata-kata dekoratif: "powerful", "seamless", "premium experience".
- Lebih dari satu warna aksen. Warna selain hijau utama hanya untuk status (bahaya, peringatan).
- Ikon di setiap tombol. Ikon dipakai hanya bila menggantikan kata yang terlalu panjang (cari, tutup, hapus, unduh) dan selalu punya label aksesibilitas.
- Sudut sangat bulat (pil raksasa), kartu di dalam kartu, dan bayangan di setiap elemen.
- Font dekoratif atau font yang dimuat dari CDN eksternal.
- Placeholder "Lorem ipsum" dan data contoh yang tertinggal.

## 3. Warna

Satu warna aksen (hijau) dan skala netral. Definisikan sebagai token, jangan menulis hex langsung di komponen. Sesuaikan sintaks dengan versi Tailwind yang terpasang.

```css
/* resources/css/app.css */
@theme {
  --color-brand-50:  #ecfdf5;
  --color-brand-100: #d1fae5;
  --color-brand-600: #059669;
  --color-brand-700: #047857;   /* aksen utama, tombol primer, tautan */
  --color-brand-800: #065f46;   /* hover/active */

  --color-ink:       #0f172a;   /* teks utama */
  --color-ink-muted: #475569;   /* teks sekunder */
  --color-ink-faint: #64748b;   /* keterangan, placeholder */
  --color-line:      #e2e8f0;   /* garis dan border */
  --color-surface:   #ffffff;   /* kartu, tabel, modal */
  --color-canvas:    #f8fafc;   /* latar halaman */

  --color-danger:    #b91c1c;
  --color-danger-50: #fef2f2;
  --color-warn:      #b45309;
  --color-warn-50:   #fffbeb;
}
```

Aturan pakai:
- Tombol utama dan tautan: `brand-700`. Maksimal **satu tombol primer** per area.
- Status hanya lewat badge dan teks, bukan blok warna besar.
- Kontras teks minimal 4,5:1 terhadap latar.
- Jangan membedakan status hanya dengan warna; selalu sertakan teks ("Batal", "Aktif", "Stok menipis").
- Mode gelap tidak termasuk v1.

## 4. Tipografi

- Font: **system font stack** (tanpa unduhan font, cepat di hosting shared).
  `ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif`
- Angka uang dan kolom numerik memakai `tabular-nums` dan rata kanan.
- Skala ukuran:

| Peran | Ukuran / berat |
|---|---|
| Judul halaman | 20px (mobile), 24px (desktop) / 600 |
| Judul seksi | 16px / 600 |
| Teks isi | 15px / 400 |
| Teks tabel dan form | 14px / 400 |
| Keterangan kecil | 13px / 400, `ink-faint` |
| Total di POS | 28px / 700, `tabular-nums` |

- Tinggi baris 1,5 untuk teks isi. Panjang baris teks maksimal ±70 karakter.
- Judul memakai huruf kapital hanya di awal kalimat ("Transaksi selesai", bukan "TRANSAKSI SELESAI" atau "Transaksi Selesai").

## 5. Spasi, Bentuk, Bayangan

- Skala spasi kelipatan 4px: 4, 8, 12, 16, 24, 32.
- Radius: 6px untuk input, tombol, badge; 8px untuk kartu dan modal. Tidak ada radius lain.
- Border 1px `line` sebagai pemisah utama. Bayangan hanya untuk modal dan dropdown (satu level, tipis).
- Gutter halaman: 16px (mobile), 24px (tablet ke atas). Lebar konten maksimal 1200px.

## 6. Kerangka Halaman (App Shell)

- **Header** tipis: nama usaha di kiri (teks, bukan logo ilustrasi), nama pengguna dan tombol Keluar di kanan.
- **Navigasi**:
  - Owner, desktop: sidebar kiri, lebar 220px, teks saja. Mobile: menu lipat di bawah header.
  - Kasir: dua tab saja, **Kasir (POS)** dan **Transaksi**, ditampilkan sebagai bilah atas yang selalu terlihat.
- Item aktif ditandai dengan teks tebal dan garis hijau di sisi, bukan blok warna penuh.
- Urutan menu owner: Dashboard, Kasir, Transaksi, Member, Produk, Menu, Stok, Laporan, Log, Akun Kasir, Pengaturan.
- Breadcrumb tidak dipakai; cukup judul halaman dan tombol kembali bila perlu.

## 7. Komponen

**Tombol**
- Primer: latar `brand-700`, teks putih. Sekunder: border `line`, teks `ink`. Bahaya: teks/border `danger`, hanya jadi solid pada konfirmasi akhir.
- Tinggi minimal 44px untuk area sentuh. Label berupa kata kerja: "Simpan", "Selesaikan transaksi", "Batalkan transaksi".
- Saat diproses: tombol dinonaktifkan dan teks berubah ("Menyimpan..."). Cegah klik ganda.

**Input**
- Label selalu di atas kolom, tidak memakai placeholder sebagai label.
- Pesan error tepat di bawah kolom, berwarna `danger`, berupa kalimat yang jelas ("Nomor HP sudah terdaftar atas nama Budi.").
- Kolom uang: awalan "Rp" statis, pemisah ribuan otomatis, keyboard numerik di HP (`inputmode="numeric"`).
- Kolom nomor HP: `inputmode="tel"`, normalisasi di server.

**Tabel**
- Header 13px `ink-muted`, baris dipisah garis tipis, tanpa zebra mencolok.
- Kolom angka rata kanan. Baris bisa diklik untuk detail.
- Di layar < 640px, tabel berubah menjadi daftar kartu satu kolom (nama, nilai utama, status). Jangan memaksa scroll horizontal untuk data utama.
- Pagination di bawah, tampilkan "Menampilkan 1–25 dari 312".

**Badge** (teks 12–13px, border + latar sangat terang, tanpa ikon)
- Tier: "Tier 1" sampai "Tier N", gaya sama untuk semua tier. Non-member: tidak ada badge.
- Pass gym: "Pass aktif" (hijau), "Pass berakhir" (abu), "Pass batal" (merah).
- Transaksi: "Selesai" (netral), "Batal" (merah).
- Stok: "Stok menipis" (kuning), "Habis" (merah).

**Modal**
- Dipakai untuk preview struk, konfirmasi void, dan tambah customer cepat. Judul jelas, tombol aksi di kanan bawah, tutup dengan tombol dan tombol Esc. Di HP tampil hampir penuh layar.
- Konfirmasi void: tampilkan nomor invoice dan total, kolom alasan wajib, tombol "Batalkan transaksi" dan "Kembali".

**Notifikasi**
- Pesan sukses/gagal di atas konten, satu baris, hilang sendiri setelah 4 detik (kesalahan tetap tampil). Teks datar dan spesifik: "Transaksi INV-20261128-0007 disimpan." Tanpa tanda seru.

**Keadaan kosong**
- Satu kalimat netral dan satu aksi bila relevan: "Belum ada transaksi pada rentang ini." / "Belum ada produk. Tambah produk." Tanpa ilustrasi.

**Memuat**
- Teks "Memuat..." atau kerangka abu polos. Tanpa spinner besar atau animasi hiasan.

## 8. Layout Halaman Kunci

### Login
Kolom tunggal di tengah, lebar maks 360px: nama usaha, kolom username, kolom password, tombol "Masuk". Tidak ada ilustrasi, tautan "lupa password" (reset dilakukan owner), atau teks sambutan. Pesan error generik di atas tombol.

### POS (halaman paling penting)
- **Desktop/tablet:** dua kolom, kiri 60% pilih item, kanan 40% keranjang.
- **HP:** dua tab di bawah bilah atas, **Item** dan **Keranjang (n)**. Bilah bawah yang melekat menampilkan total dan tombol "Lanjut bayar".
- Kolom kiri: kotak cari, filter Produk / Menu, daftar item berupa baris padat (nama, harga, stok). Satu ketukan menambah ke keranjang; menu membuka pemilih varian dan add-on.
- Panel customer di atas keranjang: kolom cari nama/HP. Setelah dipilih tampil nama, nomor HP, badge tier, dan persen diskon. Bila kosong tampil teks "Tanpa customer. Spend tidak tercatat." dengan tautan "Tambah customer".
- Rincian keranjang: tiap baris menampilkan nama, varian/add-on, qty (tombol kurang/tambah), harga baris, dan diskon bila ada.
- Ringkasan (rata kanan, `tabular-nums`):
  ```
  Subtotal            Rp 340.000
  Diskon Tier 1 (22%) - Rp 66.000
  Total               Rp 274.000   (28px, tebal)
  ```
- Baris info gym tampil datar di bawah total bila memenuhi syarat: "Dapat akses gym hari ini sampai 21:00." Bila belum: "Tambah Rp 25.000 untuk akses gym hari ini." Tanpa warna mencolok.
- Pembayaran: tiga pilihan metode (segmented), kolom nominal tunai dengan pintasan nilai (uang pas, 50.000, 100.000), kembalian tampil besar.
- Tombol utama "Selesaikan transaksi" di dasar panel/bilah. Setelah sukses, buka modal preview struk dengan tombol "Cetak" dan "Transaksi baru".

### Transaksi selesai
- Bilah filter di atas: tombol pintas **Hari ini | Minggu ini | Bulan ini**, dua kolom tanggal, kotak cari, filter lain di "Filter lainnya" yang dapat dilipat.
- Kolom tabel: Waktu, Invoice, Customer (nama + badge tier), Total, Metode, Pass gym, Status. Tombol "Ekspor CSV" di kanan atas (owner).
- Baris total di atas tabel: jumlah transaksi dan total omzet sesuai filter.

### Daftar member
- Tab per tier di atas ("Semua", "Tier 1", "Tier 2", dst) dengan jumlah anggota. Kotak cari nama/HP.
- Kolom: Nama, Nomor HP, Tier, Total belanja, Sejak, Aksi. Aksi: tombol teks "WhatsApp" (membuka chat) dan "Detail". Tanda "KTP belum ada" berupa teks kecil `ink-faint`.

### Dashboard (owner)
- Filter periode di atas (Hari ini, Minggu ini, Bulan ini, kustom).
- Baris ringkasan berisi 4 angka dalam satu kartu bergaris (bukan empat kartu berwarna): Omzet, Jumlah transaksi, Rata-rata per transaksi, Pass gym terbit.
- Di bawahnya: grafik batang sederhana omzet per hari (satu warna `brand-700`, sumbu dan label jelas), lalu dua tabel: produk terlaris dan stok menipis.

### Form menu
- Bagian "Informasi menu" (nama, deskripsi, aktif), bagian "Varian" (daftar baris nama + harga, tombol "Tambah varian"), bagian "Add-on" (idem). Aturan "minimal satu varian aktif" ditampilkan sebagai teks bantuan di bawah judul bagian.

### Pengaturan tier
- Tabel yang dapat diedit: Level, Nama, Minimal belanja, Diskon (%), Aktif. Di atas tabel, satu kalimat info: "Angka awal adalah contoh. Ubah sesuai ketentuan yang berlaku." Perubahan hanya berlaku ke transaksi berikutnya; tulis itu di bawah tombol Simpan.

## 9. Format Data

- Uang: `Rp 1.250.000` (spasi setelah Rp, titik pemisah ribuan, tanpa desimal). Satu helper `rupiah()` untuk semua tampilan. Nilai negatif untuk diskon: `- Rp 66.000`.
- Tanggal: `28 Nov 2026`. Tanggal dan jam: `28 Nov 2026, 23:11` (24 jam, zona WITA, zona tidak perlu ditulis).
- Nomor HP ditampilkan `0812-3456-7890`, disimpan `6281234567890`.
- Persen: `22%` (tanpa desimal bila bulat, `22,5%` bila ada desimal).
- Invoice: `INV-20261128-0007`, huruf monospace kecil.

## 10. Gaya Bahasa Antarmuka

- Bahasa Indonesia baku yang ringkas dan netral. Hindari bahasa gaul dan sapaan akrab.
- Label tombol kata kerja: Simpan, Tambah, Ubah, Hapus, Cetak, Selesaikan transaksi, Batalkan transaksi.
- Pesan harus menyebut apa yang terjadi dan langkah berikutnya bila perlu:
  - Baik: "Stok Produk Contoh 1 tinggal 2. Kurangi jumlah atau tambah stok."
  - Hindari: "Oops! Ada yang salah, coba lagi ya."
- Tanpa tanda seru, tanpa emoji, tanpa singkatan yang tidak lazim.
- Istilah tetap: **Produk**, **Menu**, **Member**, **Tier**, **Pass gym**, **Transaksi selesai**, **Batalkan (void)**. Jangan berganti-ganti sinonim.

## 11. Struk

Dibuat sebagai teks monospace (32 atau 48 kolom, lihat setting `receipt_width`). Polos, tanpa logo bergambar.

```
        NAMA USAHA
     Alamat usaha di sini
        Telp 0812xxxx
--------------------------------
INV-20261128-0007
28 Nov 2026 23:11   Kasir: Sari
Customer: Budi (Tier 1)
--------------------------------
Produk Contoh 1
  1 x 300.000          300.000
  Diskon 22%           -66.000
Menu Shake + Teh
  1 x 40.000            40.000
--------------------------------
Subtotal               340.000
Diskon                 -66.000
TOTAL                  274.000
Tunai                  300.000
Kembali                 26.000
--------------------------------
Akses gym berlaku hari ini
sampai 21:00
--------------------------------
       Terima kasih
```

Aturan: nama item panjang dipotong ke baris berikutnya, angka rata kanan, tidak mencantumkan data KTP atau total belanja kumulatif.

## 12. Responsif dan Sentuh

| Lebar | Perilaku |
|---|---|
| < 640px | Satu kolom, tabel menjadi daftar kartu, POS memakai tab, bilah total melekat di bawah |
| 640–1023px | Dua kolom di POS, tabel penuh, menu owner lipat |
| ≥ 1024px | Sidebar owner tetap, POS dua kolom, tabel lebar |

- Area sentuh minimal 44×44px, jarak antar aksi minimal 8px.
- Aksi merusak (void, hapus) tidak diletakkan dekat aksi utama.
- Uji di layar 360×640 dan 768×1024.

## 13. Aksesibilitas

- Semua kolom punya `label` terhubung; ikon tanpa teks punya `aria-label`.
- Fokus keyboard terlihat jelas (outline 2px `brand-700`, offset 2px).
- Modal mengunci fokus dan bisa ditutup dengan Esc.
- Tabel memakai `th scope`. Status tidak hanya berbasis warna.
- Hormati `prefers-reduced-motion`; animasi hanya transisi 100–150ms untuk modal dan dropdown.

## 14. Implementasi Teknis

- Komponen Blade kecil dan dapat dipakai ulang: `x-button`, `x-input`, `x-money-input`, `x-badge`, `x-modal`, `x-date-range-filter`, `x-empty-state`, `x-table`, `x-wa-button`.
- Semua warna lewat token Tailwind di atas. Tidak ada gaya inline kecuali nilai dinamis.
- Alpine.js untuk keranjang, modal, dan filter. Tidak ada library UI tambahan.
- Tidak ada ikon pustaka besar. Bila perlu ikon, pakai SVG inline sederhana dalam jumlah sangat terbatas (cari, tutup, hapus, unduh, panah).
- Halaman diuji tanpa JavaScript untuk bagian yang bisa (login, filter dengan form GET, pagination).

## 15. Daftar Periksa Sebelum Selesai

- [ ] Tidak ada emoji, gradien, atau ikon dekoratif.
- [ ] Hanya satu warna aksen; status memakai badge dengan teks.
- [ ] Teks antarmuka berbahasa Indonesia, netral, tanpa tanda seru.
- [ ] Uang, tanggal, dan nomor HP memakai format di bagian 9.
- [ ] Halaman nyaman di 360px; aksi utama terlihat tanpa scroll berlebihan.
- [ ] Ada keadaan kosong, memuat, dan error untuk setiap daftar.
- [ ] Tombol mencegah klik ganda; aksi merusak memakai konfirmasi.
- [ ] Kontras dan fokus keyboard lolos pemeriksaan manual.
