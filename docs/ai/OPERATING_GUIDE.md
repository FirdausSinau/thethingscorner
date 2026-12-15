# Operating Guide - Thethingscorner

Panduan ini dipakai sebelum setiap task. Tujuannya membuat skill dan riset dipilih berdasarkan jenis pekerjaan, bukan diingat manual.

## 1. Klasifikasi task

Tentukan fase dan jenis task:

| Fase | Nama | Output utama | Gate |
|---|---|---|---|
| 0 | Discovery | Catatan wawancara, MoSCoW, risk log, KPI | Masalah dan scope disepakati |
| 1 | Requirement | PRD, user story, AC, event list/context diagram/DFD, traceability | FR/AC bisa diuji dan ditelusuri |
| 2 | Data | ERD, normalisasi, data dictionary, constraint, state machine, ledger, migrasi | Schema review |
| 3 | Sistem | Layering, API contract, ADR, integrasi, job/queue, environment | Architecture review |
| 4 | UX/UI | User flow, IA, wireframe, design system, form/checkout, page states, WCAG, microcopy | Usability review |
| 5 | Backend | Clean code, validasi, otorisasi, transaksi/locking, SQL, error/logging, integrasi | Test dan code review |
| 6 | Frontend | HTML/CSS, Tailwind, Alpine, performa, SEO dasar | Build dan accessibility check |
| 7 | Security | OWASP, IDOR, secret, rate limit/header, upload, privacy, dependency audit | Security checklist |
| 8 | Testing/QA | Test pyramid, production DB test, concurrency, factory, static analysis, UAT | Bukti test |
| 9 | Release | Git workflow, CI/CD, production config, deploy, backup, monitoring, runbook, go-live | Go-live checklist |

Jenis task yang sering muncul:

- Fitur baru
- Perubahan perilaku
- Bug
- Refactor/clean code
- Audit keamanan
- Perubahan UI
- Perubahan schema/data
- Review
- Riset
- Dokumentasi
- Release/deploy

## 2. Task router

| Task | Skill utama | Skill pendukung | Riset |
|---|---|---|---|
| Discovery, scope, ide | `brainstorming` | `grilling` | `00-discovery.md` |
| Requirement/PRD/plan | `writing-plans` | `brainstorming` | `01-requirements.md` |
| ERD, tabel, constraint | `database-schema-designer` | `laravel-best-practices` | `02-data.md` |
| Arsitektur, service, ADR | `laravel-best-practices` | `writing-plans` | `03-system.md` |
| UI/UX, halaman, komponen | `impeccable` atau `frontend-design` | `web-design-guidelines`, `baseline-ui` | `04-ux-ui.md` |
| Backend, controller, service | `laravel-best-practices` | `test-driven-development` | `05-backend.md` |
| Frontend, Blade, CSS | `web-design-guidelines` | `impeccable` | `06-frontend.md` |
| Auth, payment, upload, webhook | `laravel-owasp-security` | `security-best-practices` (bila relevan) | `07-security.md` |
| Test, bug, regresi | `test-driven-development` | `systematic-debugging` | `08-testing.md` |
| Review kode | `code-review` | `requesting-code-review`, `receiving-code-review` | Fase terkait |
| Selesai/merge | `verification-before-completion` | `finishing-a-development-branch` | `09-release.md` |
| Handoff/compact | `handoff` | `diagnosing-superpowers` | `09-release.md` |
| Riset kodebase | `graphify` | `browser-use` | Fase terkait |
| Clean code | `ponytail` (bila ingin minimal) | `code-review` | `05-backend.md` |

Kalau task cocok dengan lebih dari satu skill, pilih satu skill utama dan maksimal dua pendukung. Jangan memakai semua skill sekaligus.

## 3. Pre-flight

Sebelum menulis kode atau dokumen:

1. Baca `docs/ai/PROJECT_STATE.md`.
2. Cari FR/AC terkait di `docs/ai/TRACEABILITY.md`.
3. Baca `docs/decisions.md` untuk keputusan yang sudah ada.
4. Baca `SKILL.md` skill utama dan pendukung.
5. Baca file riset fase terkait.
6. Cek kode, route, migration, test, dan view yang sudah ada.
7. Tulis rencana singkat: file yang disentuh, test yang akan dibuat, risiko.
8. Sebutkan skill dan research ID yang dipakai.

Kalau tidak ada skill yang cocok, tulis alasannya dan pakai riset/engineering practice. Jangan memaksakan skill.

## 4. Post-flight

Setelah task:

1. Jalankan `php artisan test` atau test yang relevan.
2. Jalankan `vendor\bin\pint --dirty`.
3. Jalankan `npm run build` bila Blade/CSS/JS berubah.
4. Cek authorization, validasi, dan data sensitif.
5. Hapus kode/import/file yang terbukti tidak dipakai.
6. Update `docs/ai/TRACEABILITY.md` untuk FR yang berubah.
7. Update `docs/ai/PROJECT_STATE.md`.
8. Update `docs/ai/RESEARCH_LOG.md` bila ada temuan baru.
9. Catat keputusan baru di `docs/decisions.md`.
10. Commit dengan pesan yang menyebut fitur/perbaikan.

## 5. Definition of done

Sebuah task selesai hanya jika:

- Perilaku sesuai requirement dan AC.
- Test baru ada dan lulus, atau alasan tidak ada test dicatat.
- Authorization dan validasi di server.
- Tidak ada secret atau data client di repo.
- Tidak ada import/method/route/view mati di area yang disentuh.
- Dokumen traceability/state diperbarui.
- Bukti perintah dan hasilnya dicatat.

## 6. Aturan memilih skill

- Skill utama harus punya trigger yang cocok dengan task.
- Baca `SKILL.md` sebelum dipakai. Jangan hanya membaca deskripsi.
- Skill yang tidak relevan tidak dipakai hanya karena namanya bagus.
- Skill yang berbahaya untuk konteks ini (misalnya style mode) tidak dipakai.
- Skill tidak boleh mengalahkan instruksi user atau fakta di kode/test.
- Kalau skill menyarankan hal yang bertentangan dengan project, catat dan pilih project.

## 7. Research ID dan sitasi

Setiap catatan riset memakai ID:

`R-<fase>-<nomor>` contoh `R-02-03`.

Setiap task yang memakai riset menulis ID-nya di rencana atau commit body. Contoh:

`Riset: R-02-03 (constraint DB), R-07-01 (OWASP upload).`

Setiap catatan riset wajib punya:

- pertanyaan;
- sumber;
- temuan;
- penerapan;
- gap;
- depth (L1/L2/L3/L4);
- confidence (low/medium/high).

## 8. Konflik dan ketidakpastian

- Kalau requirement dan kode berbeda, tulis di `GAPS.md`.
- Kalau data client belum ada, tandai `Assumption` atau `TBD`.
- Kalau riset hanya secondary, tandai.
- Kalau test dan dokumen berbeda, test yang menang untuk perilaku aktual, lalu perbaiki dokumen.

## 9. Dokumentasi yang diperbarui

| Kejadian | File |
|---|---|
| Fitur/FR berubah | `TRACEABILITY.md`, `PROJECT_STATE.md` |
| Keputusan bisnis/arsitektur | `docs/decisions.md` |
| Riset baru | `docs/research/<fase>.md`, `RESEARCH_LOG.md` |
| Skill baru/dihapus | `SKILL_CATALOG.md` |
| Gap baru | `GAPS.md` |
| Handoff | `Handoff Document/context-handoff.md` |
