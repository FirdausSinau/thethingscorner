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
- 184 baris FR di dokumen requirement; 93 FR unik (FR-001..FR-093, FR-076 tidak ada).
- Route, controller, service, migration, model, test, dan view di repo.

Temuan awal:

1. **FR-013 dan FR-018 bukan Custom PO/CSV Shopee.**
   - FR-013 = validasi checkout.
   - FR-018 = reservasi stok.
   - Custom PO = FR-042..FR-052.
   - CSV Shopee = FR-063..FR-066 dan FR-088.
   Perlu crosswalk ID di traceability.
2. **FR-076 tidak ada.** Perlu dicek apakah sengaja dihapus atau nomor terlewat.
3. **Skill agent lebih kuat untuk proses, Laravel, security, UI, dan testing.** Gap besar ada di discovery, requirement artifacts, data dictionary, state machine, ADR, API contract, CI/CD, monitoring, dan go-live.
4. **Traceability belum lengkap.** Banyak FR punya kode/test, tetapi belum ada matrix yang menyatukan FR/AC/UC/data/route/test/status.
5. **Review dan laporan sudah punya design/plan**, tetapi belum ada kode.

Pekerjaan paralel:

- Inventaris 36 skill (L2) -> draft katalog.
- Traceability FR-001..FR-093 -> draft matrix.
- Deep dive fase 0-2 -> draft riset discovery/requirement/data.

Berikutnya:

- Integrasikan draft ke `docs/ai/SKILL_CATALOG.md`, `docs/ai/TRACEABILITY.md`, dan `docs/research/00-02`.
- Review hasil dengan user.
- Deep dive fase 3-5 dan 6-9.
- Finalisasi operating guide dan laporan akademik.
