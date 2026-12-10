# Buyer Actions & Notifications — Design

Tanggal: 10 Desember 2026
Status: draft untuk approval

## Intent

Melengkapi sisi pembeli supaya pesanan bisa diselesaikan sendiri tanpa harus menghubungi admin: batalkan pesanan yang belum dibayar, konfirmasi terima, ajukan refund, dan baca notifikasi.

## Scope

- Batal pesanan.
- Konfirmasi terima.
- Pengajuan refund dari pembeli.
- Halaman notifikasi pembeli.
- Notifikasi keputusan refund.

## Non-goals

- Refund otomatis ke Midtrans.
- Notifikasi email/WhatsApp.
- Notifikasi untuk guest tanpa akun.
- Shopee CSV.

## Keputusan

1. **Akses akun dan guest**
   - Pembeli login memakai policy order yang sudah ada.
   - Guest memakai token atau signed URL yang sudah dipakai halaman pesanan.
   - Form guest menyertakan token di query string.

2. **Batal pesanan**
   - Bisa dilakukan pada status `MENUNGGU_PEMBAYARAN` dan `DIBAYAR`.
   - Tidak bisa pada `DIKEMAS`, `DIPENDING`, `DIKIRIM`, `SELESAI`.
   - Pesanan yang belum dibayar langsung dibatalkan dan reservasi stok dilepas.
   - Pesanan yang sudah dibayar langsung dibatalkan, stok dikembalikan, dan otomatis membuat refund request `before_shipment` untuk Admin Master.
   - Payment tetap `PAID` sampai Admin Master memproses refund.
   - Policy `cancel` diubah agar `DIPENDING` tidak bisa dibatalkan pembeli.

3. **Konfirmasi terima**
   - Hanya untuk status `DIKIRIM`.
   - Mengubah status ke `SELESAI` lewat `OrderStatusService`.
   - Guest boleh konfirmasi dengan token.

4. **Pengajuan refund**
   - Pembeli mengisi alasan, nominal, bukti, dan menyetujui T&C.
   - Tipe refund ditentukan sistem:
     - shipment `LOST` -> `lost`,
     - shipment `RETURNED` -> `returned`,
     - order `SELESAI` -> `after_delivery`,
     - order sudah dibayar dan belum dikirim -> `before_shipment`.
   - Request disimpan di `refunds` dengan status `requested`.
   - Belum ada perubahan payment, order, atau stok saat request dibuat.
   - Satu order hanya boleh punya satu request aktif.
   - Admin Master menyetujui atau menolak.
   - Approve memakai aturan `RefundService` yang sudah ada: payment `REFUNDED`, order/stok mengikuti tipe refund.
   - Khusus refund pembatalan pesanan `DIBAYAR`, order sudah `DIBATALKAN` dan stok sudah kembali; approve hanya menandai payment `REFUNDED` dan refund `processed`.
   - Reject hanya mengubah status request dan menyimpan catatan.

5. **Notifikasi**
   - Hanya untuk pembeli dengan akun.
   - Halaman `/notifikasi`, tandai satu dibaca, tandai semua dibaca.
   - Header menampilkan jumlah belum dibaca.
   - Guest tetap melihat status di halaman pesanan.
   - Keputusan refund mengirim notifikasi database ke pemilik order.

## Perubahan data

Tidak ada tabel baru.

- `refunds` sudah punya `status`, `requested_by`, `reviewed_by`, `processed_at`, `evidence_path`.
- `notifications` sudah tersedia dari Laravel.

## Route baru

| Method | URL | Fungsi |
|---|---|---|
| POST | `/pesanan/{order}/batal` | Batalkan pesanan |
| POST | `/pesanan/{order}/terima` | Konfirmasi terima |
| GET | `/pesanan/{order}/refund` | Form refund |
| POST | `/pesanan/{order}/refund` | Ajukan refund |
| GET | `/notifikasi` | Daftar notifikasi |
| POST | `/notifikasi/{notification}/baca` | Tandai satu dibaca |
| POST | `/notifikasi/baca-semua` | Tandai semua dibaca |

## UI

- Halaman pesanan pembeli:
  - tombol “Batalkan pesanan” saat belum dibayar,
  - tombol “Pesanan diterima” saat dikirim,
  - tombol “Ajukan refund” saat memenuhi syarat.
- Halaman refund: ringkasan pesanan, alasan, nominal, bukti, checkbox T&C.
- Admin order show:
  - kartu refund request,
  - tombol Setujui / Tolak untuk Admin Master.
- Header pembeli: link Notifikasi + badge unread.

## Authorization

- Cancel/confirm/refund request: pemilik order atau guest dengan token valid.
- Notifikasi: hanya pemilik notifikasi.
- Approve/reject refund: hanya Admin Master aktif.

## Test

- Buyer membatalkan pesanan belum bayar; stok/reservasi kembali.
- Buyer tidak bisa membatalkan pesanan sudah bayar.
- Buyer lain tidak bisa membatalkan order orang.
- Guest batal/konfirmasi dengan token; tanpa token 404.
- Konfirmasi terima hanya saat `DIKIRIM`.
- Refund request membuat baris `requested`, tanpa mengubah payment/stok.
- Request ganda ditolak.
- Admin Master approve memproses refund; reject tidak mengubah payment.
- Halaman notifikasi hanya menampilkan milik sendiri; mark read/all.
- Notifikasi refund dibuat saat approve/reject.

## Risiko

- Guest refund request memakai token; token bocor berarti akses ke form refund. Mitigasi: token hanya di URL, signed URL, dan aksi tetap diverifikasi.
- Approve refund memakai `RefundService` yang sudah ada; perlu refactor agar tidak membuat baris refund baru.
- Notifikasi hanya database; pembeli harus membuka aplikasi.
