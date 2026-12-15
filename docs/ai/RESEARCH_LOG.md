# Research Log - Thethingscorner

Catatan kronologis riset dan perubahan dokumen.

## 2026-12-15 - Batch 1 dimulai

Konteks:

- Sistem dokumen AI mulai dibangun.
- Tujuan: AI memakai skill dan riset sebelum task, tanpa harus diingatkan.
- Dua audiens: operating manual dan laporan akademik.

Yang diperiksa:

- 36 skill agent di `C:\Users\anand\.agents\skills`.
- `.skill-lock.json` untuk sumber/versi.
- 92 FR unik dan 184 baris AC di dokumen requirement (FR-001..FR-093, FR-076 tidak ada).
- Route, controller, service, migration, model, test, dan view di repo.

Temuan awal:

1. **FR-013 dan FR-018 bukan Custom PO/CSV Shopee.**
   - FR-013 = validasi checkout.
   - FR-018 = reservasi stok.
   - Custom PO = FR-042..FR-052, FR-086, FR-087.
   - CSV Shopee = FR-063..FR-066, FR-088.
2. **FR-076 tidak ada.** Perlu konfirmasi client/dosen.
3. **Skill agent lebih kuat untuk proses, Laravel, security, UI, dan testing.** Gap besar ada di discovery, requirement artifacts, data dictionary, state machine, ADR, API contract, CI/CD, monitoring, dan go-live.
4. **Traceability belum lengkap.** Banyak FR punya kode/test, tetapi belum ada matrix yang menyatukan FR/AC/UC/data/route/test/status.
5. **Review dan laporan sudah punya design/plan**, tetapi belum ada kode.

Pekerjaan paralel:

- Inventaris 36 skill (L2).
- Traceability FR-001..FR-093.
- Deep dive fase 0-2.

## 2026-12-15 - Batch 1 selesai

Hasil:

- `docs/ai/SKILL_CATALOG.md`: 36 skill, 29 tercatat di lock file, 7 tidak. Lima skill UI berorientasi React/landing page; Alpine disebut README tetapi belum ada di `package.json`.
- `docs/ai/TRACEABILITY.md`: 92 FR. Status: 51 Implemented, 9 Partial, 12 Planned, 18 Missing, 2 Deferred.
- `docs/research/00-discovery.md`: discovery, MoSCoW, risk register, KPI contract.
- `docs/research/01-requirements.md`: audit 15 temuan requirement, event list, context/DFD, traceability.
- `docs/research/02-data.md`: constraint, concurrency, state machine, ledger, timezone, migrasi.
- `docs/research/SYNTHESIS.md`: 10 keputusan riset dan 5 hal yang menunggu client.
- `docs/research/SOURCES.md`: artefak project dan 32 sumber.

Temuan yang terverifikasi:

1. **Guest checkout hilang dari FR dan access matrix.** Dokumen menolak guest checkout, padahal PRD, D-40, dan kode mengizinkan.
2. **88 dari 92 FR berlabel Wajib.** Prioritas tidak diskriminatif.
3. **RPT-03 role bertabrakan.** Satu tabel Admin Biasa/Master, tabel lain Admin Master, access matrix mengizinkan Admin Biasa.
4. **Format export bertabrakan.** RPT-01/05 mencantumkan PDF/Excel, sedangkan decision log dan spec memakai CSV.
5. **State table `DIPENDING` bertentangan dengan D-49.** Pembeli tidak boleh membatalkan `DIPENDING`.
6. **UC-26 include secara UML bermasalah karena notifikasi async.** Keputusan user tetap include; riset mencatat trade-off.
7. **Buffer stok belum masuk constraint/BR.** Kode memakai buffer; dokumen belum.
8. **Constraint PostgreSQL banyak hanya aktif di driver pgsql.** Test SQLite tidak menguji.
9. **Immutability `stock_movements` hanya di model.** Belum ada trigger/role dan belum ada `stock:reconcile`.
10. **QRIS default 30 detik**, bukan 30 menit; test mengunci 30 detik.
11. **Traceability menemukan 18 FR Missing**, termasuk Custom PO dan CSV Shopee.
12. **FR-078 tanpa test update sukses**, dan beberapa AC belum diuji eksplisit.

Berikutnya:

- Review hasil batch 1 dengan user.
- Deep dive fase 3-5 (sistem, UX/UI, backend).
- Deep dive fase 6-9 (frontend, security, testing, release).
- Finalisasi operating guide, bibliografi, dan laporan akademik.
