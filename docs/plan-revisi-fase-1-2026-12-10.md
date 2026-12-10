# Rencana Revisi Fase 1 - 10 Desember 2026

**Status:** Baseline aktif untuk perbaikan aplikasi.
**Menggantikan:** asumsi "backend service selesai" pada `implementation-plan-fase-1.md` untuk critical path.
**Referensi:** PRD v0.2, Decision Log v0.12, Technical Design v0.1, ERD v0.6, review aplikasi 10 Desember 2026.

---

## 1. Tujuan revisi

Rencana ini tidak menambah fitur baru. Rencana ini menyambungkan critical path yang sudah dirancang tetapi belum bisa dijalankan dari browser:

```text
katalog -> cart -> checkout -> payment -> proof -> verify -> pack -> ship -> tracking -> complete
```

Target akhir:

- pembeli bisa checkout sebagai akun atau guest;
- ongkir dihitung dan disimpan;
- pembayaran Midtrans atau transfer manual bisa dibuat;
- bukti transfer bisa diunggah dan diverifikasi;
- admin bisa membuat shipment Biteship, mencetak label, dan update tracking;
- refund bisa dilakukan sebelum kirim, setelah `SELESAI`, `RETURNED`, dan `LOST`;
- semua perubahan stok tercatat di `stock_movements`;
- webhook Midtrans dan Biteship diverifikasi signature;
- privacy notice dan consent tersedia sesuai kebijakan client;
- critical path diuji end-to-end.

---

## 2. Keputusan baru

| ID | Keputusan |
|---|---|
| D-38 | Model stok: satu pool fisik + buffer. `stock_available = stock - stock_reserved - stock_buffer`. Buffer default di config, bisa override per varian. |
| D-39 | Payment provider Phase 1: Midtrans. Xendit tetap opsi fallback. Fake dan transfer manual tetap dipakai sampai sandbox siap. |
| D-40 | Shipping provider Phase 1: Biteship. Fake dan tarif flat tetap dipakai sampai sandbox siap. |
| D-41 | Guest checkout diizinkan. Guest mengisi data diri dan alamat, order disimpan tanpa akun, akses order memakai token atau kode + email. |
| D-42 | Refund setelah `SELESAI` diizinkan dengan bukti dan T&C. Refund dicatat di tabel `refunds`, bukan dengan mengubah order menjadi `DIBATALKAN`. |
| D-43 | `LOST` wajib bisa direfund. `RETURNED` mengembalikan stok. `LOST` tidak mengembalikan stok. |
| D-44 | Shipment status ditambah `LOST` dan `EXCEPTION`. Auto-selesai mengecualikan `RETURNED`, `LOST`, dan `EXCEPTION`. |
| D-45 | Semua perubahan stok wajib lewat `StockService` dan `stock_movements`. Kolom `stock` hanya cache. |
| D-46 | Webhook wajib signature/token, event ID dedupe, replay protection, rate limit, dan idempotent handler. |
| D-47 | PDP: client adalah data controller. Developer menyediakan mekanisme teknis: privacy notice, consent record, akses terbatas, audit, retensi, dan permintaan subjek data sesuai kebijakan client. |

---

## 3. Perubahan scope

### 3.1 Masuk scope

- Guest checkout dan guest order lookup.
- Refund sebelum kirim, setelah `SELESAI`, `RETURNED`, dan `LOST`.
- Midtrans untuk pembayaran Phase 1.
- Biteship untuk pengiriman Phase 1.
- `stock_movements` dan buffer stok.
- `LOST` dan `EXCEPTION` pada shipment.
- Webhook signature dan event dedupe.
- Privacy notice dan consent record.
- E2E test critical path.

### 3.2 Tetap di luar scope

- Multi-warehouse.
- BOM dan akuntansi penuh.
- Refund otomatis ke kartu tanpa Admin Master.
- Retur mandiri tanpa CS.
- Shopee API; tetap CSV.
- WA API; tetap `wa.me`.
- Loyalty, kupon, COD.
- Aplikasi mobile.

---

## 4. Schema delta

### 4.1 `product_variants`

Tambah:

- `stock_buffer` unsigned default 0.

Rumus:

```text
stock_available = stock - stock_reserved - stock_buffer
```

Buffer dapat diatur di:

- `config('inventory.default_buffer')` untuk default;
- `product_variants.stock_buffer` untuk override per varian.

### 4.2 `stock_movements`

Tabel append-only:

```text
id
variant_id FK
type              reservation | release | sale | return | adjustment | import | initial
source            web | shopee_csv | admin | system
reference_type    order | shipment | import | null
reference_id      bigint nullable
qty_delta         signed integer
stock_before      integer
stock_after       integer
reserved_before   integer
reserved_after    integer
actor_id          FK users nullable
idempotency_key   string nullable unique
note              text nullable
created_at        timestamp
```

Aturan:

- tidak ada `updated_at`;
- tidak boleh update atau delete;
- semua perubahan stok menulis satu movement;
- `stock` dan `stock_reserved` adalah cache dari ledger.

### 4.3 `orders`

Ubah:

- `user_id` nullable.
- Tambah `guest_name`, `guest_email`, `guest_phone` nullable.
- Tambah `guest_access_token_hash` nullable.
- Tambah `customer_email` dan `customer_phone` untuk semua order, agar guest dan akun punya kontak yang sama.
- Tambah `refund_status` nullable atau derived dari `refunds`.

### 4.4 `cart_items`

Ubah:

- `user_id` nullable.
- Tambah `session_id` nullable.
- Check constraint: salah satu `user_id` atau `session_id` wajib terisi.
- Unique `(user_id, variant_id)` dan `(session_id, variant_id)`.

### 4.5 `payments`

Tambah:

- `rejection_reason` nullable.
- `rejected_by` FK users nullable.
- `rejected_at` timestamp nullable.
- `refunded_at` timestamp nullable.
- `refunded_by` FK users nullable.

Detail refund tetap disimpan di `refunds`.

### 4.6 `refunds`

```text
id
order_id FK
payment_id FK
type              before_shipment | after_delivery | returned | lost
amount            unsigned bigint
reason            text
evidence_path     string nullable
status            requested | approved | rejected | processed
requested_by      FK users nullable
reviewed_by       FK users nullable
processed_at      timestamp nullable
provider_reference string nullable
notes             text nullable
created_at, updated_at
```

Aturan:

- refund hanya Admin Master;
- `after_delivery` tidak mengubah order `SELESAI`;
- `returned` mengembalikan stok;
- `lost` tidak mengembalikan stok;
- `before_shipment` membatalkan order dan mengembalikan stok.

### 4.7 `shipments`

Tambah:

- `exception_reason` text nullable.
- `lost_at` timestamp nullable.
- `returned_at` timestamp nullable.

Enum `ShipmentStatus`:

```text
PENDING
PICKUP
IN_TRANSIT
DELIVERED
RETURNED
LOST
EXCEPTION
```

### 4.8 `webhook_events`

```text
id
provider          midtrans | biteship | fake
event_id          string
type              payment | shipping
payload_hash      string
status            received | processed | ignored | failed
processed_at      timestamp nullable
created_at
unique(provider, event_id)
```

### 4.9 `privacy_consents`

```text
id
user_id           FK users nullable
guest_email       string nullable
type              privacy_policy | terms | marketing
version           string
accepted_at       timestamp
ip_address        string nullable
user_agent        string nullable
```

---

## 5. Route dan controller delta

### 5.1 Buyer

| Method | URL | Fungsi |
|---|---|---|
| GET | `/checkout` | Checkout akun atau guest |
| POST | `/checkout` | Buat order akun/guest |
| GET | `/pesanan/{order}/pembayaran` | Halaman pembayaran |
| POST | `/pesanan/{order}/pembayaran` | Buat pembayaran Midtrans/manual |
| POST | `/pesanan/{order}/pembayaran/bukti` | Upload bukti |
| GET | `/pesanan/lacak` | Guest lookup kode + email |
| GET | `/pesanan/{order}` | Detail order, policy atau token |
| POST | `/pesanan/{order}/refund` | Ajukan refund |
| POST | `/pesanan/{order}/batal` | Batalkan |
| POST | `/pesanan/{order}/terima` | Konfirmasi terima |

### 5.2 Admin

| Method | URL | Fungsi |
|---|---|---|
| GET | `/admin/pembayaran` | Antrean pembayaran |
| GET | `/admin/pembayaran/{payment}` | Detail pembayaran |
| GET | `/admin/pembayaran/{payment}/bukti` | Lihat bukti privat |
| POST | `/admin/pembayaran/{payment}/verifikasi` | Verifikasi |
| POST | `/admin/pembayaran/{payment}/tolak` | Tolak dengan alasan |
| POST | `/admin/pesanan/{order}/refund` | Refund |
| GET | `/admin/pengiriman` | Antrean shipment |
| POST | `/admin/pesanan/{order}/shipment` | Buat shipment Biteship |
| PATCH | `/admin/shipments/{shipment}/tracking` | Update tracking |
| POST | `/admin/shipments/{shipment}/lost` | Catat LOST |
| POST | `/admin/shipments/{shipment}/returned` | Catat RETURNED |
| GET | `/admin/shipments/{shipment}/label` | Cetak label |

### 5.3 Webhook

| Method | URL | Fungsi |
|---|---|---|
| POST | `/webhooks/payment/midtrans` | Callback Midtrans |
| POST | `/webhooks/shipping/biteship` | Callback Biteship |

---

## 6. Alur target

### 6.1 Checkout akun

1. Validasi cart.
2. Validasi alamat dan kurir.
3. Hitung ongkir dari Biteship/fake.
4. Hitung subtotal, ongkir, total di server.
5. Buat order, item, reservasi, dan movement reservation.
6. Kosongkan cart.
7. Buat payment Midtrans atau manual.
8. Redirect ke halaman pembayaran.

### 6.2 Checkout guest

1. Guest menambahkan item ke cart session.
2. Checkout mengisi nama, email, telepon, alamat.
3. Sistem membuat order dengan `user_id` null.
4. Sistem membuat access token dan link order.
5. Guest bisa melacak order dengan kode + email atau token.
6. Guest bisa membuat akun setelah order.

### 6.3 Pembayaran Midtrans

1. Order `MENUNGGU_PEMBAYARAN`.
2. `PaymentService::createForOrder` memanggil Midtrans.
3. Simpan `external_id`, amount, expires_at.
4. Midtrans callback masuk.
5. Verifikasi signature SHA512.
6. Cek event ID unik.
7. Cek amount dan status.
8. `markPaid` mengonsumsi reservasi dan mengurangi stok lewat `StockService`.
9. Order `DIBAYAR`.

### 6.4 Transfer manual

1. Pembeli memilih transfer manual.
2. Sistem menampilkan rekening dari config.
3. Pembeli upload bukti ke disk privat.
4. Admin melihat bukti lewat route ber-policy.
5. Admin verifikasi atau tolak dengan alasan.
6. Alasan penolakan tersimpan dan tampil ke pembeli.

### 6.5 Biteship

1. Admin membuat shipment saat order `DIKEMAS`.
2. Biteship membuat shipment.
3. Simpan resi dan provider reference.
4. Webhook Biteship diverifikasi signature.
5. Status PICKUP/IN_TRANSIT -> order `DIKIRIM`.
6. DELIVERED -> order `SELESAI`.
7. RETURNED -> stok kembali, refund boleh.
8. LOST -> refund wajib, stok tidak kembali.
9. EXCEPTION -> order tetap `DIKIRIM`, auto-selesai dikecualikan.

### 6.6 Refund

| Tipe | Order | Stok | Payment |
|---|---|---|---|
| Sebelum kirim | `DIBATALKAN` | Kembali | `REFUNDED` |
| Setelah `SELESAI` | Tetap `SELESAI` | Kembali hanya jika barang returned | `REFUNDED` |
| `RETURNED` | `DIBATALKAN` | Kembali | `REFUNDED` |
| `LOST` | `DIBATALKAN` | Tidak kembali | `REFUNDED` |

---

## 7. Keamanan

### 7.1 Webhook

- Midtrans: verifikasi `SHA512(order_id + status_code + gross_amount + server_key)`.
- Biteship: verifikasi header signature key/secret.
- Raw body sebelum parsing.
- Bandingkan signature constant-time.
- Tolak timestamp kedaluwarsa.
- Simpan `webhook_events` unik `(provider, event_id)`.
- Rate limit endpoint.
- Balas 401 untuk signature salah, 400 untuk payload salah.
- Proses efek samping di queue.
- Jangan log body penuh atau secret.

### 7.2 Payment proof

- Disk privat.
- Route download ber-policy.
- Admin dan pemilik order saja.
- Validasi MIME, ukuran, dan ekstensi.
- Hapus file lama saat upload ulang.
- Jangan tampilkan path langsung.

### 7.3 Admin

- Refund hanya Admin Master.
- Verifikasi pembayaran Admin Biasa/Admin Master.
- 2FA Admin Master masuk backlog P1.
- Audit perubahan produk, harga, stok, dan akun admin.

### 7.4 Security header

- HTTPS.
- CSP.
- HSTS.
- X-Content-Type-Options.
- Referrer-Policy.
- Frame-ancestors.

---

## 8. Privasi dan PDP

Client adalah controller. Developer menyediakan mekanisme teknis.

Yang perlu disiapkan client:

- teks privacy policy;
- teks T&C;
- dasar hukum per aktivitas;
- masa retensi;
- kontak PDP/DPO;
- kebijakan refund dan retur;
- prosedur breach.

Yang perlu disiapkan aplikasi:

- privacy notice saat registrasi dan checkout;
- consent record;
- data inventory;
- akses admin terbatas;
- audit akses;
- permintaan akses/koreksi/hapus;
- anonimisasi setelah retensi;
- halaman kontak PDP;
- dokumentasi breach.

---

## 9. Testing

### 9.1 Unit

- `StockService` reserve/release/commit/adjust.
- `PaymentService` create/markPaid/expire/refund.
- `ShippingService` rates/create/tracking.
- `RefundService`.
- `GuestOrderService`.

### 9.2 Feature HTTP

- Checkout akun.
- Checkout guest.
- Guest lookup.
- Buat payment.
- Upload proof.
- Verify/reject.
- Refund before/after/lost/returned.
- Shipment create/tracking/label.
- Webhook valid/invalid/duplicate.

### 9.3 Contract

- Midtrans adapter: create, parse callback, signature.
- Biteship adapter: rates, create shipment, parse tracking, signature.

### 9.4 Concurrency dan security

- Dua checkout untuk stok 1.
- Callback duplikat.
- Signature salah.
- Replay event.
- IDOR order guest.
- Proof access oleh user lain.
- Rate limit.

### 9.5 E2E

```text
katalog -> cart -> checkout -> payment -> proof -> verify -> pack -> ship -> tracking -> complete
```

Guest dan akun.

---

## 10. Operasi

- Staging dengan Midtrans sandbox dan Biteship sandbox.
- Queue worker.
- Scheduler.
- Structured log dan correlation ID.
- Failed queue alert.
- Backup harian dan restore drill.
- Health check `/up`.
- Security header.
- Runbook deploy/rollback.
- Monitoring webhook dan scheduler.

---

## 11. Roadmap baru

### Phase A - Fondasi data

- `stock_movements`, buffer, `StockService`.
- Guest fields, cart session, `refunds`, `webhook_events`, `privacy_consents`.
- `LOST`/`EXCEPTION`.
- Migration, model, test unit.

**Selesai jika:** semua perubahan stok lewat ledger, test concurrency lulus.

### Phase B - Checkout dan payment

- Checkout akun dan guest.
- Ongkir Biteship/fake.
- Payment Midtrans/manual.
- Halaman pembayaran.
- Upload proof.
- Admin payment queue/verify/reject.
- Signature Midtrans dan event dedupe.

**Selesai jika:** pembeli bisa checkout, bayar, upload bukti; admin bisa verifikasi.

### Phase C - Shipping dan refund

- Biteship create shipment/tracking/label.
- `LOST`/`EXCEPTION`.
- Refund before/after/lost/returned.
- Auto-complete exclusions.
- Buyer tracking.

**Selesai jika:** order bisa dikirim, tracking, refund, dan LOST ditangani.

### Phase D - Privasi, keamanan, E2E

- Privacy notice/consent.
- Security header.
- Audit admin.
- E2E test.
- Contract test.
- CI.

**Selesai jika:** critical path E2E lulus dan security review dasar lulus.

### Phase E - UAT dan deploy

- Staging.
- Backup restore drill.
- Monitoring.
- UAT client.
- Production.

### Setelah critical path

- Custom PO.
- Review.
- Shopee CSV.
- Laporan.
- Settings.

---

## 12. Definition of Done critical path

- Guest dan akun bisa checkout.
- Ongkir dihitung dan disimpan.
- Payment Midtrans/manual dibuat.
- Bukti transfer bisa diunggah, dilihat, diverifikasi, ditolak.
- Admin bisa membuat shipment Biteship, cetak label, update tracking.
- `LOST` dan `RETURNED` bisa dicatat.
- Refund sebelum kirim, setelah `SELESAI`, `RETURNED`, dan `LOST` berjalan.
- Setiap perubahan stok punya `stock_movements`.
- Webhook signature, event ID, replay, rate limit berjalan.
- Privacy notice dan consent tercatat.
- E2E test lulus.
- Tidak ada route/service yang hanya ada di test.

---

## 13. Open items client

- Akun Midtrans, KYC, rekening, dan sandbox key.
- Akun Biteship, origin area ID, kurir yang diaktifkan, dan sandbox key.
- Nilai buffer stok awal.
- T&C refund: batas waktu, syarat bukti, biaya kirim, produk custom.
- Privacy policy, T&C, masa retensi, kontak PDP/DPO.
- Kebijakan guest order lookup: token atau kode + email.
- Definisi omzet bruto/neto.
- Format CSV Shopee.

---

## 14. Mapping ke slice lama

| Slice lama | Status baru |
|---|---|
| 4 Checkout | Diperluas: guest, ongkir, payment creation |
| 5 Payment | Diperluas: HTTP flow, Midtrans, proof, verify/reject, refund |
| 6 Shipping | Diperluas: Biteship, LOST/EXCEPTION, HTTP flow |
| 7 Order lifecycle | Diperluas: refund after delivery/lost |
| 10 Stock | Dipindah lebih awal karena dibutuhkan payment/shipping |
| 8, 9, 11, 12, 13 | Setelah critical path |
| 14 Security/QA/UAT | Diperluas: webhook, PDP, E2E, backup drill |

---

## 15. Model eksekusi dan Git

Sejak 10 Desember 2026, tidak ada pembagian peran Anand/Hafiez/Firdaus. Semua area dikerjakan full-stack oleh satu tim implementasi.

### 15.1 Branch

- Branch kerja: `rework/phase-1`.
- Titik awal: `main`/`firdaus` di `2265295`.
- `main` tidak diubah sampai critical path lulus E2E dan UAT.
- Merge ke `main` hanya setelah final.

### 15.2 Commit

Commit per phase atau subtask, bukan satu commit raksasa:

```text
docs: revise phase 1 plan
feat: add stock ledger and buffer
feat: wire checkout shipping and guest checkout
feat: add midtrans payment flow
feat: add payment proof and admin verification
feat: add biteship shipment and tracking
feat: add refund flow and lost handling
feat: add privacy consent and webhook security
test: add critical path e2e
chore: prepare staging deploy
```

### 15.3 Push

- Push `rework/phase-1` ke origin di akhir setiap phase sebagai backup.
- Jangan push ke `main`.
- Kalau ingin benar-benar hanya push saat final, minimal buat commit lokal per phase dan `git bundle` berkala. Jangan menunggu semua fitur dalam satu working tree tanpa backup.
- Push final tetap ke branch, lalu PR ke `main`.

### 15.4 Quality gate per phase

- `php artisan test`
- `vendor\bin\pint --dirty`
- `npm run build` bila UI berubah
- test HTTP/E2E untuk fitur phase
- tidak ada route/service yang hanya dipakai test
- dokumentasi diperbarui

### 15.5 Review

Karena tidak ada pembagian peran, review dilakukan dengan:

- self-review checklist;
- test HTTP/E2E;
- security review untuk webhook/payment/proof;
- UAT client;
- diff review sebelum merge ke `main`.
