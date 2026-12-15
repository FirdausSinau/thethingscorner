# Skill Catalog - Thethingscorner

**Tanggal:** 15 Desember 2026

**Depth:** L2 untuk 36 skill; L3 hanya untuk skill yang dipakai di project

**Sumber:** 36 folder di `C:\Users\anand\.agents\skills`, `SKILL.md`, dan `.skill-lock.json`

**Stack project:** Laravel 13, PHP 8.4, PostgreSQL 18/Neon, Blade, Tailwind CSS 4, Vite. Alpine.js disebut di README, tetapi belum ada di `package.json`; skill yang mengasumsikan Alpine harus diverifikasi dulu.

## Cara memakai katalog ini

1. Baca `AGENTS.md` dan `OPERATING_GUIDE.md`.
2. Tentukan fase dan jenis task.
3. Cari skill di tabel kategori.
4. Baca `SKILL.md` skill tersebut sebelum dipakai.
5. Jangan memakai skill yang tidak cocok hanya karena namanya relevan.
6. Kalau tidak ada skill yang cocok, catat alasannya dan pakai riset/engineering practice.

Katalog ini adalah peta, bukan pengganti `SKILL.md`. Path absolut di bawah hanya berlaku di mesin ini. Untuk repo tim, pakai nama dan sumber skill, bukan path lokal.

## Ringkasan inventaris

- Total skill: **36**.
- Tercatat di `.skill-lock.json`: **29**.
- Tidak tercatat di lock file: **7** (`design-taste-frontend`, `graphify`, `humanizer`, `impeccable`, `laravel-best-practices`, `skill-creator`, `writing-style`).
- Semua 36 `SKILL.md` berhasil dibaca. Tiga file panjang (`graphify`, `humanizer`, `skill-creator`) dibaca bagian inti dan heading-nya, bukan seluruh baris.
- Katalog ini tidak membaca buku; ini inventaris skill.

## Kategori

| Kategori | Jumlah | Skill |
|---|---:|---|
| Perencanaan dan orkestrasi | 10 | brainstorming, grilling, writing-plans, executing-plans, subagent-driven-development, dispatching-parallel-agents, using-superpowers, handoff, find-skills, diagnosing-superpowers |
| UI/UX dan desain | 5 | frontend-design, design-taste-frontend, impeccable, baseline-ui, web-design-guidelines |
| Backend dan data | 3 | laravel-best-practices, database-schema-designer, graphify |
| Kualitas dan testing | 8 | test-driven-development, systematic-debugging, code-review, requesting-code-review, receiving-code-review, verification-before-completion, ponytail, browser-use |
| Keamanan | 2 | laravel-owasp-security, security-best-practices |
| Git dan release | 2 | using-git-worktrees, finishing-a-development-branch |
| Komunikasi dan penulisan | 3 | caveman, humanizer, writing-style |
| Meta dan pembelajaran | 3 | skill-creator, writing-skills, teach |

## Tabel katalog

### Perencanaan dan orkestrasi

| Skill | Sumber | Fase | Kapan dipakai | Kapan jangan dipakai | Catatan project |
|---|---|---|---|---|---|
| brainstorming | obra/superpowers | 0, 1, 3 | Fitur atau slice baru yang kebutuhan/desainnya belum jelas; scope berubah besar | Bug kecil, tugas mekanis, atau spec sudah lengkap dan user minta langsung | Ada hard gate design; cocok dengan `docs/superpowers/specs/` |
| grilling | mattpocock/skills | 0, 1, 3 | Menguji keputusan berisiko: stok, checkout, pembayaran, PO, refund, rekonsiliasi | Eksplorasi opsi yang belum diketahui; bug mendesak; waktu terbatas | Cocok untuk merapikan aturan bisnis yang tersebar di decision log |
| writing-plans | obra/superpowers | 3, 5, 6, 8 | Setelah spec disetujui, sebelum kode untuk fitur multi-langkah | Belum ada spec; pekerjaan satu baris; spike throwaway | Path plan sudah dipakai di repo |
| executing-plans | obra/superpowers | 5, 6, 8, 9 | Plan ada dan eksekusi inline dipilih; harness tanpa subagent | Task saling terkait tanpa plan; butuh review per task; belum ada isolasi | Script pendamping berbasis bash; di Windows perlu penyesuaian |
| subagent-driven-development | obra/superpowers | 5, 6, 8 | Plan panjang dengan task relatif independen; butuh review per task | Task sangat saling bergantung; token ketat; perubahan sepele | Implementer tidak boleh paralel di file yang sama |
| dispatching-parallel-agents | obra/superpowers | 8 | 3+ masalah independen, investigasi read-only, review file terpisah | Masalah saling terkait; agen mengedit file sama; database bersama | Neon dan working tree bersama, jadi aman untuk riset read-only |
| using-superpowers | obra/superpowers | semua | Awal sesi atau saat ragu skill mana yang dipakai | Untuk memanggil banyak skill sekaligus; tugas mekanis | Retorika “1% chance” bisa over-trigger; pilih skill paling sedikit yang cukup |
| handoff | mattpocock/skills | semua, terutama 3 dan 9 | Akhir sesi, ganti agen, atau konteks penuh | Dokumentasi permanen; ringkasan memuat secret/PII | `.env` memuat kredensial; jangan pernah disalin ke handoff |
| find-skills | vercel-labs/skills | 0, 3 | Butuh kemampuan yang belum ada di 36 skill | Memasang skill tanpa persetujuan; sumber tak terpercaya | Memasang skill global; review source dan isi dulu |
| diagnosing-superpowers | obra/superpowers | di luar roadmap | Forensik sesi superpowers yang bermasalah | Debugging aplikasi, review kode, analisis kebutuhan | Transkrip bisa memuat secret/PII; butuh izin |

### UI/UX dan desain

| Skill | Sumber | Fase | Kapan dipakai | Kapan jangan dipakai | Catatan project |
|---|---|---|---|---|---|
| frontend-design | anthropics/skills | 4, 6 | Arah visual baru yang punya karakter; storefront/kampanye | Perbaikan komponen rutin; backend; redesign tanpa izin | Gunakan `docs/design-system.md` sebagai acuan |
| design-taste-frontend | Tidak tercatat di lock | 4 terbatas | Landing page marketing dari nol, siap menjalankan kit Node 22 + Chrome | Aplikasi transaksional Blade; design system sudah ada; tanpa Node/Chrome | Tidak cocok sebagai alur utama; jangan jalankan tanpa izin |
| impeccable | Tidak tercatat di lock | 4, 6, 8 | Review UX, audit aksesibilitas/responsif, polish, DESIGN.md | Backend-only; redesign besar tanpa izin; tidak siap hook/binary | Ada `docs/design-system.md` dan `docs/wireframes.md`; hindari sistem desain kedua |
| baseline-ui | ibelick/ui-skills | 4, 6 | Polish cepat halaman Blade/Tailwind yang sudah ada | Resep stack React/Radix/motion; menimpa token design system | Ambil aturan netral stack, abaikan aturan React |
| web-design-guidelines | vercel-labs/agent-skills | 4, 6, 8 | Audit aksesibilitas/UX pada file Blade/CSS/JS | Offline; pengganti QA manual/test fungsional | Perlu fetch pedoman eksternal; verifikasi temuan sebelum ubah kode |

### Backend dan data

| Skill | Sumber | Fase | Kapan dipakai | Kapan jangan dipakai | Catatan project |
|---|---|---|---|---|---|
| laravel-best-practices | Tidak tercatat di lock | 2, 3, 5, 7, 8 | Setiap menulis/review/refactor Laravel: controller, model, migration, request, policy, query, Blade | Mengubah arsitektur tanpa baca rule; stack non-Laravel | Paling relevan; baca rule yang dipetakan sebelum edit |
| database-schema-designer | softaworks/agent-toolkit | 2, 5, 8 | Tabel baru, audit constraint/index, ERD | Menyalin DDL MySQL; mengubah schema Neon tanpa backup | Terjemahkan ke migration Laravel/PostgreSQL; ikuti database-rules |
| graphify | Tidak tercatat di lock | 0, 2, 3 | Repo besar, pertanyaan lintas file, knowledge graph | Repo kecil yang sudah terdokumentasi; tidak boleh install Python; data sensitif | Butuh `graphifyy`, output `graphify-out/`; nilai tambah terbatas di repo ini |

### Kualitas dan testing

| Skill | Sumber | Fase | Kapan dipakai | Kapan jangan dipakai | Catatan project |
|---|---|---|---|---|---|
| test-driven-development | obra/superpowers | 5, 6, 8 | Fitur, bugfix, refactor, perubahan perilaku yang bisa diuji | Prototipe throwaway; generated code; UI/copy tanpa jalur test | Pakai PHPUnit feature/unit; jalankan suite relevan |
| systematic-debugging | obra/superpowers | 5, 6, 8 | Semua bug, test failure, bug produksi, performa, adapter aneh | Menebak fix; typo satu baris | Cocok untuk bug stok, total checkout, callback ganda, rekonsiliasi |
| code-review | mattpocock/skills | 8, 9 | Review branch/PR/WIP sebelum merge | Tidak ada diff; review gaya/desain produk | Butuh fixed point dan spec; siapkan standar koding tertulis |
| requesting-code-review | obra/superpowers | 5, 6, 8, 9 | Setelah task besar, sebelum merge, saat macet | Perubahan sepele; tidak ada reviewer | Sesuaikan perintah ke `php artisan test` dan `npm run build` |
| receiving-code-review | obra/superpowers | 5, 6, 8, 9 | Menerima review dari dosen, mentor, atau tim | Menolak feedback tanpa cek kode; mengabaikan review yang benar | Substansi teknis bagus; gaya komunikasi perlu adaptasi |
| verification-before-completion | obra/superpowers | 5, 6, 8, 9 | Sebelum commit, PR, handoff, atau klaim selesai | Formalitas tanpa perintah yang relevan | Wajib: test, build, audit dependensi, cek migrasi |
| ponytail | dietrichgebert/ponytail | 5, 6 | Fitur kecil, perbaikan, refactor, scope membengkak | Requirement kompleks; “malas” dipakai melewati validasi/keamanan | Berguna mencegah over-engineering; jangan level ultra untuk aturan bisnis |
| browser-use | browser-use/browser-use | 4, 6, 8 | Uji manual lokal, screenshot, isi form berulang | Scraping publik yang cukup HTTP; login/2FA tanpa izin; produksi | Hanya localhost dan akun demo; jangan pakai sesi asli |

### Keamanan

| Skill | Sumber | Fase | Kapan dipakai | Kapan jangan dipakai | Catatan project |
|---|---|---|---|---|---|
| laravel-owasp-security | asyrafhussin/agent-skills | 5, 7, 8 | Audit auth, admin, pembayaran, webhook, upload; coding aman | Menyalin checklist React/Inertia sebagai temuan; pengganti pentest | Paling cocok; tekankan A01, A03, A04, A08; React/Inertia N/A |
| security-best-practices | openai/skills | 7 terbatas | Laporan keamanan umum atau komponen JS frontend | Audit utama Laravel/PHP; tidak ada referensi PHP | Gunakan laravel-owasp-security sebagai acuan utama |

### Git dan release

| Skill | Sumber | Fase | Kapan dipakai | Kapan jangan dipakai | Catatan project |
|---|---|---|---|---|---|
| using-git-worktrees | obra/superpowers | 3, 5, 6, 9 | Butuh isolasi dari branch kerja | `.worktrees` belum di-ignore; user menolak; OneDrive bermasalah | Repo di OneDrive; worktree butuh install ulang dependensi |
| finishing-a-development-branch | obra/superpowers | 9 | Fitur selesai, test hijau, sebelum merge/PR | Test gagal; base branch belum yakin; belum review | Sesuaikan test ke `php artisan test`; konfirmasi base branch |

### Komunikasi dan penulisan

| Skill | Sumber | Fase | Kapan dipakai | Kapan jangan dipakai | Catatan project |
|---|---|---|---|---|---|
| caveman | juliusbrussee/caveman | semua (chat) | Chat internal hemat token; status debugging padat | Dokumen yang disimpan, komunikasi klien/dosen, pilihan | Jangan dipakai untuk docs/PRD/commit/PR |
| humanizer | Tidak tercatat di lock | 1, 9 | Editing akhir README, PRD, laporan, release note, copy UI | Teks legal/angka; teks klien tanpa izin | Prinsipnya untuk bahasa Indonesia; jangan ubah fakta |
| writing-style | Tidak tercatat di lock | 0-9 | Semua penulisan laporan, docs, review, decision | Kutipan asli, kode, error, teks pihak ketiga verbatim | Cocok untuk dokumen Indonesia; nama frontmatter “Writing Style” |

### Meta dan pembelajaran

| Skill | Sumber | Fase | Kapan dipakai | Kapan jangan dipakai | Catatan project |
|---|---|---|---|---|---|
| skill-creator | Tidak tercatat di lock | di luar roadmap | Membuat/mengedit/mengevaluasi skill | Pekerjaan produk harian; hanya mencatat konvensi tim | Banyak instruksi spesifik harness; adaptasi dulu |
| teach | mattpocock/skills | di luar roadmap | Belajar konsep di workspace terpisah | Mengerjakan fitur; dijalankan di root repo | Membuat MISSION.md/lessons; jangan campur deliverable |
| writing-skills | obra/superpowers | di luar roadmap | Membuat skill internal tim atau memperbaiki skill | Menulis fitur aplikasi/dokumentasi produk | Butuh uji tekanan; path `~/.claude/skills/` perlu disesuaikan |

## 15 skill paling relevan

1. **laravel-best-practices**: inti stack Laravel 13/PHP 8.4; rule migration, validation, security, Blade, HTTP client, DB performance.
2. **laravel-owasp-security**: versi cocok; checklist auth, admin, pembayaran, webhook, upload, XSS Blade.
3. **brainstorming**: sudah dipakai untuk design review/laporan; cocok untuk slice berikutnya.
4. **writing-plans**: format plan sudah dipakai di repo; memudahkan task per slice.
5. **grilling**: mengunci aturan stok, checkout, pembayaran, PO, refund, rekonsiliasi.
6. **test-driven-development**: logika stok, reservasi, total, transisi status, laporan.
7. **systematic-debugging**: bug lintas layer cart, checkout, payment, rekonsiliasi.
8. **code-review**: sumbu Spec ke PRD/spec; sumbu Standards perlu standar tertulis.
9. **verification-before-completion**: mencegah klaim selesai tanpa test/build/audit.
10. **executing-plans**: eksekusi inline lebih hemat untuk tim kecil.
11. **database-schema-designer**: tabel review, laporan, rekonsiliasi, Custom PO.
12. **impeccable**: mode Operate untuk admin, Persuade untuk storefront; arahkan ke design system yang ada.
13. **web-design-guidelines**: audit aksesibilitas/UX file Blade/CSS/JS.
14. **frontend-design**: arah visual storefront, dibatasi design system.
15. **finishing-a-development-branch**: alur branch/PR tim; sesuaikan perintah test.

## Skill yang kurang relevan atau berisiko

- **security-best-practices**: tidak ada referensi PHP/Laravel; jangan jadikan audit utama.
- **design-taste-frontend**: untuk landing page dengan Node 22 + Chrome; tidak cocok untuk Blade transaksional.
- **baseline-ui**: banyak aturan React; ambil yang netral stack.
- **graphify**: butuh Python, output working tree, nilai tambah terbatas untuk repo ini.
- **teach**: mengotori repo jika dijalankan di root.
- **diagnosing-superpowers**: transkrip bisa memuat secret/PII.
- **skill-creator / writing-skills**: meta, bukan produk.
- **find-skills**: memasang skill global; butuh izin dan review.
- **dispatching-parallel-agents**: aman untuk riset read-only, bukan edit file/data bersamaan.
- **using-git-worktrees**: hati-hati di OneDrive dan dependensi besar.
- **using-superpowers**: risiko over-trigger.
- **ponytail level ultra**: jangan dipakai untuk memangkas aturan bisnis.
- **humanizer**: jangan ubah angka/status/klaim.
- **browser-use**: hanya localhost dan akun demo.
- **caveman**: bukan untuk deliverable.

## Gap praktik roadmap yang belum punya skill agent

### Fase 0 Discovery
- Interview client, JTBD, persona, pain point.
- Analisis kompetitor, pasar, margin, kanal Shopee vs toko sendiri.
- Sintesis data klien dan pengelolaan data sensitif.
- Prioritisasi backlog dan stakeholder mapping.

### Fase 1 Requirement
- User story dan AC Given/When/Then formal.
- Traceability requirement ke test.
- Manajemen perubahan requirement dan ADR.
- Aturan e-commerce: reservasi, cart expiry, refund/retur, pre-order, rekonsiliasi.
- Penulisan dokumen produk Indonesia yang konsisten.

### Fase 2 Data
- Impor/validasi CSV produk, stok, order, pembayaran, pengiriman, review, Shopee.
- Anonimisasi PII dan data uji.
- Backup/restore/branching Neon.
- Rekonsiliasi Shopee vs internal.
- Optimasi query PostgreSQL dan laporan agregat.

### Fase 3 Sistem
- Arsitektur e-commerce dan ADR.
- API/interface contract dan state machine order/payment/shipment/PO/refund.
- Desain integrasi Midtrans, Biteship, WhatsApp, Shopee.
- Deployment dan estimasi biaya infrastruktur.

### Fase 4 UX/UI
- UX research dan usability testing.
- Information architecture dan user flow formal.
- Wireframe/prototype dan handoff ke Blade/Tailwind.
- Audit WCAG mendalam dan screen reader.
- UX writing Indonesia.
- Panduan foto produk dan persetujuan aset.

### Fase 5 Backend
- Setup auth Laravel, integrasi Midtrans/Biteship/WhatsApp/Shopee.
- `testing-best-practices` dan `search-docs` yang dirujuk tidak terpasang.
- Queue/worker produksi, scheduling, email/notifikasi.
- Inventori lanjutan: stock opname, transfer, koreksi, laba rugi.
- Export laporan dan label.
- Caching/Redis/tuning PostgreSQL.

### Fase 6 Frontend
- Blade + Tailwind 4 + Alpine yang benar-benar terpasang.
- Pola checkout/form e-commerce dan validasi sinkron server.
- Vite asset, gambar produk, Core Web Vitals.
- E2E Laravel Dusk/Playwright di CI.
- Aksesibilitas komponen Alpine.

### Fase 7 Security
- UU PDP, retensi, hak subjek data.
- Threat modeling pembayaran/webhook/admin.
- Secret management dan rotasi kredensial.
- Audit dependensi/supply chain dan incident response.
- PCI-DSS dasar dan pencegahan penyalahgunaan promo/stok.

### Fase 8 Testing
- Test plan dan UAT manual.
- PHPUnit/Pest idiomatis.
- Load/performance testing.
- axe dan cross-browser.
- Data test/factory tanpa mencemari database bersama.

### Fase 9 Release
- CI/CD GitHub Actions.
- Runbook deploy/rollback dan migrasi produksi.
- Monitoring/logging/alerting.
- Versioning/changelog/release note.
- Retrospective dan metrik produk.

### Lintas fase
- Tidak ada skill pengelola konteks project (AGENTS.md).
- Tidak ada skill alur GitHub tim menyeluruh.
- Tujuh skill tidak tercatat di lock file; ini gap tata kelola.

## Verifikasi dan tata kelola

- Katalog ini diverifikasi 15 Desember 2026.
- Tujuh skill tanpa lock file perlu dicek sumbernya sebelum dipakai untuk pekerjaan klien.
- `README.md` menyebut Alpine.js, tetapi `package.json` belum memuat Alpine. Skill yang mengasumsikan Alpine harus diverifikasi.
- Sebelum memakai skill baru, baca `SKILL.md` dan cek apakah path masih ada.
- Katalog perlu diperbarui saat skill di-install, dihapus, atau diperbarui.
