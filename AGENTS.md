# AGENTS.md - Thethingscorner

Dokumen ini wajib dibaca agen sebelum mengerjakan task apa pun di repo ini.

## Langkah wajib sebelum task

1. Baca `docs/ai/OPERATING_GUIDE.md`.
2. Baca `docs/ai/PROJECT_STATE.md`.
3. Klasifikasikan task ke fase 0-9.
4. Pilih skill dari task router, lalu baca `SKILL.md` yang relevan sebelum dipakai.
5. Baca research ID yang relevan di `docs/research/`.
6. Cek `docs/decisions.md`, kode, route, migration, dan test yang sudah ada.
7. Baru susun rencana kerja.

## Urutan sumber kebenaran

1. Instruksi user terbaru.
2. Kode, test, migration, dan route yang ada.
3. `docs/decisions.md`.
4. `docs/ai/TRACEABILITY.md` dan `docs/ai/PROJECT_STATE.md`.
5. `docs/research/` dan `docs/ai/SKILL_CATALOG.md`.
6. Saran skill.

Kalau dokumen bertentangan dengan kode atau instruksi user, kode/instruksi user menang. Catat perbedaannya.

## Aturan memakai skill

- Jangan mengklaim skill dipakai kalau `SKILL.md` belum dibaca.
- Jangan memaksakan skill kalau konteksnya tidak cocok. Catat alasan tidak memakainya.
- Skill adalah panduan, bukan pengganti pertimbangan teknis dan test.
- Untuk fitur atau perubahan perilaku: `brainstorming` -> `writing-plans` -> `test-driven-development`.
- Untuk bug: `systematic-debugging` -> `test-driven-development`.
- Untuk security: `laravel-owasp-security` -> `verification-before-completion`.
- Untuk UI: `impeccable` atau `frontend-design` -> `web-design-guidelines`.
- Untuk review: `code-review` -> `requesting-code-review` atau `receiving-code-review`.
- Untuk selesai: `verification-before-completion`.

## Aturan riset

- Riset harus punya pertanyaan, sumber, temuan, penerapan project, gap, depth, dan confidence.
- Jangan mengarang kutipan. Kalau hanya membaca ringkasan, tandai `secondary`.
- Setiap keputusan arsitektur atau bisnis harus punya alasan dan, bila perlu, masuk `docs/decisions.md`.
- Jangan menyalin seluruh isi skill atau buku ke dokumen. Ringkas dan tautkan sumbernya.

## Setelah task

1. Jalankan test, Pint, dan build bila relevan.
2. Update `docs/ai/TRACEABILITY.md` untuk FR yang berubah.
3. Update `docs/ai/PROJECT_STATE.md`.
4. Update `docs/ai/RESEARCH_LOG.md` bila ada temuan baru.
5. Catat keputusan baru di `docs/decisions.md`.
6. Jangan klaim selesai tanpa bukti perintah dan hasilnya.

## Larangan

- Jangan commit `.env`, key asli, data client, `vendor`, atau `node_modules`.
- Jangan menjalankan migrasi destruktif ke Neon tanpa backup dan persetujuan.
- Jangan mengubah file client di `project-management/client-docs/` tanpa izin.
- Jangan menghapus kode yang belum terbukti tidak dipakai.
