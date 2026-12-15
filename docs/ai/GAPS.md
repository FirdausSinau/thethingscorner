# Gaps - Thethingscorner

**Status:** draft awal, 15 Desember 2026

**Sumber:** FR/AC di `Dokumen Requirement & Design Final - The Things Corner.docx`, kode, route, test, dan roadmap 10 fase.

Dokumen ini mencatat hal yang belum ada atau belum lengkap. Detail per FR ada di `TRACEABILITY.md`.

## 0. Temuan terverifikasi 15 Desember 2026

- Guest checkout tidak ada di 92 FR dan ditolak access matrix, padahal PRD, D-40, dan kode mengizinkan.
- 88 dari 92 FR berlabel `Wajib`; prioritas belum diskriminatif.
- Buffer stok belum masuk constraint/BR, padahal kode memakai `stock - stock_reserved - stock_buffer`.
- RPT-03 punya role bertabrakan: Admin Biasa/Master vs Admin Master.
- RPT-01/RPT-05 mencantumkan PDF/Excel, sedangkan decision log dan spec memakai CSV.
- Tabel state `.docx` masih mengizinkan pembeli membatalkan `DIPENDING`, bertentangan dengan D-49.
- UC-26 Notifikasi memakai `<<include>>`; secara UML notifikasi async lebih tepat asosiasi/catatan. Keputusan user tetap include sampai ada perubahan eksplisit.
- FR-076 tidak ada di dokumen; hitungan FR unik yang benar adalah 92, bukan 93.
- QRIS default 30 detik, bukan 30 menit; test mengunci 30 detik.
- Shipment LOST belum dieskalasi ke Admin Master.
- FR-078 punya kode update tetapi belum punya test update sukses.
- Banyak CHECK PostgreSQL hanya aktif di driver pgsql; test SQLite tidak menguji.
- `stock_movements` append-only hanya di model; belum ada trigger/role dan belum ada command `stock:reconcile`.
- Timezone belum memakai konvensi UTC/timestamptz yang eksplisit.
- Belum ada CI PostgreSQL dan restore drill.

## 1. Gap fitur

| Gap | FR terkait | Status | Catatan |
|---|---|---|---|
| Custom PO | FR-042..FR-052 | Missing | Belum ada tabel, service, route, UI, atau test |
| Import/export CSV Shopee | FR-063..FR-066, FR-088 | Missing | Menunggu format dataset client |
| Review produk | FR-053..FR-057 | Planned | Design dan plan sudah ada, belum ada kode |
| Laporan penjualan | FR-067, FR-072, FR-089, FR-090 | Planned | Plan sudah ada |
| Laporan kartu stok | FR-068, FR-072, FR-089, FR-090 | Planned | Plan sudah ada |
| Laporan statistik pengguna | FR-071, FR-072, FR-089, FR-090 | Planned | Plan sudah ada |
| Laporan PO | FR-069, FR-072, FR-089, FR-090 | Deferred | Menunggu Custom PO |
| Rekonsiliasi Shopee | FR-070, FR-072, FR-089, FR-090 | Deferred | Menunggu CSV Shopee |
| Statistik pengunjung/visitor tracking | Tidak ada FR | Out of scope | Dokumen menyatakan statistik pengguna tanpa visitor tracking |
| Provider asli Midtrans/Biteship | FR-020..FR-026, FR-028..FR-035 | Partial | Adapter ada, credential dan sandbox belum |
| Xendit fallback | Tidak ada FR eksplisit | Deferred | Menunggu keputusan client |
| UAT staging dan deploy | FR semua | Missing | Belum dijalankan |

## 2. Gap requirement dan dokumentasi

- FR-076 tidak ada di daftar FR dokumen aktif; perlu dicek apakah sengaja dihapus atau nomor terlewat.
- User menyebut FR-13 (Custom PO) dan FR-18 (CSV Shopee), tetapi di dokumen aktif:
  - FR-013 = validasi checkout.
  - FR-018 = reservasi stok.
  - Custom PO = FR-042..FR-052.
  - CSV Shopee = FR-063..FR-066 dan FR-088.
  Perlu crosswalk ID lama/baru.
- Sebagian FR punya mapping tabel kosong (`FR-078`, `FR-085`); perlu dilengkapi di traceability.
- Sebagian AC belum punya test yang eksplisit.
- Definisi omzet bruto/neto belum final.
- Format CSV Shopee belum final.
- T&C refund, privacy policy final, retensi, dan DPO belum final.

## 3. Gap engineering dari roadmap 10 fase

| Fase | Gap |
|---|---|
| 0 Discovery | Interview client, MoSCoW, risk log, KPI belum terdokumentasi rapi |
| 1 Requirement | PRD dan FR ada, tetapi event list/context diagram/DFD dan traceability end-to-end belum lengkap |
| 2 Data | Data dictionary, normalisasi formal, state machine, dan strategi migrasi belum satu tempat |
| 3 Sistem | API contract, ADR, desain retry/queue/scheduler, environment strategy belum lengkap |
| 4 UX/UI | User flow/IA, design system, page states, microcopy, dan WCAG audit belum formal |
| 5 Backend | Clean code audit, SQL optimization, error/logging, dan integration hardening belum menyeluruh |
| 6 Frontend | Performance budget, Core Web Vitals, SEO dasar, dan Alpine pattern belum terdokumentasi |
| 7 Security | IDOR audit, secret management, dependency audit, dan file upload review belum formal |
| 8 Testing | Test pyramid, PostgreSQL CI, concurrency test, static analysis, UAT/bug triage belum lengkap |
| 9 Release | CI/CD, production config, backup/restore drill, monitoring, runbook, go-live checklist belum ada |

## 4. Gap skill agent

Sesuai keputusan user, gap ini **didokumentasikan sebagai checklist riset dulu**, belum dibuat menjadi skill baru.

Belum ada skill agent khusus untuk:

- interview client, MoSCoW, risk log, KPI;
- PRD, user story/AC, event list/context diagram/DFD;
- traceability matrix;
- ERD/normalisasi, data dictionary, constraint DB, state machine, ledger/audit, strategi migrasi;
- layering, API contract, ADR, desain integrasi, job/queue/scheduler, environment strategy;
- user flow/IA, wireframe/design system, form/checkout, page states, WCAG, microcopy;
- clean code, validasi/otorisasi, transaksi/locking, SQL optimization, error/logging, integrasi pihak ketiga;
- HTML/CSS, Tailwind architecture, Alpine, performa, SEO;
- OWASP, IDOR, secret management, rate limit/header, upload aman, privacy, dependency audit;
- test pyramid, production DB test, concurrency test, factory, static analysis, UAT/bug triage;
- Git workflow, CI/CD, production config, deploy/hosting, backup/restore, monitoring, runbook, go-live.

Sebagian sudah tercakup sebagian oleh skill yang ada. Detailnya akan masuk `SKILL_CATALOG.md`.

## 5. Gap riset

Riset yang belum dalam:

- UU PDP 27/2022 dan PP 33/2026 secara mendalam.
- WCAG 2.2 dan WAI-ARIA Authoring Practices.
- OWASP ASVS dan Cheat Sheets yang relevan.
- PostgreSQL locking, indexing, dan query planning.
- Core Web Vitals dan performance budget.
- CI/CD dan deployment Laravel di VPS.
- Backup/restore dan disaster recovery.
- Monitoring, alerting, dan runbook.
- UAT dan bug triage.

## 6. Prioritas

1. Traceability FR yang akurat.
2. Review dan laporan (sudah punya plan).
3. Custom PO.
4. CSV Shopee.
5. Security/testing/release hardening.
6. UAT dan deploy.
