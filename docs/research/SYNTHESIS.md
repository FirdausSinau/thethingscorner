# Sintesis Riset Fase 0-2 - Thethingscorner

**Tanggal:** 15 Desember 2026

**Status:** Draft untuk review client/dosen

**Cakupan:** Discovery, requirement, dan data. Fase 3–9 belum termasuk.

## 1. Ringkasan eksekutif

1. **Fase 0 belum punya artefak discovery formal.** PRD memuat tujuan, 6 metrik, asumsi, dan pertanyaan terbuka, tetapi belum ada catatan wawancara client, stakeholder map, risk register, baseline metrik, dan keputusan prioritas yang diskriminatif.
2. **Dokumen aktif mencatat 88 dari 92 FR sebagai Wajib.** Hampir semua dianggap Must, sehingga sulit memangkas scope saat waktu atau orang terbatas.
3. **Ada empat kontradiksi requirement paling berisiko.** Guest checkout tidak muncul di 92 FR dan ditolak access matrix. Buffer stok belum masuk constraint/BR. Format export masih mencantumkan PDF/Excel. Role RPT-03 bertabrakan antartabel.
4. **Use case, AC, dan pemodelan aliran data perlu dirapikan.** UC-26 Notifikasi di-include meski notifikasi async dan best effort. Ada AC compound, duplikat, dan salah label. Event list, context diagram, dan DFD level 1 belum ada.
5. **Traceability baru menghubungkan FR ke UC/BR/AC/design/data/UI.** Belum ada penghubung ke test dan event. Dari 92 FR: 51 Implemented, 9 Partial, 12 Planned, 18 Missing, 2 Deferred.
6. **Data sudah memakai pola yang benar untuk ledger dan partial unique index.** Namun banyak constraint PostgreSQL hanya aktif di driver pgsql dan tidak diuji SQLite.
7. **Immutability `stock_movements` hanya dijaga model Eloquent.** Belum ada trigger/role database, dan belum ada command rekonsiliasi cache stok terhadap ledger.
8. **Insiden drift schema Neon adalah bukti utama** bahwa `migrate:status` saja tidak cukup. Perlu CI PostgreSQL, schema diff, backup/restore drill, dan expand-migrate-contract.
9. **Rekomendasi inti:** kunci satu baseline requirement, buat event-response list/context/DFD, ganti prioritas ke MoSCoW, definisikan KPI, tambah CI PostgreSQL, dan tambah rekonsiliasi stok.
10. **Lima hal tidak bisa diverifikasi tanpa client:** aturan refund/DP/Custom PO, definisi metrik, data operasional, komitmen legal/provider, dan validasi proses/hak akses.

## 2. Baseline terverifikasi

| Aspek | Kondisi | Implikasi |
|---|---|---|
| Requirement | PRD v0.3, decision log v0.17, `.docx` aktif, spec review/laporan | Empat sumber belum sepenuhnya sinkron |
| Jumlah | 92 FR, 184 AC, 32 constraint, 40 BR, 32 UC | Kuantitas cukup; konsistensi relasi masih masalah |
| Prioritas | 88 Wajib, 4 Pendukung | Tidak diskriminatif |
| Stack | Laravel 13, PHP 8.4, PostgreSQL 18/Neon, Blade, Tailwind 4, Vite | Constraint/perilaku PostgreSQL harus diuji langsung |
| Implementasi | Critical path, guest, ledger, refund, privacy, audit selesai; review/laporan/PO/CSV belum | Dokumen harus mengikuti status ini |
| Data | 35 migration, 30 tabel, buffer 0 | Data dictionary/ERD perlu sinkron |
| Test | SQLite in-memory, 330 test/1212 assertion | Perilaku khusus PostgreSQL tidak tertangkap |
| Insiden | Schema Neon tertinggal meski migrations mencatat batch 6 | Perlu preflight/postflight/schema diff |
| Data uji | Order 7 total 999999999 | Bersihkan sebelum UAT/laporan |

## 3. Sepuluh keputusan riset

| Kode | Keputusan | Dasar | Konsekuensi |
|---|---|---|---|
| K-01 | Kunci satu baseline requirement dan selesaikan kontradiksi sebelum menulis kode/dokumen baru | ISO 29148, SWEBOK, audit `.docx` | Satu versi PRD, `.docx`, decision log, traceability yang sinkron |
| K-02 | Ganti `Wajib/Pendukung` dengan MoSCoW berbasis effort | MoSCoW Agile Business Consortium | 88 Wajib tidak bisa dipertahankan; hitung effort dan batasi Must sekitar 60% |
| K-03 | Setiap metrik PRD wajib punya definisi, baseline, sumber data, dan pemilik | HEART, Goals-Signals-Metrics, Wiegers | Buat KPI contract; tambah event `checkout_started` |
| K-04 | Jalankan discovery dengan catatan wawancara, shadowing, risk register, decision rights | IIBA, ISO 31000, Scrum Guide | Client/admin jadi sumber dan pemberi keputusan, bukan penerima dokumen |
| K-05 | Pisahkan FR, NFR, constraint, BR, transition requirement, user story | BABOK, NASA, Wiegers | FR atomik; NFR tidak hilang meski dokumen fokus FR |
| K-06 | Lengkapi event-response list, context diagram, DFD level 1, traceability sampai test | Yourdon, BABOK DFD, Sommerville | Batas sistem dan aliran ke Midtrans/Biteship/scheduler/CSV jelas |
| K-07 | Perlakukan PostgreSQL sebagai penjaga aturan dan uji constraint di PostgreSQL | PostgreSQL docs, insiden Neon | CI PostgreSQL wajib; CHECK/UNIQUE/partial index/FK diuji langsung |
| K-08 | Tetapkan konvensi uang, waktu, enum, JSON, polimorfik, cache | PostgreSQL datetime/money, Karwin, Fowler | Uang bigint rupiah; waktu UTC/WIB eksplisit; JSON hanya payload; cache punya rekonsiliasi |
| K-09 | Perlakukan `stock_movements` sebagai ledger audit yang dilindungi dan direkonsiliasi | Fowler Audit Log, OWASP, PostgreSQL locking, Kleppmann | Kontrol DB/role, snapshot aktor, command reconcile, test konkurensi |
| K-10 | Pakai expand-migrate-contract dan preflight/postflight schema aktual | Fowler Parallel Change/Evolutionary DB, PostgreSQL DDL, insiden Neon | Migration table bukan bukti tunggal; backup/restore/schema diff/backfill dry-run jadi standar |

## 4. Lima hal yang belum bisa diverifikasi tanpa client

| # | Hal | Mengapa | Bukti/pertanyaan | Dampak |
|---|---|---|---|---|
| 1 | Aturan refund, retur, DP, Custom PO | Decision log masih Assumption/TBD; D-08 vs D-18; T&C belum final | DP berapa; batas waktu refund; bukti; ongkir retur; batal PO setelah produksi; refund produk custom | Salah hitung DP/refund/stok/sengketa |
| 2 | Definisi dan baseline metrik | PRD hanya target tanpa formula/baseline | Untuk 6 metrik: angka saat ini, cara hitung, periode, sumber, target, pemilik; definisi omzet | Laporan/UAT beda definisi; manfaat tidak terbukti |
| 3 | Data dan aturan operasional | D-19/D-20/D-38 asumsi/TBD; buffer 0; CSV belum ada | Gudang/area ID; kurir; tarif flat; buffer; frekuensi opname; threshold; contoh CSV; rekening; jam kerja | Ongkir/buffer/import/peringatan/KPI salah |
| 4 | Komitmen legal, privasi, provider | Privacy draft; akun Midtrans/Biteship belum siap | Privacy final, T&C, retensi, DPO, breach, SLA data; KYC/sandbox/rekening; domain/hosting | Tidak layak rilis legal atau tidak bisa bayar/kirim |
| 5 | Validasi proses, hak akses, scope | Tidak ada wawancara/shadowing/UAT; RPT-03 bentrok; RPT-03/04 ditunda | Siapa lihat/export laporan PO; apakah Admin Biasa boleh laporan penjualan; alur kerja admin; apakah penundaan diterima; siapa sign-off UAT | Fitur tidak dipakai; akses salah; UAT gagal |

## 5. Rekomendasi urutan kerja

1. Tetapkan baseline requirement dan perbaiki kontradiksi guest checkout, buffer, RPT-03, export PDF/CSV, dan state `DIPENDING`.
2. Buat KPI contract, risk register, stakeholder map, dan interview notes.
3. Buat event-response list, context diagram, DFD level 1, dan traceability ke test.
4. Tambah CI PostgreSQL, `CHECK (stock >= stock_reserved)`, `stock:reconcile`, dan runbook migrasi.
5. Bersihkan order 7 dan data uji tidak wajar.
6. Lanjut implementasi review dan laporan yang sudah punya plan.
7. Lanjut Custom PO dan CSV Shopee setelah aturan client dikunci.
8. UAT staging dan deploy dengan backup/restore drill.

## 6. Keterbatasan

- Riset ini belum menggantikan wawancara client, UAT, atau keputusan resmi project.
- Angka test/status mengikuti dokumen per 14–15 Desember 2026, bukan eksekusi ulang.
- Standar ISO dan buku berbayar diverifikasi pada bagian publik. Klaim normatif tingkat pasal harus dicek ke salinan resmi sebelum dipakai di laporan akademik final.
- Fase 3–9 belum diriset pada batch ini.
