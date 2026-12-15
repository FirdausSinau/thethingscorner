# Fase 2 - Data

**Tanggal:** 15 Desember 2026

**Status:** Riset selesai, draft untuk review

**Depth:** L3 untuk dokumentasi PostgreSQL, migration, model, service, dan artikel Fowler; L2/secondary untuk buku

**Confidence:** Tinggi untuk fakta constraint, lock, partial index, tipe waktu, dan uang; sedang untuk rekomendasi trigger/role/timezone karena belum diuji di Neon

**Sumber utama:** PostgreSQL 18 docs, Codd, Karwin, Kleppmann, Fowler, Harel, OWASP Logging, Laravel migrations

## 1. Pertanyaan riset

1. Bagaimana ERD dan normalisasi dinilai tanpa mengorbankan snapshot/cache yang disengaja?
2. Constraint apa yang dijaga database, apa yang dijaga service, dan bagaimana mengujinya di PostgreSQL?
3. Bagaimana state machine order, payment, shipment, refund, review, dan PO konsisten dengan kode?
4. Bagaimana stock ledger/audit dirancang agar dapat diaudit dan direkonsiliasi?
5. Konvensi data apa yang perlu ditetapkan untuk uang, waktu, enum, JSON, relasi polimorfik, dan nilai derived?
6. Bagaimana strategi migrasi yang aman untuk Neon yang pernah mengalami schema drift?

## 2. Sumber

| Sumber | Depth | Yang diambil |
|---|---|---|
| Codd, relational model dan further normalization | L2, primary untuk abstrak | Model relasional, 1NF–3NF, dependensi transitif |
| PostgreSQL 18, Constraints | L3, primary | CHECK, NOT NULL, UNIQUE, FK, ON DELETE, partial unique index; CHECK lolos jika TRUE/NULL; CHECK tidak boleh merujuk baris lain |
| PostgreSQL 18, Transaction Isolation | L3, primary | Read Committed default; Repeatable Read/Serializable bisa gagal saat konflik; write skew |
| PostgreSQL 18, Explicit Locking | L3, primary | `FOR UPDATE` sampai transaksi selesai; deadlock dicegah dengan urutan lock konsisten/retry |
| PostgreSQL 18, Partial Indexes | L3, primary | Unique index hanya pada baris yang memenuhi predikat |
| PostgreSQL 18, Date/Time Types | L3, primary | `timestamptz` disimpan UTC; `timestamp` tanpa zona tidak menyimpan offset |
| PostgreSQL 18, Monetary Types | L3, primary | `money` bergantung locale; floating point tidak disarankan untuk uang |
| PostgreSQL 18, CREATE INDEX/ALTER TABLE | L2, primary untuk potongan | `CREATE INDEX CONCURRENTLY` tidak boleh dalam transaction block; default volatile memicu rewrite |
| Karwin, SQL Antipatterns | L2, secondary | Keyless Entry, EAV, polymorphic associations, rounding errors |
| Fowler, Audit Log/Event Sourcing/Domain Event/Parallel Change/Evolutionary DB | L3, primary | Audit log, event sourcing, expand-migrate-contract, migrasi kecil |
| Kleppmann, DDIA | L2, secondary | Transaksi, weak isolation, write skew, serializable, event sourcing |
| Harel, Statecharts | L2, primary untuk abstrak | Hierarchy, concurrency, communication pada state machine |
| OWASP Logging/Top 10 A09 | L3, primary | Log dilindungi dari modifikasi; jangan catat secret; audit trail transaksi |
| Microsoft Event Sourcing pattern | L2, primary | Event sourcing menambah kompleksitas konsistensi/evolusi/query |
| Laravel 13 Migrations | L2, primary | FK, onDelete, nama constraint |

## 3. Temuan

### 3.1 Normalisasi dan denormalisasi yang disengaja

Schema sebagian besar relasional dan mendekati 3NF. Katalog dipecah products/colors/variants/images. Order dipecah orders/items/payments/shipments/status logs. Tidak ada repeating group berbentuk daftar dipisah koma.

Penyimpangan yang disengaja:

| Pola | Contoh | Penilaian | Syarat aman |
|---|---|---|---|
| Derived cache | `products.rating_avg`, `rating_count`, `product_variants.stock`, `stock_reserved` | Wajar untuk performa | Sumber kebenaran jelas, ada hitung ulang/rekonsiliasi |
| Snapshot | `order_items.product_name`, `sku`, `color`, `size`, `price`; alamat order | Wajar dan penting | Snapshot tidak berubah saat produk berubah |
| JSON | `integration_logs.payload`, `admin_audit_logs.payload`, `notifications.data` | Wajar untuk payload mentah | Jangan taruh field wajib filter/agregasi di JSON; bersihkan secret |
| Key-value | `settings` | Bisa diterima untuk konfigurasi | Validasi tipe/key; jangan jadi EAV atribut inti |
| Polimorfik | `notifications.notifiable_*`, `stock_movements.reference_*`, `integration_logs` | Fleksibel tanpa FK | Aplikasi menjaga integritas; ledger butuh rekonsiliasi |

Snapshot dan cache bukan pelanggaran normalisasi jika jelas fakta vs turunan. Bahaya muncul saat cache dianggap sumber kebenaran tanpa verifikasi.

### 3.2 Constraint database

PostgreSQL mendukung CHECK, UNIQUE, partial unique, FK, dan ON DELETE. Beberapa hal penting:

- CHECK lolos jika ekspresi TRUE atau NULL; rating wajib perlu `NOT NULL`.
- CHECK tidak bisa merujuk baris lain. Aturan `stock >= stock_reserved` harus service/trigger atau constraint satu baris.
- UNIQUE menganggap NULL berbeda; project memanfaatkannya pada `tracking_number` dan `idempotency_key` nullable.
- Partial unique index sudah dipakai untuk satu refund aktif per order.
- FK ON DELETE sudah dipilih sesuai makna: restrict untuk historis, null untuk aktor, cascade untuk anak.

Masalah:

- Banyak CHECK hanya ditambahkan saat driver `pgsql`. Test SQLite tidak menguji `stock >= 0`, `reserved >= 0`, `buffer >= 0`, `qty > 0`, `amount > 0`, owner cart, dan lain-lain.
- Belum ada `CHECK (stock >= stock_reserved)` di `product_variants`.
- `refunds` belum punya CHECK status/type.
- `orders` belum punya CHECK status atau total = subtotal + shipping.

### 3.3 Konkurensi stok dan idempotensi

Read Committed adalah default. Dua transaksi yang membaca stok sama bisa mengalami lost update/write skew jika tidak mengunci baris. Project sudah memakai `DB::transaction` dan `lockForUpdate` di `StockService`. Yang perlu dijaga:

- Kunci varian dalam urutan konsisten (`variant_id` menaik) untuk mengurangi deadlock.
- Idempotency key unik harus menjadi kunci database, bukan hanya cek aplikasi.
- `FOR UPDATE` tidak cukup untuk baris yang belum ada; pertimbangkan constraint/Serializable+retry.
- Test konkurensi harus di PostgreSQL nyata, bukan SQLite.

### 3.4 State machine

State tersebar di enum, service, tabel `.docx`, dan dokumen teknis. Sebaiknya ada satu tabel transisi dengan `from`, `to`, `event`, `actor`, `guard`, `side effects`, `audit action`, `test`.

**Order status**

| Dari | Event/aksi | Aktor | Guard | Ke | Efek |
|---|---|---|---|---|---|
| baru | Checkout | Sistem | Stok cukup, payment dibuat | MENUNGGU_PEMBAYARAN | Reservasi, movement, log |
| MENUNGGU_PEMBAYARAN | Lunas/verifikasi | Sistem/Admin | Nominal cocok, signature valid | DIBAYAR | Konsumsi reservasi, sale, paid_at, notifikasi |
| MENUNGGU_PEMBAYARAN | Batal | Pembeli/Guest | Pemilik | DIBATALKAN | Release, log, notifikasi |
| MENUNGGU_PEMBAYARAN | Expiry | Scheduler | Waktu lewat | KEDALUWARSA | Release, payment EXPIRED |
| DIBAYAR | Kemas | Admin | Payment PAID | DIKEMAS | Log, notifikasi |
| DIBAYAR | Batal | Pembeli/Guest | Pemilik, D-49 | DIBATALKAN | Restock, refund requested, payment tetap PAID sampai approve |
| DIKEMAS | Tahan | Admin | Alasan | DIPENDING | Log |
| DIKEMAS | Pickup/in transit | Admin/provider | Shipment valid | DIKIRIM | shipped_at |
| DIPENDING | Kirim | Admin | Shipment valid | DIKIRIM | shipped_at |
| DIPENDING | Batal | Admin | Aturan | DIBATALKAN | Release/restock, refund bila paid |
| DIKIRIM | Konfirmasi/auto | Pembeli/Sistem | Bukan RETURNED/LOST/EXCEPTION; 7 hari | SELESAI | completed_at |
| DIKIRIM | Force-cancel refund | Admin Master | Shipment RETURNED/LOST | DIBATALKAN | Restock hanya RETURNED; LOST tidak |
| SELESAI | Refund after delivery | Admin Master | Bukti/T&C | SELESAI | Refund, payment REFUNDED, order tetap SELESAI |

Catatan: tabel `.docx` masih menulis pembeli boleh membatalkan `DIPENDING`; D-49 menyatakan hanya `MENUNGGU_PEMBAYARAN` dan `DIBAYAR`. Harus dipilih satu.

**Payment status**

| Dari | Event | Guard | Ke | Efek |
|---|---|---|---|---|
| baru | Buat transaksi | Order menunggu, nominal sama | PENDING | external_id, expires_at |
| PENDING | Callback/verifikasi | Signature, event ID, nominal | PAID | Order DIBAYAR, sale sekali |
| PENDING | Expiry | Waktu lewat | EXPIRED | Order KEDALUWARSA, release |
| PENDING | Gagal/tolak | Reject beralasan | FAILED | Bisa retry/expired |
| PAID | Refund penuh | Admin Master | REFUNDED | Refund processed, order sesuai tipe |

**Shipment status**

| Dari | Event | Ke | Efek order |
|---|---|---|---|
| PENDING | Pickup | PICKUP | DIKIRIM |
| PENDING/PICKUP | In transit | IN_TRANSIT | DIKIRIM |
| PICKUP/IN_TRANSIT/EXCEPTION | Delivered | DELIVERED | SELESAI |
| PENDING/PICKUP/IN_TRANSIT/EXCEPTION | Returned | RETURNED | Tidak otomatis batal; auto-complete dikecualikan |
| PICKUP/IN_TRANSIT/EXCEPTION | Lost | LOST | Tidak batal; refund wajib; stok tidak kembali |
| PENDING/PICKUP/IN_TRANSIT | Exception | EXCEPTION | Tidak selesai/batal otomatis |

**Refund status:** `requested`, `approved`, `rejected`, `processed`. Hanya Admin Master. Partial refund ditunda. Approve setelah pembatalan tidak restock dua kali. Refund setelah SELESAI tidak mengubah order menjadi DIBATALKAN.

**Review state yang direncanakan:** atribut `hidden_at`, `hidden_by`, `hidden_reason`, `replied_at`, `replied_by`. State turunan visible/replied/hidden. Hanya order item SELESAI milik pembeli, maks 30 hari, satu review per item, balas sekali, hide hanya Admin Master beralasan, tanpa unhide/edit.

**Custom PO state yang direncanakan:** `DIAJUKAN`, `DITINJAU`, `MENUNGGU_DP`, `PRODUKSI`, `SELESAI_PRODUKSI`, `MENUNGGU_PELUNASAN`, `DIKIRIM`, `SELESAI`, `DIBATALKAN`. Guard: setujui penawaran sebelum DP, DP verified sebelum produksi, pelunasan verified sebelum kirim, batal setelah produksi hanya Admin Master. Belum ada di kode.

### 3.5 Stock ledger dan audit

`stock_movements` sudah append-only secara desain, dengan `stock_before`, `stock_after`, `reserved_before`, `reserved_after`, `qty_delta`, `type`, `source`, `reference_*`, `actor_id`, `idempotency_key`, dan `note`. Ini pola audit log yang kuat.

Catatan:

1. Immutability baru dijaga model Eloquent; query mentah/SQL langsung masih bisa mengubah.
2. Cache `stock`/`stock_reserved` perlu rekonsiliasi terhadap ledger. Belum ada command `stock:reconcile`.
3. Semantik `qty_delta` untuk reserve/release adalah 0; perubahan ada di reserved_before/after. Rekonsiliasi harus mengikuti ini.
4. `actor_id` nullOnDelete; pertimbangkan snapshot nama/email atau larang hard delete user beraudit.
5. Pisahkan audit admin, integration log, dan debug log.
6. Jangan beralih ke event sourcing penuh; perluas pola audit/domain event untuk stok/order/refund.

### 3.6 Konvensi data

| Topik | Fakta | Rekomendasi | Konsekuensi |
|---|---|---|---|
| Uang | Bigint rupiah | Pertahankan; jangan float/money; definisikan pembulatan DP/ongkir | Helper/value object Rupiah |
| Waktu | `timestamp` tanpa zona, app `Asia/Jakarta` | `timestamptz` UTC + tampil WIB, atau WIB eksplisit | Laporan/scheduler/webhook lintas zona |
| Enum | String + enum aplikasi; sebagian CHECK hanya PG | CHECK status/type atau lookup table | Data kotor dicegah DB |
| Constraint/index | Sebagian bernama, sebagian tidak | Nama menyebut tabel+aturan | Error/drop/alter aman |
| ID | Bigint auto increment; kode publik; UUID notifications | Pertahankan; jangan ekspos ID berurutan tanpa policy | Enumerasi dicegah |
| Boolean/nonaktif | `is_active`, bukan soft delete | Pertahankan; jangan hard delete master data | Riwayat utuh |
| JSON | Payload integrasi/audit | Hanya data mentah, bukan field bisnis | Hindari EAV/JSON schema |
| Polimorfik | notifications, stock_movements.reference, integration_logs | Dokumentasikan penjaga integritas; orphan check | Tidak ada FK |
| Append-only | stock_movements, status_logs, integration_logs, webhook_events, audit_logs | Jangan tampilkan delete; kontrol DB bila perlu | Audit dipercaya |

### 3.7 Migrasi dan insiden Neon

Fowler/Sadalage menyarankan migrasi kecil, otomatis, diuji, dan expand-migrate-contract. PostgreSQL punya lock/biaya khusus:

- ALTER TABLE umumnya lock kuat; default volatile/stored generated/identity bisa rewrite.
- `CREATE INDEX CONCURRENTLY` tidak boleh dalam transaction block; bisa meninggalkan index invalid.
- NOT NULL pada tabel besar perlu backfill + CHECK NOT VALID/VALIDATE.
- Laravel migration default membungkus transaksi; operasi CONCURRENTLY butuh migration terpisah/koneksi khusus.

Insiden 14 Desember 2026 membuktikan `migrate:status` saja tidak cukup. Perlu schema diff, preflight/postflight, backup/restore drill, dan CI PostgreSQL. Belum ada CI PostgreSQL; test SQLite tidak menguji cabang `if (DB::getDriverName() === 'pgsql')`.

### 3.8 Audit data project

| Area | Fakta | Gap/risiko |
|---|---|---|
| Migration | 35 file; 30 tabel di Neon | Perlu schema snapshot/data dictionary |
| Ledger | `stock_movements`, unique idempotency, check non-negatif, index | Immutability model; belum ada rekonsiliasi |
| Refund | CHECK amount > 0; partial unique index | Belum ada CHECK status/type |
| Stok varian | CHECK stock/reserved/buffer >= 0 | Belum ada `stock >= stock_reserved` |
| Constraint PG | Banyak CHECK hanya driver pgsql | Test SQLite tidak menguji |
| Waktu | timestamp tanpa tz; Asia/Jakarta | Belum ada konvensi UTC/test lintas zona |
| Data dictionary | Belum ada per kolom | ERD v0.6 belum memuat delta |
| ERD | v0.6 belum memuat guest/refunds/webhook/privacy/ledger | Tidak sinkron |
| Data uji | Order 7 total 999999999 | Bisa merusak laporan/UAT |
| Backup | Ada backup sebelum perubahan | Restore drill belum |
| CI | Belum ada PostgreSQL | Drift/constraint beda driver |

## 4. Penerapan di project

### 4.1 Format data dictionary

Setiap kolom minimal: tabel, kolom, tipe PostgreSQL, nullable, default, constraint/domain, sumber/pemilik, klasifikasi PII, retensi, catatan.

Contoh:

| Tabel | Kolom | Tipe | Null | Default | Constraint/domain | Keterangan |
|---|---|---|---|---|---|---|
| stock_movements | variant_id | bigint | tidak | - | FK product_variants, restrict | Varian |
| stock_movements | type | varchar(30) | tidak | - | reservation, release, sale, return, adjustment, import, initial | Jenis |
| stock_movements | source | varchar(30) | tidak | - | web, shopee_csv, admin, system, seed, backfill | Asal |
| stock_movements | qty_delta | integer | tidak | - | Perubahan stok fisik | 0 untuk reserve/release |
| stock_movements | idempotency_key | varchar(120) | ya | NULL | UNIQUE | Cegah ganda; NULL boleh banyak |
| stock_movements | actor_id | bigint | ya | NULL | FK users, nullOnDelete | Pertimbangkan snapshot nama |
| refunds | status | varchar(20) | tidak | requested | requested/approved/rejected/processed; CHECK belum | Status |
| orders | paid_at | timestamp | ya | NULL | Waktu bayar | Konvensi zona waktu |

Data dictionary sebaiknya dihasilkan dari `information_schema`/`pg_catalog`, lalu ditinjau untuk domain/PII/retensi. Jangan hanya ditulis tangan.

### 4.2 Constraint matrix

| Aturan | Tabel | DB saat ini | DB disarankan | Aplikasi | Test |
|---|---|---|---|---|---|
| Stok fisik >= 0 | product_variants | CHECK, hanya PG | Pertahankan | StockService | PG |
| Stok >= reserved | product_variants | Tidak ada | CHECK | StockService | PG |
| Buffer >= 0 | product_variants | CHECK, hanya PG | Pertahankan | Admin varian | PG |
| Mutasi before/after >= 0 | stock_movements | CHECK, hanya PG | Pertahankan | StockService | PG |
| Mutasi tidak boleh diubah | stock_movements | Guard model | Trigger/role/test | Model | PG/restore |
| Idempotency unik | stock_movements | UNIQUE nullable | Pertahankan | StockService | Duplikat/NULL |
| Refund aktif satu per order | refunds | Partial unique | Pertahankan | RefundService | Dua request |
| Refund amount > 0 | refunds | CHECK, hanya PG | Pertahankan | RefundService | PG |
| Status/type refund sah | refunds | Tidak ada | CHECK | Enum/service | PG |
| Satu review per item | reviews | Belum ada | UNIQUE order_item_id | ReviewService | PG |
| Rating 1–5 | reviews | Belum ada | NOT NULL + CHECK | FormRequest | PG |
| Hidden wajib alasan | reviews | Belum ada | CHECK | ReviewService | PG |
| Payment amount > 0 | payments | CHECK | Pertahankan + cek total | PaymentService | Callback salah |
| External ID unik | payments | UNIQUE nullable | Pertahankan | PaymentService | Duplikat |
| Status order sah/transisi | orders | Tidak ada | CHECK + service | OrderStatusService | Invalid |
| Total = subtotal + ongkir | orders | Tidak ada | CHECK selama tanpa diskon/pajak | CheckoutService | PG |

### 4.3 Rekonsiliasi stock ledger

Command `stock:reconcile` read-only:

1. Setiap varian punya saldo awal atau alasan tertulis.
2. `SUM(qty_delta)` per varian sesuai `stock`.
3. Total reserved aktif sesuai `stock_reserved`.
4. Tidak ada stok/reserved negatif atau `stock < reserved`.
5. Tidak ada reference type tak dikenal.
6. Tidak ada idempotency key ganda.
7. Laporan selisih bisa diekspor dan ditindaklanjuti lewat adjustment beralasan.

Jalankan setelah backfill, sebelum UAT, dan terjadwal di production. Ini detektor drift, bukan pengganti transaksi.

### 4.4 Runbook migrasi

1. Klasifikasi additive/mengubah data/constraint/destruktif; pakai expand-migrate-contract.
2. Preflight: backup, uji restore, schema snapshot, `migrate:status`, schema diff.
3. Review migration: nama constraint/index, lock timeout, CONCURRENTLY, default non-volatile.
4. Uji di PostgreSQL CI dari nol + feature test.
5. Deploy schema kompatibel mundur, kode baru, backfill `--dry-run`, verifikasi.
6. Postflight: jumlah tabel/index, orphan FK, order paid tanpa payment, varian tanpa movement, cache vs ledger, refund aktif ganda, data uji.
7. Contract: hapus kolom/tabel lama setelah kode lama tidak dipakai.
8. Rollback: forward fix untuk kegagalan sebagian; restore hanya untuk kerusakan besar.
9. Catat backup, schema diff, postflight, durasi.

### 4.5 State machine sebagai artefak

Buat `docs/state-machines.md` dengan tabel transisi order, payment, shipment, refund, review, dan PO: ID, from, to, event, actor, guard, side effects, AC/test. Dengan format ini service dan test bisa dicek silang tanpa hanya membaca diagram.

## 5. Gap Fase 2

| Gap | Dampak | Prioritas |
|---|---|---|
| Constraint PG tidak diuji di SQLite | Bug constraint lolos | P0 |
| Immutability ledger hanya model | Audit bisa dimanipulasi | P1 |
| Tidak ada rekonsiliasi cache/ledger | Drift tidak terdeteksi | P0 |
| Timezone belum ditetapkan | Laporan/scheduler/30 hari salah | P1 |
| Data dictionary/ERD belum sinkron | Definisi berbeda | P1 |
| Constraint status/type belum lengkap | Nilai liar masuk | P1 |
| Relasi polimorfik tanpa FK | Orphan/referensi salah | P2 |
| Migration table bukan bukti schema | Drift terulang | P0 |
| Restore drill belum | Backup belum terbukti | P1 |
| Data uji lama | Laporan/UAT terkontaminasi | P1 |

## 6. Rekomendasi

1. Jadikan PostgreSQL 18 database test utama di CI, minimal migration + feature test kritis. SQLite tetap untuk unit cepat.
2. Pindahkan/duplikasi constraint penting ke migration semua driver, atau tambah test khusus PostgreSQL.
3. Tambah `CHECK (stock >= stock_reserved)` dan CHECK status/type transaksi; uji di PostgreSQL.
4. Tambah `stock:reconcile` dan jadwalkan; perbaiki drift lewat adjustment beralasan.
5. Perkuat immutability `stock_movements` di database/role; uji restore; snapshot aktor.
6. Terbitkan `docs/state-machines.md` dan tautkan AC/test.
7. Terbitkan data dictionary dari schema aktual; perbarui ERD.
8. Tetapkan konvensi waktu: `timestamptz` UTC atau WIB eksplisit.
9. Terapkan runbook migrasi; bersihkan order 7 dan buat restore drill.
10. Jangan beralih ke event sourcing penuh; cukup ledger/audit yang disiplin.

## 7. Artefak yang terpengaruh

- `database/migrations/`: constraint/trigger/perbaikan baru; jangan edit migration lama.
- `StockService`: urutan lock, idempotensi, integrasi reconcile.
- `StockMovement`: dokumentasi semantik `qty_delta`.
- `docs/erd.md`: sinkronkan schema.
- `docs/state-machines.md`, `docs/data-dictionary.md`, `docs/migration-runbook.md`: baru.
- `database/seeders/` dan staging: data bersih.
- `tests/` dan CI: PostgreSQL, constraint, concurrency, reconcile.
- `docs/decisions.md`: konvensi waktu, constraint, rekonsiliasi.
- `docs/ai/GAPS.md`: update gap data.
