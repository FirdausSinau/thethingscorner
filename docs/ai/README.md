# AI Operating System - Thethingscorner

Folder ini adalah peta kerja untuk manusia dan AI di project Thethingscorner. Tujuannya bukan mengganti dokumen requirement, kode, atau skill. Tujuannya memastikan setiap task dimulai dari konteks yang benar.

## Dua audiens

1. **AI dan developer** yang mengerjakan task: mulai dari `OPERATING_GUIDE.md`.
2. **Laporan akademik**: mulai dari `docs/research/README.md` dan file per fase.

## Dokumen

| File | Fungsi | Dibaca kapan |
|---|---|---|
| `AGENTS.md` (root repo) | Instruksi wajib untuk agen | Sebelum semua task |
| `OPERATING_GUIDE.md` | Task router, pre-flight, definition of done | Sebelum semua task |
| `PROJECT_STATE.md` | Fase, status, blocker, next step | Sebelum semua task |
| `SKILL_CATALOG.md` | 36 skill agent, use/avoid, fase | Saat memilih skill |
| `TRACEABILITY.md` | FR/AC/UC/data/route/test/status | Saat mengubah fitur atau audit gap |
| `GAPS.md` | Gap fitur, skill, riset | Saat merencanakan pekerjaan |
| `RESEARCH_LOG.md` | Log riset per tanggal | Saat menambah riset |
| `../research/README.md` | Metode riset, depth, phase index | Saat deep dive |
| `../research/SYNTHESIS.md` | Ringkasan, 10 keputusan, 5 hal menunggu client | Saat review hasil riset |
| `../research/SOURCES.md` | Artefak project, standar, buku, paper | Saat menulis laporan akademik |
| `../research/00-discovery.md` ... `09-release.md` | Riset per fase | Sesuai fase task |

## Urutan membaca

Untuk task biasa:

1. `AGENTS.md`
2. `OPERATING_GUIDE.md`
3. `PROJECT_STATE.md`
4. `SKILL_CATALOG.md` untuk memilih skill
5. `TRACEABILITY.md` untuk fitur yang disentuh
6. `docs/research/` untuk fase terkait
7. `docs/decisions.md` untuk keputusan yang sudah ada

Untuk laporan akademik:

1. `../research/README.md`
2. File fase 0-9
3. `TRACEABILITY.md`
4. `../decisions.md`
5. `GAPS.md`

## Aturan penting

- Instruksi user terbaru selalu menang.
- Kode dan test yang ada adalah bukti utama.
- Dokumen ini tidak boleh mengklaim sesuatu sudah selesai tanpa bukti.
- Skill harus dibaca `SKILL.md`-nya sebelum dipakai.
- Riset harus punya sumber, depth, dan confidence.
- Gap tidak boleh disembunyikan. Kalau belum ada, tulis `Missing` atau `Planned`.

## Status sistem dokumen

- `AGENTS.md`: dibuat 15 Desember 2026.
- `OPERATING_GUIDE.md`: dibuat 15 Desember 2026.
- `SKILL_CATALOG.md`: selesai 15 Desember 2026 (L2, 36 skill).
- `TRACEABILITY.md`: selesai 15 Desember 2026 (92 FR).
- `docs/research/00-02`: selesai 15 Desember 2026.
- `docs/research/SYNTHESIS.md` dan `SOURCES.md`: selesai 15 Desember 2026.
- `docs/research/03-09`: menunggu batch berikutnya.
