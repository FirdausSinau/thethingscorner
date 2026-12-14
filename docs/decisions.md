# Decision Log — The Things Corner

**Versi:** 0.17

**Tanggal:** 14 Desember 2026

**Status:** Aktif, direvisi setelah review aplikasi

**Referensi:** RFP v0.3, PRD Fase 1 v0.2, `plan-revisi-fase-1-2026-12-10.md`

---

## 1. Cara memakai

Status:

- **Confirmed** — sudah disepakati untuk Fase 1.
- **Assumption** — dipakai sementara sampai client memberi jawaban.
- **TBD** — keputusan client, belum dikunci.
- **Deferred** — masuk Fase 2 atau daftar pertimbangan.

Aturan:

- Jangan hardcode keputusan `Assumption` atau `TBD` di Blade/controller.
- Simpan di config, settings, atau kolom database.
- Setiap perubahan keputusan harus memperbarui dokumen ini dan PRD.
- Jika perubahan menyentuh skema, tambahkan migration baru, jangan edit migration lama di production.

---

## 2. Ringkasan keputusan

| ID | Topik | Keputusan / asumsi | Status | Dampak jika berubah | Pemilik |
|---|---|---|---|---|---|
| D-01 | Bentuk produk | Toko sederhana, bukan marketplace besar | Confirmed | Arah UI dan scope | Tim + client |
| D-02 | Role | Pembeli, Admin Biasa, Admin Master | Confirmed | Authorization dan UI | Client |
| D-03 | Registrasi | Pembeli daftar sendiri; Admin Master dari seeder; Admin Biasa dibuat Admin Master; guest checkout diizinkan dengan data diri dan alamat | Confirmed | Auth, route, order, cart, privasi | Tim |
| D-04 | Keranjang | Persisten, tidak mengunci stok | Confirmed | Cart dan reservasi | Tim |
| D-05 | Reservasi stok | Saat checkout: 30 menit QRIS/VA, 60 menit transfer | Confirmed | Stok dan scheduler | Tim |
| D-06 | Payment gateway | Midtrans sebagai default; Xendit alternatif; transfer manual fallback | Assumption | Adapter payment | Client |
| D-07 | Shipping | Biteship; fallback flat/manual | Confirmed | Adapter shipping | Client |
| D-08 | DP PO | 50% dari harga PO | Assumption | Nilai DP dan invoice | Client |
| D-09 | WhatsApp | `wa.me` saja; WA API fase 2 | Confirmed | Notifikasi dan CS | Tim |
| D-10 | Notifikasi | Pusat notifikasi web; email opsional | Confirmed | UI notifikasi | Tim |
| D-11 | Review | 30 hari, satu per order item, balas satu kali, moderasi Admin Master | Confirmed | Tabel review | Client |
| D-12 | Retur | Manual via CS/`wa.me`; tidak ada refund otomatis | Confirmed | Alur CS | Client |
| D-13 | Alamat | Tabel alamat per user; UI fase 1 satu default | Confirmed | Skema alamat | Tim |
| D-14 | Media | Local storage + Cloudflare; Cloudinary fase 2 | Confirmed | Storage | Tim |
| D-15 | Shopee | CSV phase 1; API phase 2 | Confirmed | Import/reconciliation | Client |
| D-16 | Model stok | Satu pool fisik + buffer; `stock_available = stock - stock_reserved - stock_buffer` | Confirmed | Skema stok, buffer, laporan | Tim + client |
| D-17 | Provider payment final | Midtrans untuk Phase 1; Xendit tetap opsi fallback | Confirmed | Adapter dan akun | Client |
| D-18 | DP final | 50% atau lain | TBD | `dp_amount` | Client |
| D-19 | Gudang/kurir | Bandung; JNE/J&T/SiCepat | Assumption | Ongkir dan pickup | Client |
| D-20 | Data client | Belum tersedia; pakai sample data | TBD | Seeding dan UAT | Client |
| D-21 | Akun provider | Client memiliki akun merchant; developer integrasi | Confirmed | Legal dan settlement | Client |
| D-22 | Deployment | Staging lalu production; domain/host belum dipilih | Assumption | Infrastruktur | Client + tim |
| D-23 | Desain | Sederhana, jelas, tanpa animasi berat | Confirmed | UI | Tim |
| D-24 | Fitur ditunda | WA API, Google Maps, analytics, kupon, COD, loyalty, Sentry, PDF, CAPTCHA, Cloudinary, chat, Q&A, wishlist | Deferred | Scope | Client |
| D-25 | Perubahan scope | Lewat change request; fitur baru masuk daftar fase 2 | Confirmed | Timeline | Tim + client |
| D-26 | Database | PostgreSQL 16+ untuk local, staging, dan production | Confirmed | Config `.env`, backup, deployment | Tim |
| D-27 | Diskon | Ditunda sampai aturan bisnis dan perhitungan jelas | Deferred | Order, checkout, laporan | Client + tim |
| D-28 | Produk reject | Sumbernya biasanya kesalahan produksi PO; aturan belum dikunci | TBD | Stok, PO, katalog, harga | Client + tim |
| D-29 | Struktur katalog | Produk -> warna -> varian ukuran; foto bisa per produk dan per warna | Confirmed | Model, admin, katalog | Tim produk |
| D-30 | Brand | Nama resmi `Thethingscorner`, huruf T besar dan satu kata | Confirmed | UI, email, dokumen | Client |
| D-31 | Media produk | `PRODUCT_IMAGES_DISK=public` untuk lokal, `s3` untuk Neon Object Storage | Confirmed | Upload, URL, hapus gambar | Tim |
| D-32 | Status pesanan | `MENUNGGU_PEMBAYARAN` → `DIBAYAR` → `DIKEMAS` → `DIKIRIM` → `SELESAI`; `DIKEMAS` bisa ke `DIPENDING`; `DIPENDING` bisa ke `DIKIRIM` atau `DIBATALKAN` | Confirmed | State machine, UI, laporan | Tim |
| D-33 | Preorder dan Custom PO | Konsep yang sama. Produk preorder tidak lewat keranjang, pembeli mengajukan lewat form PO | Assumption | Katalog, keranjang, checkout, alur PO, pembayaran DP | Tim |
| D-34 | Log status pesanan | Tabel `order_status_logs` append-only, mencatat status asal, status tujuan, aktor, dan catatan | Confirmed | Audit dan halaman admin | Tim |
| D-35 | Integrasi eksternal Sprint 3 | Fake adapter, transfer manual, dan tarif flat dulu; Midtrans/Biteship setelah aplikasi selesai dan sandbox siap | Confirmed | Payment, shipping, testing | Tim |
| D-36 | Lifecycle pesanan Sprint 3 | Pembatalan pembeli saat menunggu pembayaran atau dipending, konfirmasi terima saat dikirim, auto-selesai 7 hari, refund manual Admin Master. Refund setelah `SELESAI` diizinkan dengan bukti dan T&C. `LOST` wajib refund. `RETURNED` mengembalikan stok. | Confirmed | Policy, stok, audit, UI | Tim |
| D-37 | Cetak resi | PDF admin-only memakai dompdf dan barcode Code128, ukuran 100 x 150 mm, dibuat on-demand | Confirmed | Label, deployment | Tim |
| D-38 | Buffer stok | Satu pool fisik + buffer; buffer default di config, override per varian | Confirmed | Stok, checkout, Shopee | Tim |
| D-39 | Stock ledger | `stock_movements` append-only; semua perubahan stok lewat `StockService`; kolom stok hanya cache | Confirmed | Stok, payment, shipping, laporan | Tim |
| D-40 | Guest checkout | Guest mengisi data diri dan alamat; order tanpa akun; akses order via token atau kode + email | Confirmed | Auth, cart, order, privasi | Tim + client |
| D-41 | Refund record | Refund disimpan di tabel `refunds`; refund setelah `SELESAI` tidak mengubah order menjadi `DIBATALKAN` | Confirmed | Payment, order, laporan | Tim |
| D-42 | Shipment exception | Status shipment ditambah `LOST` dan `EXCEPTION`; auto-selesai mengecualikan keduanya | Confirmed | Shipping, order, UI | Tim |
| D-43 | Webhook security | Signature/token, event ID dedupe, replay protection, rate limit, idempotent handler | Confirmed | Payment, shipping, security | Tim |
| D-44 | PDP | Client adalah controller; developer menyediakan privacy notice, consent record, akses, audit, retensi sesuai kebijakan client | Confirmed | Privasi, UI, operasi | Client + tim |
| D-45 | Provider shipping | Biteship untuk Phase 1; fake/flat fallback sampai sandbox siap | Confirmed | Shipping adapter, label, tracking | Client |
| D-46 | Midtrans | Midtrans untuk Phase 1; signature SHA512 dan event dedupe wajib | Confirmed | Payment adapter, webhook | Client |
| D-47 | E2E critical path | Payment, shipping, refund, guest checkout, dan stock ledger wajib punya test HTTP/E2E sebelum UAT | Confirmed | Testing, UAT | Tim |
| D-48 | Eksekusi full-stack | Tidak ada pembagian peran Anand/Hafiez/Firdaus; semua area dikerjakan satu tim implementasi. Branch `rework/phase-1`, commit per phase, push branch per phase, main hanya setelah E2E/UAT | Confirmed | Scope, Git, review | Tim |
| D-49 | Batal pesanan pembeli | Pembeli bisa membatalkan `MENUNGGU_PEMBAYARAN` dan `DIBAYAR`; setelah `DIKEMAS` tidak bisa | Confirmed | Policy, UI, refund queue | Tim |
| D-50 | Batal setelah bayar | Pesanan langsung `DIBATALKAN`, stok kembali, refund `before_shipment` masuk antrean Admin Master; payment tetap `PAID` sampai disetujui | Confirmed | Stok, payment, refund | Tim |
| D-51 | Refund request pembeli | Request disimpan di `refunds` status `requested`; Admin Master approve/reject; approve memakai aturan refund yang ada | Confirmed | Refund, notifikasi, admin UI | Tim |
| D-52 | Notifikasi pembeli | Notifikasi database hanya untuk pembeli berakun; guest melihat status di halaman pesanan | Confirmed | Notifikasi, UI | Tim |
| D-53 | Refund Fase 1 | Refund harus penuh sebesar nominal pembayaran; partial refund ditunda | Confirmed | Refund, payment, form | Tim |

---

## 3. Keputusan terperinci dan opsi

### D-16 — Model stok

**Status 10 Desember 2026: Confirmed satu pool fisik + buffer (D-38).**

Pilihan lama:

- **A. Satu pool** — stok fisik yang sama untuk web dan Shopee. Default sementara.
- **B. Terpisah per kanal** — stok Shopee dan web dialokasikan sendiri.
- **C. Satu pool + alokasi** — stok total dengan booking per kanal.

Dampak:

- A: skema paling sederhana; risiko oversell jika input Shopee terlambat.
- B: perlu tabel/kolom stok per kanal.
- C: paling aman, paling rumit.

Default sementara: **A**. Jika client memilih B/C, tambahkan tabel `channel_stocks` atau `stock_allocations`; jangan ubah tabel inti.

### D-17 — Provider payment

**Status 10 Desember 2026: Confirmed Midtrans untuk Phase 1 (D-46). Xendit tetap opsi fallback.**

Default: **Midtrans**.

Alasan:

- Snap memudahkan QRIS/VA/e-wallet.
- Dokumentasi Indonesia.
- Bisa diganti ke Xendit lewat adapter.

Jika client memilih Xendit:

- tambah `XenditGateway`;
- ubah `config/services.php`;
- tidak perlu ubah controller/Blade.

### D-18 — DP PO

Default sementara: **50%**.

Implementasi:

- simpan `dp_amount` di `custom_pos`;
- jangan hardcode `0.5` di Blade;
- persentase bisa disimpan di `settings`.

### D-19 — Gudang dan kurir

Default sementara:

- origin: Bandung;
- kurir: JNE, J&T, SiCepat;
- berat produk dalam gram.

Jika berubah:

- ubah `settings.shipping_origin`;
- ubah daftar kurir di `settings`;
- tidak perlu ubah kode checkout.

### D-20 — Data client

Belum tersedia. Pakai:

- `docs/data/*.csv`;
- seeder/factory;
- data dummy untuk UAT internal.

Saat data asli tersedia:

- validasi SKU;
- import produk/varian;
- stock opname awal;
- jangan import data pelanggan asli ke repo publik.

### D-26 - Database

Keputusan: **PostgreSQL 16+** untuk local, staging, dan production.

Alasan:

- Tim tidak memakai MySQL.
- PostgreSQL sudah tersedia di laptop pengembang.
- Laravel mendukung `pgsql` tanpa perubahan kode.
- Belum ada query atau fitur yang bergantung pada MySQL.

Implementasi:

- `.env`: `DB_CONNECTION=pgsql`, port `5432`.
- Ekstensi PHP: `pdo_pgsql`.
- Test tetap memakai SQLite in-memory; migrasi dan test suite juga diuji pada PostgreSQL 18.6.
- Backup production memakai `pg_dump`.

Jika berubah:

- ganti `DB_CONNECTION` dan kredensial di `.env`;
- jalankan ulang migrasi di database baru;
- tidak perlu ubah controller/Blade.

### D-27 - Diskon

Status: **Deferred**.

Diskon belum diimplementasikan karena aturan bisnis belum jelas:

- diskon per produk, per varian, per pesanan, atau kode kupon;
- persentase atau nominal;
- boleh digabung atau tidak;
- batas waktu dan kuota;
- perlakuan di laporan dan rekonsiliasi Shopee;
- apakah harga diskon disimpan sebagai snapshot.

Sampai aturan ini dikunci, jangan tambah kolom diskon ke order atau checkout.

### D-28 - Produk reject

Status: **TBD**.

Produk reject biasanya berasal dari kesalahan produksi custom PO. Pertanyaan yang perlu dijawab client:

- reject dijual sebagai produk diskon, disimpan sebagai stok internal, atau write-off;
- apakah reject terikat ke PO asal;
- apakah butuh grade/condition dan catatan cacat;
- apakah tampil di katalog publik atau hanya dijual via CS/Shopee;
- bagaimana dampaknya ke stok dan laporan.

Jangan tambah kolom atau tabel reject sebelum aturan ini disepakati.

### D-29 - Struktur katalog

Status: **Confirmed**.

Struktur yang dipakai:

```text
products -> product_colors -> product_variants
products -> product_images
product_colors -> product_color_images
```

Alasan:

- warna punya foto sendiri;
- ukuran dan stok terikat ke warna;
- harga varian bisa override harga dasar;
- preorder bisa disimpan di level produk.

Field lanjutan yang ditambahkan 11 November 2026:

- `products.weight_grams`;
- `products.rating_avg`;
- `products.rating_count`;
- `product_variants.stock_reserved`.

### D-30 - Brand

Status: **Confirmed**.

Nama brand yang dipakai di aplikasi dan komunikasi: **`Thethingscorner`**.

Aturan:

- tulis huruf T besar, satu kata;
- gunakan di title halaman, header, footer, dan email;
- `APP_NAME` di `.env` memakai `Thethingscorner`;
- dokumen formal boleh tetap memakai nama panjang sebagai judul dokumen.

Keputusan 12 November 2026: kapitalisasi resmi menjadi `Thethingscorner`, menggantikan penulisan huruf kecil sebelumnya.

### D-31 - Media produk

Status: **Confirmed**.

Foto produk memakai disk yang bisa diatur lewat `.env`.

Untuk lokal:

```dotenv
FILESYSTEM_DISK=local
PRODUCT_IMAGES_DISK=public
```

Untuk kerja bersama dengan Neon Object Storage:

```dotenv
FILESYSTEM_DISK=neon
PRODUCT_IMAGES_DISK=neon
NEON_STORAGE_ACCESS_KEY_ID=...
NEON_STORAGE_SECRET_ACCESS_KEY=...
NEON_STORAGE_REGION=ap-southeast-1
NEON_STORAGE_BUCKET=product
NEON_STORAGE_ENDPOINT=...
```

Aturan:

- Default lokal: `public`, file di `storage/app/public`.
- Disk `neon` memakai kredensial `NEON_STORAGE_*`. Kalau kosong, config memakai `AWS_*` sebagai fallback.
- Credential hanya di `.env`, tidak di Git.
- `use_path_style_endpoint=true` untuk endpoint Neon.
- Setelah mengubah `.env`, jalankan `php artisan config:clear`.
- Accessor `$image->url` mengikuti disk yang aktif.
- File dihapus setelah data database berhasil dihapus.

### D-32 - Status pesanan

Status `BARU` dihapus karena checkout web langsung membuat order dengan `MENUNGGU_PEMBAYARAN`.

Alur:

```text
MENUNGGU_PEMBAYARAN
→ DIBAYAR
→ DIKEMAS
→ DIKIRIM
→ SELESAI

Dari DIKEMAS:
→ DIPENDING

Dari DIPENDING:
→ DIKIRIM
→ DIBATALKAN
```

Status lain:

```text
DIBATALKAN
KEDALUWARSA
```

Arti:

- `MENUNGGU_PEMBAYARAN`: order sudah dibuat, pembayaran belum diterima.
- `DIBAYAR`: pembayaran sudah diterima.
- `DIPENDING`: pesanan ditahan sementara setelah dikemas. Label UI: **Dipending**.
- `DIBATALKAN`: dibatalkan saat menunggu pembayaran atau dipending.
- `KEDALUWARSA`: pembayaran tidak selesai sampai batas reservasi.

`PENDING` bukan status pesanan. `PENDING` adalah status pembayaran dan akan dipisahkan di `PaymentStatus` pada Slice 5. Status `PENDING` sempat ditambahkan sebagai status pesanan di PR #3, lalu dihapus lagi pada 12 November 2026 karena bertentangan dengan keputusan ini.

### D-33 - Preorder dan Custom PO

Preorder dan Custom PO adalah konsep yang sama. Konsep ini dikonfirmasi tim pada 12 November 2026.

Alur yang diasumsikan sampai client mengonfirmasi:

- Produk preorder tidak masuk keranjang dan tidak bisa di-checkout biasa.
- Pembeli mengajukan lewat form PO. Admin memberi penawaran, DP, lalu produksi dan pelunasan (Slice 8).

Yang belum diputuskan:

- Apakah flag `is_preorder` tetap di produk sebagai penanda "Ajukan PO", atau dipindah ke data PO.
- Apakah `preorder_close_date` dan `estimated_ready_date` tetap di produk atau pindah ke data PO.
- Pembayaran DP dan pelunasan perlu referensi ke PO. Tabel `payments` saat ini hanya punya `order_id`. Keputusan ini harus ada sebelum Slice 5 selesai.

Guard keranjang dan checkout sudah ada di `CartService` dan `CheckoutService`. Flag `is_preorder` sekarang bisa diatur dari admin.

### D-34 - Log status pesanan

Setiap perubahan status pesanan dicatat di `order_status_logs`:

- `order_id`;
- `from_status`;
- `to_status`;
- `actor_id` (null untuk sistem);
- `note`;
- `created_at`.

Log append-only: tidak diubah atau dihapus. Halaman detail pesanan admin menampilkan riwayat ini.

### D-35 - Integrasi eksternal Sprint 3

Sprint 3 dikerjakan dengan fake adapter dan fallback manual:

- Payment: `FakePaymentGateway`, transfer manual, dan upload bukti.
- Shipping: `FakeShippingProvider`, tarif flat, dan resi manual.
- Midtrans dan Biteship dipakai Phase 1 setelah akun sandbox tersedia. Xendit tetap opsi fallback. Fake adapter dan fallback manual tetap dipakai sebelum sandbox siap.

Aturan:

- Key provider tidak boleh masuk repo.
- Rekening manual dan tarif flat disimpan di config atau `.env`, bukan di Blade.
- Provider asli masuk lewat adapter yang sama, tanpa mengubah controller atau Blade.
- Fake adapter harus deterministik supaya test tidak bergantung internet.

### D-36 - Lifecycle pesanan Sprint 3

Aturan yang dikunci:

- Pembeli boleh membatalkan saat `MENUNGGU_PEMBAYARAN` dan `DIPENDING`.
- Pembatalan saat menunggu pembayaran melepas reservasi; pembatalan setelah dibayar mengembalikan stok fisik.
- Pembeli boleh mengonfirmasi terima hanya saat `DIKIRIM`.
- Order `DIKIRIM` otomatis menjadi `SELESAI` setelah 7 hari sejak `shipped_at`.
- Refund hanya manual dan hanya Admin Master.
- Semua perubahan status tetap lewat `OrderStatusService` dan `order_status_logs`.

Konsekuensi:

- `OrderStatus::allowedNext()` mengikuti alur Hafiez: `DIBAYAR -> DIKEMAS`, `DIKEMAS -> DIKIRIM/DIPENDING`, dan `DIPENDING -> DIKIRIM/DIBATALKAN`.
- Refund memakai force-cancel Admin Master karena pembatalan normal dari `DIBAYAR`, `DIKEMAS`, atau `DIKIRIM` tidak ada di dropdown.
- Pembatalan force dari `DIKIRIM` boleh setelah shipment terakhir `RETURNED` atau `LOST`.
- Tombol pembatalan dan konfirmasi terima dilindungi policy, bukan hanya disembunyikan di Blade.
- Command auto-selesai memakai penanda sistem dan tidak berjalan untuk shipment `RETURNED`, `LOST`, atau `EXCEPTION`.
- Refund sebelum kirim membatalkan order dan mengembalikan stok.
- Refund setelah `SELESAI` memakai `refunds` dan tidak mengubah order menjadi `DIBATALKAN`.
- Refund `RETURNED` membatalkan order dan mengembalikan stok.
- Refund `LOST` membatalkan order tanpa mengembalikan stok.

### D-37 - Cetak resi

- Cetak resi hanya untuk admin. Pembeli tidak mendapat route atau tombol cetak.
- PDF dibuat on-demand, tidak disimpan permanen.
- Library: `barryvdh/laravel-dompdf` dan `picqer/php-barcode-generator`.
- Ukuran label 100 x 150 mm.
- Barcode memakai Code128 dari nomor resi.
- Isi label: toko, kurir/layanan, resi, penerima, alamat, origin, berat, jumlah item, nomor order.
- Jika nomor resi belum ada, cetak ditolak dengan pesan validasi.

### D-38 — Buffer stok

Status: **Confirmed** 10 Desember 2026.

Model stok memakai satu pool fisik dengan buffer.

```text
stock_available = stock - stock_reserved - stock_buffer
```

- `stock_buffer` default dari `config('inventory.default_buffer')`.
- `product_variants.stock_buffer` bisa override per varian.
- Buffer mencegah oversell saat penjualan Shopee belum diimpor.
- Shopee CSV tetap menjadi sumber update stok fisik.
- Jika buffer tidak cukup, client dapat menaikkan buffer atau mempercepat import.

### D-39 — Stock ledger

Status: **Confirmed** 10 Desember 2026.

Semua perubahan stok wajib:

- lewat `StockService`;
- menulis satu baris `stock_movements`;
- mencatat `qty_delta`, `stock_before`, `stock_after`, `reserved_before`, `reserved_after`, `source`, `reference`, `actor`, dan `idempotency_key`.

`product_variants.stock` dan `stock_reserved` hanya cache. Sumber kebenaran adalah ledger.

### D-40 — Guest checkout

Status: **Confirmed** 10 Desember 2026.

Guest checkout diizinkan.

- Guest mengisi nama, email, telepon, dan alamat.
- Order disimpan dengan `user_id` null dan data guest.
- Guest mendapat akses order lewat token atau kode + email.
- Guest boleh membuat akun setelah order.
- Cart guest memakai session.
- Guest tetap menyetujui privacy notice.
- Guest checkout memakai rate limit.

### D-41 — Refund record

Status: **Confirmed** 10 Desember 2026.

Refund disimpan di tabel `refunds`, bukan hanya di `integration_logs`.

Tipe refund:

- `before_shipment`: order `DIBATALKAN`, stok kembali.
- `after_delivery`: order tetap `SELESAI`, stok kembali hanya jika barang returned.
- `returned`: order `DIBATALKAN`, stok kembali.
- `lost`: order `DIBATALKAN`, stok tidak kembali.

Refund hanya Admin Master, wajib alasan dan bukti yang cukup. Refund setelah `SELESAI` mengikuti T&C client.

### D-42 — Shipment exception

Status: **Confirmed** 10 Desember 2026.

`ShipmentStatus` ditambah:

- `LOST`;
- `EXCEPTION`.

`LOST` wajib bisa direfund. `AutoCompleteOrders` tidak boleh menyelesaikan order dengan shipment `RETURNED`, `LOST`, atau `EXCEPTION`.

### D-43 — Webhook security

Status: **Confirmed** 10 Desember 2026.

Webhook Midtrans dan Biteship wajib:

- verifikasi signature/token;
- memakai raw body;
- event ID dedupe di `webhook_events`;
- replay protection;
- rate limit;
- idempotent handler;
- 401 untuk signature salah, 400 untuk payload salah;
- efek samping di queue;
- tanpa body/secret penuh di log.

### D-44 — PDP

Status: **Confirmed** 10 Desember 2026.

Client adalah data controller. Developer menyediakan mekanisme teknis:

- privacy notice;
- consent record;
- akses admin terbatas;
- audit;
- retensi dan anonimisasi;
- permintaan akses/koreksi/hapus;
- kontak PDP;
- dokumentasi breach.

Client menyediakan teks kebijakan, T&C, masa retensi, dan kontak PDP/DPO.

### D-45 — Biteship

Status: **Confirmed** 10 Desember 2026.

Biteship dipakai untuk:

- tarif ongkir;
- create shipment;
- resi;
- tracking;
- webhook;
- label.

Fake provider dan tarif flat tetap dipakai sampai sandbox Biteship siap.

### D-46 — Midtrans

Status: **Confirmed** 10 Desember 2026.

Midtrans dipakai untuk QRIS, VA, dan e-wallet.

- Signature: `SHA512(order_id + status_code + gross_amount + server_key)`.
- Event dedupe wajib.
- Fake gateway dan transfer manual tetap dipakai sampai sandbox Midtrans siap.
- Xendit tetap opsi fallback.

### D-47 — E2E critical path

Status: **Confirmed** 10 Desember 2026.

Sebelum UAT, wajib ada test HTTP/E2E untuk:

- checkout akun dan guest;
- pembayaran Midtrans dan manual;
- upload/verify/reject bukti;
- create shipment dan tracking Biteship;
- refund sebelum kirim, setelah `SELESAI`, `RETURNED`, dan `LOST`;
- stock ledger;
- webhook signature, duplicate, replay.

### D-48 — Eksekusi full-stack

Status: **Confirmed** 10 Desember 2026.

Pembagian peran Anand/Hafiez/Firdaus tidak lagi dipakai. Semua area dikerjakan full-stack oleh satu tim implementasi:

- buyer storefront;
- admin operations;
- backend core;
- schema dan migration;
- payment dan shipping;
- stock ledger;
- privacy dan security;
- test, deploy, dan observability.

Aturan Git:

- branch kerja `rework/phase-1` dari `main`/`firdaus` di `2265295`;
- commit lokal per phase atau subtask;
- push branch `rework/phase-1` ke origin di akhir setiap phase sebagai backup;
- `main` tidak diubah sampai critical path lulus E2E dan UAT;
- merge ke `main` hanya setelah final;
- jangan push langsung ke `main`.

Aturan kualitas:

- setiap phase harus lulus `php artisan test`;
- Pint;
- `npm run build` bila UI berubah;
- test HTTP/E2E untuk critical path;
- tidak ada route/service yang hanya hidup di test;
- dokumentasi dan handoff diperbarui.

### D-49 - Batal pesanan pembeli

Status: **Confirmed** 10 Desember 2026.

Pembeli bisa membatalkan pesanan pada status:

- `MENUNGGU_PEMBAYARAN`;
- `DIBAYAR`.

Pembeli tidak bisa membatalkan sendiri setelah `DIKEMAS`, `DIPENDING`, `DIKIRIM`, atau `SELESAI`.

### D-50 - Batal setelah bayar

Status: **Confirmed** 10 Desember 2026.

Pembatalan pada status `DIBAYAR`:

- pesanan langsung menjadi `DIBATALKAN`;
- stok langsung dikembalikan;
- refund `before_shipment` dibuat dengan status `requested`;
- payment tetap `PAID` sampai Admin Master menyetujui refund;
- approve refund hanya menandai payment `REFUNDED` dan refund `processed`, tanpa mengembalikan stok dua kali.

### D-51 - Refund request pembeli

Status: **Confirmed** 10 Desember 2026.

Refund dari pembeli disimpan di `refunds` dengan status `requested`. Payment, order, dan stok tidak berubah sampai Admin Master menyetujui. Approve memakai aturan refund yang sudah ada; reject menyimpan alasan dan tidak mengubah payment.

### D-52 - Notifikasi pembeli

Status: **Confirmed** 10 Desember 2026.

Notifikasi database hanya untuk pembeli berakun. Guest melihat status di halaman pesanan. Notifikasi dibuat saat status pesanan berubah dan saat refund disetujui/ditolak.

### D-53 - Refund Fase 1 penuh

Status: **Confirmed** 10 Desember 2026.

Refund Fase 1 harus mengembalikan seluruh nominal pembayaran. Partial refund ditunda karena payment hanya punya status `PAID`/`REFUNDED`; menandai payment `REFUNDED` setelah refund sebagian akan menutup sisa dana.

Admin Master masih bisa menyelesaikan refund pesanan `DIBATALKAN` lewat form refund langsung setelah request ditolak. Stok tidak dikembalikan dua kali.

### D-54 - Admin tidak bisa menandai DIBAYAR tanpa payment lunas

Status: **Confirmed** 14 Desember 2026.

Admin tidak boleh mengubah status order menjadi `DIBAYAR` lewat form status atau bulk status jika order belum punya payment berstatus `PAID`. Pembayaran manual tetap harus lewat verifikasi bukti transfer. Aturan ini mencegah order `DIBAYAR` tanpa record payment, yang membuat refund tidak bisa diproses dan rekonsiliasi pembayaran bolong.

### D-55 - Backfill saldo awal stock ledger

Status: **Confirmed** 14 Desember 2026.

Command `stock:backfill-opening` hanya membuat movement `initial` untuk varian yang belum punya movement sama sekali. Varian yang sudah punya riwayat stok tidak diubah. Command menyediakan `--dry-run`, memakai stok fisik dan reserved saat dijalankan sebagai baseline, dan tidak mengubah stok fisik.

---

## 4. Fitur yang ditunda

| Fitur | Status | Alasan |
|---|---|---|
| WA API | Deferred | `wa.me` cukup |
| Google Maps | Deferred | Tracking teks cukup |
| Analytics | Deferred | Laporan internal cukup |
| Kupon/diskon | Deferred | Menunggu aturan bisnis dan perhitungan |
| COD | Deferred | Menambah rekonsiliasi |
| Loyalty/poin | Deferred | Belum dibutuhkan |
| Sentry | Deferred | Laravel log cukup |
| PDF report | Deferred | Excel/CSV cukup |
| CAPTCHA | Deferred | Rate limit dulu |
| Cloudinary | Deferred | Local storage cukup |
| In-app chat | Deferred | `wa.me` cukup |
| Q&A produk | Deferred | `wa.me` cukup |
| Wishlist | Deferred | Tidak diminta |
| Shopee API | Deferred | CSV dulu |
| Retur mandiri | Deferred | Manual via CS |
| Multi-alamat UI | Deferred | Satu default dulu |

---

## 5. Dampak perubahan

| Jika client mengubah | Yang perlu diubah |
|---|---|
| Model stok | Migration, StockService, laporan, rekonsiliasi |
| Provider payment | Adapter + config + sandbox key |
| DP PO | Settings/`dp_amount` + invoice |
| Gudang/kurir | Settings + Biteship origin |
| Alamat gudang | Settings + ongkir |
| Review window | Config/policy |
| Retur | Alur CS; mungkin tabel baru |
| Shopee API | Adapter baru; fase 2 |

---

## 6. Change log

| Versi | Tanggal | Perubahan |
|---|---|---|
| 0.1 | 6 Nov 2026 | Decision log awal |
| 0.2 | 9 Nov 2026 | Tambah D-26: database default PostgreSQL |
| 0.3 | 11 Nov 2026 | Tambah D-27 diskon, D-28 produk reject, D-29 struktur katalog warna/varian |
| 0.4 | 11 Nov 2026 | Brand resmi `thethingscorner`; field ongkir, reservasi, dan rating ditambahkan |
| 0.5 | 11 Nov 2026 | Media produk memakai disk configurable public/s3 |
| 0.6 | 11 Nov 2026 | Status `BARU` dihapus; tambah `MENUNGGU_KONFIRMASI`; `PENDING` dipisahkan sebagai status pembayaran |
| 0.7 | 12 Nov 2026 | Preorder disamakan dengan Custom PO. Produk preorder lewat alur PO, bukan keranjang (D-33, Assumption) |
| 0.8 | 12 Nov 2026 | Brand resmi `Thethingscorner`; status `PENDING` dihapus dari pesanan; log status pesanan ditambahkan (D-34) |
| 0.9 | 13 Nov 2026 | Label `MENUNGGU_KONFIRMASI` menjadi Dipending; tabel admin order dibuat fixed tanpa scroll horizontal |
| 0.10 | 16 Nov 2026 | Sprint 3 memakai fake adapter dan fallback manual; Midtrans/Biteship ditunda (D-35) |
| 0.11 | 16 Nov 2026 | Lifecycle pesanan Sprint 3: batas pembatalan, konfirmasi terima, auto-selesai 7 hari, refund manual (D-36) |
| 0.12 | 16 Nov 2026 | Adopsi alur status Hafiez: `DIPENDING`, `DIBAYAR -> DIKEMAS`, `DIKEMAS -> DIKIRIM/DIPENDING`; refund memakai force-cancel Admin Master; cetak resi admin-only (D-37) |
| 0.13 | 10 Des 2026 | Review aplikasi: satu pool + buffer (D-38), stock ledger (D-39), guest checkout (D-40), refund record (D-41), LOST/EXCEPTION (D-42), webhook security (D-43), PDP client (D-44), Biteship (D-45), Midtrans (D-46), E2E (D-47) |
| 0.14 | 10 Des 2026 | Eksekusi full-stack, branch `rework/phase-1`, commit per phase, main hanya setelah E2E/UAT (D-48) |
| 0.15 | 10 Des 2026 | Aksi pembeli: batal sampai `DIBAYAR`, refund request, approve Admin Master, notifikasi database (D-49..D-52) |
| 0.16 | 10 Des 2026 | Review fix: refund penuh Fase 1, guard refund aktif, policy pembeli, error UI, konfirmasi shipment bermasalah (D-53) |
| 0.17 | 14 Des 2026 | Guard status `DIBAYAR` wajib payment lunas (D-54); command backfill saldo awal stock ledger (D-55) |
