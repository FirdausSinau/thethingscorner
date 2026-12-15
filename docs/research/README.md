# Research - Thethingscorner

Folder ini menyimpan riset yang menjadi dasar requirement, desain, implementasi, dan keputusan project Thethingscorner.

## Tujuan

- Menjelaskan **mengapa** sebuah keputusan diambil, bukan hanya **apa** yang dibuat.
- Menautkan sumber riset ke FR, AC, use case, ERD, route, test, dan keputusan.
- Menjadi bahan laporan akademik dan referensi kerja AI.
- Menandai bagian yang masih asumsi, secondary, atau belum diverifikasi.

## Pertanyaan riset utama

1. Bagaimana menulis requirement yang atomic, unambiguous, verifiable, dan traceable?
2. Bagaimana memodelkan use case, state, dan data untuk toko D2C satu brand?
3. Bagaimana merancang stok, pembayaran, pengiriman, refund, dan audit yang aman?
4. Bagaimana membuat UI checkout dan admin yang usable, accessible, dan konsisten?
5. Bagaimana mengamankan webhook, upload, akses data, dan data pribadi?
6. Bagaimana menguji sistem dengan SQLite, PostgreSQL, dan kondisi konkurensi?
7. Bagaimana merilis dan mengoperasikan aplikasi dengan aman?

## Struktur fase

| Fase | File | Status | Fokus |
|---|---|---|---|
| 0 | `00-discovery.md` | Selesai (draft) | Interview client, MoSCoW, risk, KPI |
| 1 | `01-requirements.md` | Selesai (draft) | PRD, user story, AC, DFD, traceability |
| 2 | `02-data.md` | Selesai (draft) | ERD, normalisasi, dictionary, constraint, state, ledger, migrasi |
| 3 | `03-system.md` | Planned | Layering, API contract, ADR, integrasi, job, environment |
| 4 | `04-ux-ui.md` | Planned | Flow, IA, wireframe, design system, form, state, WCAG, microcopy |
| 5 | `05-backend.md` | Planned | Clean code, auth, locking, SQL, logging, integrasi |
| 6 | `06-frontend.md` | Planned | HTML/CSS, Tailwind, Alpine, performa, SEO |
| 7 | `07-security.md` | Planned | OWASP, IDOR, secret, header, upload, privacy, dependency |
| 8 | `08-testing.md` | Planned | Test pyramid, PostgreSQL, concurrency, factory, static analysis, UAT |
| 9 | `09-release.md` | Planned | Git, CI/CD, deploy, backup, monitoring, runbook, go-live |

Dokumen pendukung:

- `SYNTHESIS.md`: ringkasan eksekutif, 10 keputusan riset, 5 hal yang menunggu client.
- `SOURCES.md`: artefak project, standar, buku, paper, dan catatan depth.

## Level kedalaman

| Level | Arti | Bukti |
|---|---|---|
| L1 | Inventaris | Nama, deskripsi, sumber, fase |
| L2 | Ringkasan terapan | SKILL.md atau sumber dibaca; prinsip, use/avoid, penerapan |
| L3 | Deep dive | Sumber utama atau bab relevan; trade-off, contoh, batasan |
| L4 | Terverifikasi | Dipakai di kode/dokumen; ada test, commit, atau bukti operasional |

Tidak semua topik harus L3. Skill yang tidak relevan cukup L2. Sumber buku yang tidak tersedia penuh ditandai `secondary`.

## Confidence

- `high`: sumber primer dibaca, cocok dengan kode/test.
- `medium`: sumber resmi/ringkasan, sebagian belum diverifikasi di project.
- `low`: asumsi, ringkasan sekunder, atau menunggu client.

## Format tiap catatan riset

Setiap catatan minimal berisi:

1. **Pertanyaan riset**
2. **Sumber**
3. **Temuan**
4. **Penerapan di project**
5. **Gap/risiko**
6. **Rekomendasi**
7. **Depth dan confidence**
8. **Artifact yang terpengaruh** (FR/AC/UC/ERD/route/test/decision)

## ID riset

Format: `R-<fase>-<nomor>`.

Contoh:

- `R-01-03`: ISO 29148 dan penulisan FR atomic.
- `R-02-04`: constraint database dan partial index.
- `R-07-02`: OWASP webhook security.

Task yang memakai riset menulis ID-nya di plan/commit body.

## Kebijakan sumber

- Utamakan sumber primer: standar, dokumentasi resmi, buku, paper.
- Untuk buku yang tidak tersedia penuh, gunakan bab/ringkasan dan tandai `secondary`.
- Jangan mengarang kutipan atau halaman.
- Cantumkan edisi/tanggal bila ada.
- Bedakan “sumber mengatakan” dan “keputusan project”.

## Cara menambah riset

1. Tulis pertanyaan.
2. Baca sumber.
3. Catat temuan dan batasan.
4. Hubungkan ke FR/AC/UC/desain/test.
5. Tandai depth dan confidence.
6. Update `docs/ai/RESEARCH_LOG.md`.
7. Update `TRACEABILITY.md` bila memengaruhi requirement.

## Status batch

- Batch 1 (15 Desember 2026): **selesai**. Inventaris 36 skill, traceability 92 FR, riset fase 0-2, sintesis, dan daftar sumber.
- Batch 2: deep dive fase 3-5.
- Batch 3: deep dive fase 6-9.
- Batch 4: final review, bibliografi, dan integrasi ke laporan akademik.
