# Design: Review Produk dan Laporan Admin

**Tanggal:** 14 Desember 2026

**Status:** Disetujui 15 Desember 2026

**Referensi:** FR-053..FR-057, FR-067..FR-072, FR-089..FR-090, RPT-01..RPT-05, UC-09, UC-16, UC-18, UC-18A, UC-21

---

## 1. Intent

Menambahkan dua area yang belum ada di aplikasi:

1. **Review produk**: pembeli menulis ulasan dari order item yang sudah selesai, review tampil di halaman produk, admin bisa membalas, dan Admin Master bisa menyembunyikan review.
2. **Laporan admin**: halaman laporan penjualan, kartu stok, dan statistik pengguna yang bisa difilter dan diekspor CSV.

Tujuannya memberi pembeli kanal ulasan yang terverifikasi pembelian, memberi admin alat moderasi, dan memberi Admin Master data operasional tanpa harus membuka database.

## 2. Goals

- Review hanya dari pembeli yang benar-benar memiliki order item berstatus `SELESAI`.
- Satu order item hanya punya satu review.
- Review bisa memiliki rating, komentar, dan foto.
- Review publik hanya menampilkan review yang tidak disembunyikan.
- Admin bisa membalas satu kali; Admin Master bisa menyembunyikan dengan alasan.
- Laporan penjualan, kartu stok, dan statistik pengguna tampil di web dengan filter dan export CSV.
- Semua akses laporan dan moderasi dibatasi role di server.
- Export laporan tercatat di audit log.
- Area yang disentuh tetap bersih: tidak ada import mati, method/route/view tanpa referensi, atau placeholder yang sudah digantikan fitur nyata.

## 3. Non-goals

- Statistik pengunjung, page views, atau visitor tracking. Dokumen secara eksplisit menyatakan statistik pengguna tanpa visitor tracking.
- PDF report. Decision log menunda PDF; Phase 1 memakai CSV.
- Unhide review. Dokumen hanya meminta hide.
- Review dari guest. Guest hanya bisa melihat review di halaman produk.
- Laporan PO dan rekonsiliasi Shopee sebelum Custom PO dan import CSV tersedia.
- Edit review setelah dikirim.
- Notifikasi email/WhatsApp untuk review atau laporan.

## 4. Anti-goals

- Menampilkan review dari order yang belum selesai atau bukan milik pembeli.
- Membuat review ganda untuk satu order item.
- Menampilkan review hidden di halaman produk.
- Membuat laporan dengan angka omzet yang belum jelas definisinya.
- Membuat halaman laporan palsu yang selalu kosong hanya agar terlihat lengkap.

## 5. Approaches

### A. Review dulu, lalu tiga laporan yang datanya sudah ada (dipilih)

Review dibangun lebih dulu, lalu RPT-01 penjualan, RPT-02 kartu stok, dan RPT-05 statistik pengguna. RPT-03 PO dan RPT-04 rekonsiliasi ditunda sampai Custom PO dan import CSV Shopee ada.

Kelebihan: setiap bagian bisa dirilis dan diuji sendiri; tidak ada halaman laporan kosong; review adalah fitur pembeli yang belum tertutup. Kekurangan: laporan PO/rekonsiliasi belum terlihat.

### B. Laporan dulu, review kemudian

Laporan 1/2/5 dibangun lebih dulu karena datanya sudah ada, review menyusul.

Kelebihan: admin mendapat nilai cepat. Kekurangan: halaman produk tetap tanpa review dan pekerjaan pembeli tertunda.

### C. Bangun semua lima laporan plus review

Kelebihan: semua menu laporan terlihat. Kekurangan: RPT-03 dan RPT-04 akan kosong atau memakai data palsu sampai Custom PO dan Shopee CSV ada; menambah risiko dan test yang tidak bermakna.

**Pilihan: A**, mengikuti urutan yang diminta user dan menghindari laporan kosong.

## 6. Review Design

### 6.1 Schema

`reviews`:

- `id`
- `order_item_id` unik, FK `order_items`, restrict on delete
- `product_id` FK `products`, restrict on delete
- `user_id` nullable FK `users`, null on delete
- `rating` unsigned tiny integer, 1..5
- `comment` text
- `admin_reply` text nullable
- `replied_by` nullable FK `users`, null on delete
- `replied_at` timestamp nullable
- `hidden_at` timestamp nullable
- `hidden_by` nullable FK `users`, null on delete
- `hidden_reason` text nullable
- timestamps
- index `(product_id, hidden_at, created_at)`
- index `(user_id)`
- check `rating between 1 and 5`
- check `hidden_at is null or hidden_reason is not null`

`review_photos`:

- `id`
- `review_id` FK `reviews`, cascade on delete
- `path` string
- `sort_order` unsigned integer default 0
- timestamps

### 6.2 Aturan review

- Hanya pembeli berakun yang boleh menulis review.
- Order item harus milik order pembeli yang login.
- Order harus `SELESAI`.
- `completed_at` harus ada dan `now()` tidak boleh melewati `completed_at + 30 hari`. Tepat 30 hari diterima; lewat 1 detik ditolak.
- Satu order item satu review, dijaga unique index dan validasi service.
- Rating wajib 1..5. Komentar wajib 3..1000 karakter. Foto opsional maksimal 3 file, JPG/JPEG/PNG/WebP, maksimal 2 MB per file.
- Foto disimpan di disk review, default mengikuti `product_images_disk` supaya memakai Neon Object Storage bila aktif.
- Rating dan jumlah review produk dihitung ulang dari review yang tidak hidden.
- Review hidden tidak ditampilkan di halaman produk, tetapi tetap terlihat di admin dengan alasan.
- Admin Biasa dan Admin Master boleh membalas satu kali. Balasan maksimal 1000 karakter.
- Hanya Admin Master yang boleh menyembunyikan review; alasan wajib.
- Tidak ada unhide dan tidak ada edit review.

### 6.3 Halaman dan route

Pembeli:

- `GET /pesanan/{order:order_code}/item/{orderItem}/ulasan` menampilkan form.
- `POST /pesanan/{order:order_code}/item/{orderItem}/ulasan` menyimpan review.
- Tombol “Tulis ulasan” muncul di item order bila eligible.
- Bila sudah direview, tampil “Sudah diulas”. Bila lewat 30 hari, tampil “Ulasan ditutup”.

Publik:

- Halaman produk menampilkan ringkasan rating, jumlah review, daftar review visible, foto, dan balasan admin.
- Review dipaginasi 10 per halaman.
- Guest bisa melihat, tidak bisa menulis.

Admin:

- `GET /admin/reviews` daftar review dengan filter produk, rating, status visible/hidden, dan pencarian.
- `POST /admin/reviews/{review}/reply` balas satu kali.
- `POST /admin/reviews/{review}/hide` sembunyikan, hanya Admin Master.
- Menu “Review” di sidebar admin aktif.

### 6.4 Service dan komponen

- `ReviewService`: create, reply, hide, recalculateProductRating.
- `Review`, `ReviewPhoto` model.
- `ReviewController` storefront.
- `Admin\ReviewController`.
- `ReviewPhotoDisk` support class.
- Form request untuk validasi review dan filter admin.

### 6.5 Test

- Review berhasil untuk order item SELESAI milik sendiri.
- Ditolak untuk order item bukan miliknya, belum SELESAI, lewat 30 hari, tepat 30 hari, dan duplikat.
- Validasi rating, komentar, jumlah foto, tipe file, dan ukuran file.
- Admin reply satu kali; reply kedua ditolak.
- Admin Biasa tidak bisa hide; Admin Master bisa hide dengan alasan.
- Review hidden tidak tampil di halaman produk.
- Rating produk berubah setelah review dibuat dan setelah hide.
- Guest bisa melihat review tetapi tidak bisa membuka form.

## 7. Report Design

### 7.1 Scope

Dibangun sekarang:

- RPT-01 Laporan Penjualan, Admin Master.
- RPT-02 Kartu Stok, Admin Biasa dan Admin Master.
- RPT-05 Statistik Pengguna, Admin Master.

Ditunda:

- RPT-03 Laporan PO, setelah Custom PO.
- RPT-04 Rekonsiliasi Shopee, setelah import CSV Shopee.

Hub laporan tetap menampilkan kartu RPT-03 dan RPT-04 dengan status “Menunggu Custom PO” dan “Menunggu import Shopee”, bukan halaman kosong palsu.

### 7.2 Laporan penjualan

Filter: tanggal `paid_at`, status order, channel.

Ringkasan:

- jumlah order,
- nilai pesanan,
- total pembayaran lunas,
- total refund diproses,
- breakdown status, channel, dan metode bayar.

Tabel: kode order, tanggal bayar, pembeli, channel, status, metode bayar, total, pembayaran lunas, refund.

Definisi omzet belum final dari client. Karena itu laporan menampilkan “Nilai pesanan”, “Pembayaran lunas”, dan “Refund” secara terpisah, bukan satu angka “omzet” yang bisa disalahartikan.

### 7.3 Kartu stok

Filter: varian, tipe mutasi, tanggal.

Ringkasan: total masuk, total keluar, saldo akhir.

Tabel: tanggal, varian/SKU, tipe, sumber, referensi, qty delta, stok sebelum/sesudah, reserved sebelum/sesudah, aktor, catatan.

Sumber data: `stock_movements`. Saldo akhir memakai `stock_after` terakhir atau stok varian saat ini.

### 7.4 Statistik pengguna

Filter: role, status aktif, tanggal daftar.

Ringkasan: total user, aktif, nonaktif, user baru, jumlah pembeli.

Tabel: nama, email, role, status, tanggal daftar.

Grafik: jumlah user baru per bulan, dibuat dengan bar CSS sederhana tanpa library JavaScript baru.

### 7.5 Export CSV

- Export mengikuti filter aktif.
- CSV memakai BOM agar terbaca di Excel.
- Tidak ada PDF.
- Setiap export dicatat ke `admin_audit_logs` dengan action `admin.reports.export`, method `GET`, path, status 200, dan payload filter.
- Export tidak memakai pagination; data diambil per chunk.

### 7.6 Route dan akses

- `GET /admin/laporan` hub, Admin Biasa dan Admin Master, kartu difilter sesuai role.
- `GET /admin/laporan/penjualan` dan export, hanya Admin Master.
- `GET /admin/laporan/stok` dan export, Admin Biasa dan Admin Master.
- `GET /admin/laporan/pengguna` dan export, hanya Admin Master.

### 7.7 Service dan komponen

- `ReportService` untuk query dan ringkasan.
- `Admin\ReportController` untuk halaman dan export.
- `ReportExportLogger` atau method audit di controller.
- Blade: hub, penjualan, kartu stok, statistik pengguna.
- Form request filter laporan.

### 7.8 Test

- Akses role: Admin Biasa ditolak dari penjualan dan pengguna, diizinkan di kartu stok.
- Filter tanggal, status, channel, varian, tipe mutasi, role, dan status aktif.
- Ringkasan KPI cocok dengan data.
- CSV berisi header dan baris sesuai filter.
- Export tercatat di audit log.
- Empty state tampil saat tidak ada data.
- Hub hanya menampilkan kartu yang boleh diakses.

## 8. UI dan Design System

- Memakai layout storefront dan admin yang sudah ada.
- Warna, font, radius, dan spacing mengikuti token Tailwind yang sudah dipakai.
- Tidak menambah library UI atau chart baru.
- Tabel admin mengikuti pola tabel pesanan/produk: filter di atas, header tabel, pagination, empty state.
- Halaman review produk memakai kartu, rating bintang teks/Unicode, dan grid foto yang responsif.
- Form review memakai label jelas, error validasi di atas form, dan tombol minimal 44px.

## 9. Privacy dan Security

- Review dan foto review bersifat publik. Draft privacy notice perlu menyebut bahwa konten review dan foto akan tampil publik.
- Foto review disimpan di disk yang dikonfigurasi, bukan di folder public langsung.
- Nama pembeli ditampilkan sebagai nama depan + inisial untuk mengurangi PII.
- Semua aksi admin (reply, hide, export) melewati middleware auth/role/audit.
- Export hanya mengembalikan data yang boleh dilihat role tersebut.
- Validasi file dan ukuran di server, bukan hanya di HTML.

## 10. Testing dan Verifikasi

- Feature test untuk review dan laporan.
- Unit test untuk ReviewService dan ReportService.
- `php artisan test`, Pint, `npm run build`.
- Smoke test halaman produk, form review, admin review, dan tiga halaman laporan di Neon.

## 11. Open Decision

Satu keputusan yang perlu disetujui:

**Apakah RPT-03 PO dan RPT-04 rekonsiliasi ditunda sampai Custom PO dan Shopee CSV selesai?**

Rekomendasi: ya. Tiga laporan lain dibangun sekarang; dua laporan sisanya menyusul agar tidak ada halaman kosong atau data palsu.

## 12. Clean Code dan Dead Code Removal

Clean code diterapkan di area yang disentuh, bukan dengan menghapus acak seluruh repo.

Aturan:

- Controller tipis; validasi di Form Request; aturan bisnis di service; query kompleks di service.
- Tidak ada import, variabel, method, route, view, atau config key tanpa referensi.
- Tidak ada duplikasi query atau logika yang bisa dipusatkan di service.
- Semua method baru memakai type hint dan return type.
- Nama method dan variabel mengikuti istilah yang sudah dipakai project.
- Placeholder navigasi hanya boleh bertahan untuk fitur yang memang belum dibangun.
- Setelah Review dan Laporan jadi, menu “Review” dan “Laporan” di sidebar admin diganti link nyata; placeholder “Custom PO” tetap sampai fiturnya dibuat.
- File sementara, script audit, dan backup data tidak boleh masuk repo.

Protokol penghapusan kode mati:

1. Cari referensi dengan `rg` untuk class, method, route, view, config, dan CSS.
2. Cek `php artisan route:list` untuk route yang tidak dipakai.
3. Cek `@include`, `view()`, dan komponen Blade untuk view yatim.
4. Hapus hanya jika tidak ada referensi dan bukan bagian dari fitur yang sudah direncanakan.
5. Jangan menghapus migration lama, seeder, file dokumentasi client, atau config provider yang menunggu integrasi.
6. Jalankan test, Pint, dan build setelah setiap batch penghapusan.

Definition of done:

- Test review dan laporan lulus.
- Tidak ada import mati di file yang diubah.
- Tidak ada route/view/method baru yang tidak dipakai.
- Placeholder nav yang sudah digantikan fitur nyata dihapus.
- `php artisan test`, Pint, dan `npm run build` lulus.
- Smoke test halaman produk, review, dan tiga laporan di Neon lulus.
