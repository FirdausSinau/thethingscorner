# Fase 1 - Requirement

**Tanggal:** 15 Desember 2026

**Status:** Riset selesai, draft untuk review

**Depth:** L2 untuk sumber standar; L3 untuk artefak project yang diekstrak dan dihitung penuh

**Confidence:** Tinggi untuk temuan ketidaksesuaian dokumen; sedang untuk rekomendasi redaksi

**Sumber utama:** ISO/IEC/IEEE 29148:2018, SWEBOK v4.0, NASA Appendix C, Wiegers, Sommerville, BABOK, Cockburn, UML 2.5.1, Fowler, INVEST, Yourdon

## 1. Pertanyaan riset

1. Bagaimana memisahkan tujuan bisnis, stakeholder requirement, FR, NFR, constraint, dan transition requirement?
2. Kriteria apa yang membuat FR dan AC singular serta dapat diverifikasi?
3. Bagaimana use case, user story, dan AC dibagi peran tanpa duplikasi?
4. Bagaimana event list, context diagram, dan DFD melengkapi use case dan ERD?
5. Bagaimana traceability dibuat dari kebutuhan sampai test dan bukti?
6. Apa ketidaksesuaian konkret di requirement project saat ini?

## 2. Sumber

| Sumber | Depth | Yang diambil |
|---|---|---|
| ISO/IEC/IEEE 29148:2018 | L2, secondary untuk isi klausul | Konstruksi requirement, atribut, karakteristik, proses iteratif |
| IEEE SWEBOK v4.0, Chapter 1 | L2, primary untuk TOC/ringkasan | Elicitation, analysis, specification, validation, management, tracing |
| NASA Systems Engineering Handbook, Appendix C | L3, primary | Satu subjek/predikat, satu pikiran, bebas implementasi, dapat diverifikasi, punya rasional/TBR, traceable dua arah |
| Wiegers dan Beatty, Software Requirements 3rd ed. | L2, secondary | Level business/user/functional; vision and scope; data dictionary |
| Sommerville, Software Engineering 10th ed. | L2, secondary | FR/NFR, elicitation, specification, validation, context/interaction/structural/behavioral model, DFD |
| IIBA BABOK v3 | L2, primary untuk halaman resmi | Business, stakeholder, solution functional/non-functional, transition requirement |
| Cockburn, Writing Effective Use Cases | L2, primary untuk extract | Summary/user-goal/subfunction; main success scenario, extension, precondition, guarantee |
| OMG UML 2.5.1 | L2, primary untuk TOC/potongan | Use case menghasilkan hasil teramati; include = perilaku wajib; extend = perilaku opsional |
| Fowler, GivenWhenThen | L3, primary | Given = keadaan awal, When = perilaku, Then = hasil; satu skenario satu perilaku |
| Wake, INVEST | L3, primary | Independent, Negotiable, Valuable, Estimable, Small, Testable |
| Yourdon, Just Enough Structured Analysis | L2, primary untuk chapter 9/18 | Event list flow/temporal/control; context diagram satu bubble; DFD berlevel dan balance |
| IIBA BABOK, DFD 10.13 | L2, primary untuk potongan | Asal data, proses, data store, output; context diagram level tertinggi |

## 3. Temuan

### 3.1 Pisahkan jenis requirement sebelum memperbaiki redaksi

BABOK membagi requirement menjadi business, stakeholder, solution functional, solution non-functional, dan transition. PRD project mencampur beberapa jenis dalam satu tabel FR. Contoh FR-01 PRD memuat registrasi, login, logout, dan reset password sekaligus. `.docx` sudah memecahnya menjadi FR-001, FR-002, FR-003, dan FR-077.

Masih ada pencampuran:

- FR-067 meminta “ringkasan omzet” padahal definisi omzet belum final.
- FR-091 mengatur alamat default, sedangkan pemilihan alamat adalah perilaku checkout pembeli.
- C-07, C-17, C-18, C-20, C-22 lebih cocok sebagai technology/project constraint.
- Transition requirement seperti pembersihan data uji, migrasi stok awal, dan pelatihan admin belum tercatat.

### 3.2 Kualitas FR

Checklist NASA: satu subjek dan predikat, satu pikiran, tidak ambigu, bebas detail implementasi, dapat diverifikasi, punya rasional/TBR.

Contoh masalah redaksi:

| Contoh | Masalah | Perbaikan |
|---|---|---|
| FR-006 “menampilkan daftar produk aktif beserta harga, stok tersedia, dan foto utama” | Beberapa elemen tampilan dalam satu FR | Fokus ke kemampuan menampilkan katalog dengan ketersediaan; detail field masuk data/AC |
| FR-067 “ringkasan omzet” | Istilah belum didefinisikan | Ganti dengan jumlah order, nilai pesanan, pembayaran lunas, refund, atau tunggu definisi client |
| FR-091 “Sistem menggunakan alamat default saat checkout” | Mencampur perilaku UI dan sistem | “Sistem mengisi alamat pengiriman dengan alamat default pembeli saat checkout dimulai” |
| C-06 “Provider asli ditunda” | Bertentangan dengan D-17/D-45/D-46 | “Fake sampai sandbox siap; adapter asli Fase 1” |

### 3.3 Use case

Cockburn membedakan summary, user-goal, subfunction. User-goal adalah level utama. UML memberi arti formal: include = perilaku wajib yang disisipkan; extend = perilaku opsional pada extension point.

**Catatan UC-26 Notifikasi.** Dokumen aktif memakai `<<include>>` dari UC-05, UC-07A, UC-07B, UC-13, dan UC-20. Secara UML, notifikasi yang berjalan setelah commit dan bersifat best effort lebih tepat digambarkan sebagai asosiasi, event, atau catatan, bukan include wajib. BR-028 menyatakan kegagalan notifikasi tidak boleh membatalkan perubahan status.

Keputusan user 14 Desember 2026 tetap mempertahankan `<<include>>`. Riset ini mencatat trade-off-nya, bukan mengubah keputusan tanpa persetujuan. Jika diagram direvisi lagi, pertimbangkan asosiasi/note dan jelaskan sifat async di use case description.

Use case laporan juga tumpang tindih: UC-18 dan UC-18A sama-sama mencantumkan FR-072, FR-089, FR-090. UC-14 dan UC-20 sama-sama mengklaim FR-034. Scope RPT-03 belum disepakati.

### 3.4 Acceptance criteria

`.docx` belum memuat user story; langsung FR dan AC. Ini tidak selalu salah, tetapi nilai pengguna mudah hilang.

Masalah AC:

- Kolom “Skenario” sudah Given/When/Then, lalu “Hasil yang Diharapkan” mengulang Then.
- AC-054b menggabungkan dua kondisi: review sudah ada dan lewat 30 hari. AC-054c sudah menangani batas 30 hari.
- AC-018b milik FR-092 menyerupai FR-018 dan duplikat AC-092a.
- AC-055a (balasan berhasil) dan AC-056a (hide berhasil) diberi label `Negatif`.
- AC-053b dan AC-053c sama-sama menguji bukan pemilik.
- Hanya 8 dari 184 AC bertipe Boundary, padahal banyak batas: 30 hari, 7 hari, 2 MB, 30/60 menit, batas stok, rating 1–5.

Contoh rewrite AC review:

```text
AC-054b1 (Boundary):
Given order item sudah SELESAI dan belum direview
When pembeli pemilik mengirim review valid pada hari ke-30
Then review tersimpan satu kali

AC-054b2 (Boundary):
Given order item sudah SELESAI lebih dari 30 hari
When pembeli pemilik mengirim review
Then sistem menolak dan jumlah review tidak berubah

AC-054d (Negative):
Given order item sudah memiliki review
When pembeli pemilik mengirim review lagi
Then sistem menolak dan review ganda tidak dibuat
```

### 3.5 Event list, context diagram, dan DFD

Yourdon: event list adalah stimuli dari dunia luar yang harus direspons sistem. Event dibedakan flow-oriented, temporal, control. Context diagram menempatkan sistem sebagai satu proses dan terminator di luar boundary. DFD level berikutnya memecah proses dan menambah data store; setiap level harus balance.

Project belum punya ketiganya. Batas sistem dan aliran data ke Midtrans, Biteship, scheduler, email, file CSV, dan permintaan PDP belum terdokumentasi satu tempat.

### 3.6 Audit requirement `.docx`

Angka terverifikasi: **92 FR unik, 184 AC, 32 constraint, 40 BR, 32 use case, 92 baris traceability**. Semua FR punya minimal satu AC. Tipe AC: 78 Positif, 58 Negatif, 21 Authorization, 19 Exception, 8 Boundary. Status use case: 13 Selesai, 10 Sebagian, 9 Belum.

| # | Temuan | Bukti | Dampak |
|---|---|---|---|
| 1 | Guest checkout hilang dari FR | Tidak ada kata guest/tamu di 92 FR; AC-011b mewajibkan login; access matrix menulis Guest tidak boleh checkout/upload bukti. PRD 1.3, FR-28, D-40, dan kode mengizinkan guest | Fitur yang sudah dikodekan tidak punya FR/AC/traceability; dokumen dan kode bertentangan |
| 2 | Buffer stok belum masuk constraint/BR | C-22 “satu pool per varian”; BR-002 stok tersedia = fisik - reserved, tanpa buffer. PRD BR-14, D-38, kode memakai buffer | Definisi stok, laporan, validasi bisa berbeda |
| 3 | Format export bertabrakan | RPT-01 mencantumkan Excel/CSV/PDF; RPT-05 PDF/Excel; D-24, PRD 12, spec 7.5 menyatakan PDF ditunda, Fase 1 CSV | Ekspektasi deliverable tidak konsisten |
| 4 | Role RPT-03 bertabrakan | Satu tabel RPT-03: Admin Biasa/Master; tabel lain: Admin Master; access matrix: Admin Biasa Lihat/Ekspor; spec menunda RPT-03 | Hak akses laporan PO tidak jelas |
| 5 | Status RPT-03/04 | T1 UC-18/18A “Belum”; spec 14 Desember menunda RPT-03/04 | Rencana dan dokumen final tidak sinkron |
| 6 | Ringkasan omzet | FR-067 minta “omzet”; spec 7.2 sengaja tidak memakai satu angka omzet | FR tidak dapat diverifikasi |
| 7 | Constraint stale | C-06 provider ditunda; C-12 DP 50%; bertentangan dengan D-17/D-18/D-45/D-46 | Keputusan lama terbaca sebagai aturan final |
| 8 | State table order stale | T11: pembeli boleh batalkan `DIPENDING`; D-49: hanya `MENUNGGU_PEMBAYARAN` dan `DIBAYAR` | UI/test bisa mengizinkan aksi salah |
| 9 | UC-26 di-include | UC-05/07A/07B/13/20 include UC-26; BR-028 menyatakan notifikasi best effort | Relasi UML memberi arti wajib/sinkron yang salah |
| 10 | AC compound/duplikat/salah label | AC-054b, AC-018b, AC-092a, AC-053b/c, AC-055a, AC-056a | Cakupan test tampak banyak tetapi mengulang/mencampur |
| 11 | Traceability belum lengkap | 15 FR tanpa BR/constraint; FR-078/FR-085 tanpa design/data; 5 FR tanpa UI; FR-076/BR-008 tidak ada | Gap tidak terlihat |
| 12 | Prioritas tidak diskriminatif | 88 Wajib, 4 Pendukung | Sulit menentukan urutan implementasi/UAT |
| 13 | User story tidak ada | Langsung use case -> FR -> AC | Nilai pengguna dan alasan fitur kurang terdokumentasi |
| 14 | NFR dikeluarkan dari dokumen final | Tidak ada bab NFR; NFR hanya di PRD bagian 8 | Performa, keamanan, aksesibilitas, privasi kehilangan kriteria uji formal |
| 15 | ERD/rujukan desain tertinggal | ERD v0.6 belum memuat guest, refunds, webhook_events, privacy_consents, delta lain; rujukan review/laporan belum mencerminkan spec 14 Desember | Dokumen aktif bukan gambaran schema/desain terkini |

## 4. Penerapan di project

### 4.1 Struktur requirement yang disarankan

1. Business/stakeholder requirement singkat: tujuan, metrik, persona, batasan.
2. FR atomik: “Sistem/aktor shall [perilaku] ketika [kondisi]”. Prioritas MoSCoW, rasional, verifikasi di kolom terpisah.
3. NFR/quality attributes terpisah: keamanan, privasi, performa, aksesibilitas, ketersediaan, observability, backup.
4. Constraint/business rule atomik, satu aturan satu baris, dengan sumber, FR, UC, verifikasi.
5. Transition requirement: migrasi data, pelatihan admin, cutover, pembersihan data uji.
6. User story per sprint, diturunkan dari FR, memenuhi INVEST.
7. AC Given-When-Then satu aksi, atau tabel kondisi/hasil tanpa duplikasi Then.
8. Event-response list, context diagram, DFD level 1, state machine, ERD.
9. Traceability FR -> UC, event, BR, AC, test, data, UI, status.

### 4.2 Event-response list

| ID | Event | Pemicu | Sumber | Proses | Output | Data store | FR/UC |
|---|---|---|---|---|---|---|---|
| E-01 | Guest mendaftar | F | Guest | Validasi, buat akun | Akun aktif, consent | users, privacy_consents | FR-001, UC-01 |
| E-02 | Login/logout | F | Semua role | Autentikasi/akhir sesi | Sesi aktif/berakhir | users, sessions | FR-002, FR-077 |
| E-03 | Ubah keranjang | F | Pembeli/guest | Validasi stok, hitung harga | Isi keranjang/total | cart_items, product_variants | FR-011/012/079/080/081 |
| E-04 | Checkout | F | Pembeli/guest | Validasi alamat, ongkir, stok; buat order/reservasi/movement | Order, instruksi bayar | orders, order_items, reservations, stock_movements | FR-013..018 |
| E-05 | Reservasi/payment expired | T | Scheduler | Expire, lepas reservasi, ubah status | Order KEDALUWARSA | payments, orders, reservations | FR-019/026/093 |
| E-06 | Callback payment valid | F | Midtrans/fake | Signature, dedupe, nominal, markPaid, consume | Payment PAID, order DIBAYAR, sale | payments, orders, webhook_events, stock_movements | FR-022/092 |
| E-07 | Upload bukti | F | Pembeli/guest | Validasi MIME/ukuran/kepemilikan, simpan privat | Payment menunggu verifikasi | payments | FR-024 |
| E-08 | Verifikasi/tolak bukti | F | Admin | Verifikasi/reject beralasan | Payment PAID/alasan | payments, orders, stock_movements | FR-025/082 |
| E-09 | Proses pesanan | F | Admin | Transisi tervalidasi, audit, notifikasi | DIKEMAS/DIPENDING | orders, status_logs, notifications | FR-037/085 |
| E-10 | Shipment/tracking | F | Admin/Biteship | Buat shipment, resi, sinkron status, exception | DIKIRIM/SELESAI/LOST/RETURNED/EXCEPTION | shipments, orders, integration_logs | FR-028..035/083/084 |
| E-11 | Konfirmasi/auto-selesai | F/T | Pembeli/scheduler | Transisi SELESAI, completed_at | Order SELESAI | orders, status_logs, notifications | FR-039/040 |
| E-12 | Batal/refund request | F | Pembeli/guest | Batalkan sesuai status, refund request, restock bila aturan | DIBATALKAN/refund requested | orders, refunds, stock_movements | FR-027/038 |
| E-13 | Admin Master refund | F | Admin Master | Approve/reject, update payment/stok | Refund processed/rejected | refunds, payments, orders, stock_movements | FR-027, UC-20 |
| E-14 | Tulis review | F | Pembeli | Cek owner, SELESAI, 30 hari, duplikat, simpan | Review visible, rating update | reviews, review_photos, products | FR-053/054 |
| E-15 | Balas/hide review | F | Admin | Balas sekali/hide, hitung rating | Replied/hidden | reviews, products | FR-055/056 |
| E-16 | Adjust stok | F | Admin | StockService, movement, update cache | Stok berubah, tercatat | product_variants, stock_movements | FR-058..061 |
| E-17 | Import CSV Shopee | F | Admin | Validasi header/SKU, dedupe, update stok, log | Baris sukses/gagal | shopee_imports, orders, stock_movements | FR-063..065/088 |
| E-18 | Laporan/export | F/T | Admin | Query filter, ringkasan, CSV, audit | File CSV/tampilan | admin_audit_logs, data laporan | FR-067..072/089/090 |

### 4.3 Context diagram dan DFD level 1

External entity: Pelanggan (Guest/Pembeli), Admin Biasa, Admin Master, Midtrans/Xendit, Biteship, Scheduler, layanan email, storage publik/privat, WhatsApp CS, file CSV Shopee, pemohon data PDP.

Proses level 1 yang disarankan:

1. Kelola akun, autentikasi, alamat, consent.
2. Kelola katalog, varian, keranjang.
3. Checkout, ongkir, order, reservasi.
4. Pembayaran, verifikasi bukti, webhook, expiry.
5. Pengiriman, label, tracking.
6. Lifecycle order, pembatalan, refund, notifikasi.
7. Stok, ledger, penyesuaian, import CSV.
8. Review, laporan, export, audit.
9. Custom PO dan pengiriman PO saat fitur tersedia.

Data store utama: users/addresses, products/variants, orders/order_items, payments/refunds, shipments, stock_movements/reservations, reviews, admin_audit_logs/integration_logs, settings.

### 4.4 Traceability end-to-end

Format kolom: `FR ID | Business goal | User story | UC | Event | BR/Constraint | AC | Data entity | UI | Test/Bukti | Status | Catatan`.

Status harus sinkron dengan kode dan `PROJECT_STATE`: review dan RPT-01/02/05 `Planned`, RPT-03/04 `Deferred`.

## 5. Gap Fase 1

| Gap | Dampak | Prioritas |
|---|---|---|
| Baseline requirement belum tunggal | Kontradiksi guest, buffer, laporan, status | P0 |
| Guest checkout tidak terlihat di FR/AC | Fitur terkode tidak terlacak; dokumen akademik salah | P0 |
| RPT-03 role/format export tidak konsisten | Salah akses/salah janji deliverable | P0 |
| Event list/context/DFD belum ada | Batas sistem dan integrasi tidak terdokumentasi | P1 |
| AC compound/duplikat/salah label | Test matrix membengkak/salah uji | P1 |
| NFR tidak masuk dokumen final | Keamanan/performa/aksesibilitas sulit diuji formal | P1 |
| User story tidak ada | Prioritas/nilai pengguna kurang terlihat | P2 |
| Traceability belum ke test/bukti | Sulit menjawab apakah requirement selesai | P1 |

## 6. Rekomendasi

1. Tetapkan PRD v0.3, decision log v0.17, kode, dan spec 14 Desember sebagai satu baseline. Terbitkan `.docx` revisi yang memuat guest checkout, buffer, status laporan, dan CSV saja.
2. Selesaikan 15 temuan audit sebelum menambah FR baru. Beri keputusan eksplisit untuk RPT-03 role dan format export.
3. Pertahankan ID 92 FR; perbaiki FR ambigu; tambahkan FR guest checkout/guest order lookup dengan ID baru setelah FR-093.
4. Buat event-response list, context diagram, dan DFD level 1; gunakan satu notasi konsisten.
5. Pisahkan NFR ke register sendiri meski dokumen dosen fokus FR.
6. Tambah user story per sprint, tautkan ke FR.
7. Normalisasi AC: satu When, satu Then, satu tipe. Perbaiki AC-018b, AC-054b, AC-055a, AC-056a, AC-053b/c. Tambah boundary review, reservasi, upload, auto-selesai, stok.
8. Pertahankan atau ubah UC-26 include secara eksplisit. Jika tetap include, jelaskan notifikasi async dan best effort di use case description.
9. Buat traceability yang bisa diperiksa mesin (Markdown/CSV) dan sinkronkan ke `TRACEABILITY.md`.

## 7. Artefak yang terpengaruh

- `.docx`: FR, AC, constraint, BR, UC, access matrix, state table, ERD, status, export, role RPT-03.
- PRD v0.3: guest FR, metrik, buffer, status laporan.
- `docs/decisions.md`: baseline requirement, RPT-03 role, export, omzet.
- `docs/superpowers/specs/2026-12-14-reviews-reports-design.md`: selaraskan role/format.
- `docs/ai/TRACEABILITY.md`: isi FR sampai test/data/UI/status.
- `docs/ai/GAPS.md`: update guest, buffer, RPT-03.
- Artefak baru: event-response-list, context-diagram, dfd-level-1, nfr-register, user-stories.
- `docs/implementation-plan-fase-1.md`, `project-management/work-plan.md`: sesuaikan status.
