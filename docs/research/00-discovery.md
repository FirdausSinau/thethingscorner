# Fase 0 - Discovery

**Tanggal:** 15 Desember 2026

**Status:** Riset selesai, draft untuk review client

**Depth:** L2

**Confidence:** Tinggi untuk temuan ketidaksesuaian dokumen; sedang untuk desain proses discovery karena belum ada wawancara baru

**Sumber utama:** IIBA BABOK, MoSCoW Agile Business Consortium, ISO 31000, Scrum Guide 2020, HEART, Baymard, Wiegers

## 1. Pertanyaan riset

1. Bagaimana metode discovery yang dapat dipertanggungjawabkan, bukan hanya daftar fitur?
2. Bagaimana wawancara, observasi, dan analisis dokumen disusun dan dikonfirmasi ke client?
3. Bagaimana MoSCoW dipakai agar prioritas benar-benar membedakan kebutuhan?
4. Bagaimana risk dan asumsi dikelola agar tidak tersebar sebagai `TBD` dan `Assumption`?
5. Bagaimana metrik PRD diubah menjadi definisi operasional yang bisa diukur tanpa visitor tracking?

## 2. Sumber dan apa yang diambil

| Sumber | Depth | Yang diambil |
|---|---|---|
| IIBA BABOK v3 dan Business Analysis Standard v2.0A | L2, primary untuk halaman resmi | Elicitation iteratif: rencana, pelaksanaan, konfirmasi hasil. Wawancara, observasi, workshop, document analysis |
| Agile Business Consortium, MoSCoW | L3, primary | Must = minimum usable subset; Should/Could = contingency; effort Must sekitar 60% |
| ISO 31000:2018 | L2, secondary untuk isi standar | Identifikasi, analisis, evaluasi, penanganan, pemantauan, komunikasi risiko |
| Scrum Guide 2020 | L3, primary | Sprint Review sebagai sesi kerja untuk menyesuaikan backlog, bukan presentasi satu arah |
| Rodden, Hutchinson, Fu, HEART | L2, primary untuk abstrak/kerangka | Goals-Signals-Metrics; pilih kategori metrik sesuai tujuan |
| Baymard checkout research | L2, primary untuk halaman publik | Checkout adalah titik kehilangan pembeli; angka 70,22% adalah cart abandonment lintas studi, bukan baseline toko |
| Wiegers dan Beatty, Software Requirements 3rd ed. | L2, secondary | Vision and scope memuat tujuan, metrik, risiko, asumsi, dependensi |

## 3. Temuan

### 3.1 Discovery adalah proses bertahap dengan konfirmasi

IIBA menempatkan elicitation sebagai aktivitas menarik informasi dari stakeholder, lalu mengonfirmasi hasilnya. Wawancara saja tidak cukup. Document analysis dipakai untuk membaca RFP, PRD, data contoh, dan keputusan lama. Observasi atau shadowing dipakai untuk melihat kerja admin yang sebenarnya. Workshop dipakai untuk prioritas dan kesepakatan.

Project ini baru merekam hasil keputusan, belum proses, peserta, tanggal, dan sign-off. Banyak keputusan berstatus `Assumption` atau `TBD` yang belum diuji ke client.

### 3.2 MoSCoW belum dipakai secara diskriminatif

Dokumen aktif mencatat **88 dari 92 FR sebagai Wajib** dan 4 `Pendukung`. Hampir semua dianggap Must. Saat waktu atau orang terbatas, label ini tidak membantu memilih apa yang ditunda.

Beberapa FR `Pendukung` justru menyentuh uang, stok, dan kewajiban ke pembeli, misalnya refund dan pembatalan. Artinya label `Pendukung` tidak otomatis berarti boleh dipotong.

Contoh pemetaan awal, bukan keputusan final:

| Kategori | Contoh cakupan | Alasan |
|---|---|---|
| Must Have | Katalog, cart, checkout akun dan guest, pembayaran manual/gateway, pengiriman inti, lifecycle order, stock ledger, refund manual, consent/privacy, admin inti, otorisasi | Tanpa ini toko tidak bisa berjualan, mencatat uang, atau memenuhi kewajiban dasar |
| Should Have | Custom PO end-to-end, review, RPT-01/02/05, pusat notifikasi | Penting, tetapi ada workaround manual jangka pendek |
| Could Have | Otomasi laporan lanjutan, CSV Shopee sebelum rekonsiliasi dibutuhkan, polish UI non-kritis | Bernilai, bisa ditunda |
| Won't Have this time | WA API, Shopee API, PDF report, kupon, COD, loyalty, multi-gudang, visitor tracking | Sudah ditunda di PRD/decision log |

### 3.3 Risk dan asumsi belum dikelola sebagai register

Decision log punya status `Assumption`, `TBD`, `Deferred`, tetapi tidak punya owner tindakan, tenggat, probabilitas, dampak, atau pemicu eskalasi. PRD bagian 13 hanya tabel asumsi dan pertanyaan terbuka.

Contoh konflik status:

- D-06 payment gateway `Assumption`, sementara D-17 dan D-46 sudah `Confirmed` Midtrans.
- D-08 DP PO 50% `Assumption`, D-18 `TBD`, tetapi constraint C-12 menulis DP 50% sebagai aturan.
- C-06 menyebut provider asli ditunda, sementara D-45/D-46 menetapkan Midtrans/Biteship Fase 1.

### 3.4 Metrik PRD belum operasional

PRD punya 6 metrik: checkout selesai minimal 60%, pembayaran berhasil minimal 85%, waktu proses maksimal 1 hari kerja, selisih stok harian menurun, review minimal 10% pesanan selesai, waktu rekap admin turun 50%.

Belum ada definisi pembilang/penyebut, populasi, periode, sumber data, baseline, dan pemilik target. Tanpa itu, metrik hanya slogan.

Usulan KPI contract:

| Metrik | Definisi operasional | Sumber data | Kondisi |
|---|---|---|---|
| Checkout selesai minimal 60% | Sesi checkout yang menghasilkan order dibagi sesi checkout yang dimulai | `orders`/event `order_placed` dibagi event `checkout_started` | Penyebut belum ada. Perlu event server-side `checkout_started`, bukan visitor tracking |
| Pembayaran berhasil minimal 85% | Payment `PAID` dibagi payment yang mencapai status akhir `PAID`, `EXPIRED`, atau `FAILED` pada cohort `created_at` yang sama | `payments` | Perlu keputusan apakah manual dan gateway dihitung terpisah |
| Waktu proses maksimal 1 hari kerja | Median/P95 durasi dari `DIBAYAR` atau verifikasi ke shipment pertama yang dikirim, dalam jam kerja | `orders.paid_at`, `order_status_logs`, `shipments.shipped_at` | Jam kerja dan hari libur belum didefinisikan |
| Selisih stok harian menurun | Total unit selisih absolut stok sistem vs opname/Shopee per SKU, dibagi total SKU yang dicek | `product_variants`, `stock_movements`, data opname, CSV Shopee | Opname belum terjadwal; buffer 0; baseline belum ada |
| Review minimal 10% pesanan selesai | Order item `SELESAI` yang punya review dalam 30 hari dibagi order item `SELESAI` pada cohort yang sama | `orders`, `order_items`, `reviews` | Fitur review belum ada |
| Waktu rekap admin turun 50% | Rata-rata menit kerja admin untuk rekap, sebelum vs sesudah laporan | Time study/observasi, log export | Baseline belum diukur |

Event server-side minimum: `checkout_started`, `order_placed`, `payment_paid`, `shipment_created`, `order_completed`, `review_submitted`, `report_exported`. Semua bisa dicatat tanpa melacak pengunjung.

### 3.5 Audit artefak discovery

| Temuan | Bukti | Dampak |
|---|---|---|
| Tidak ada catatan wawancara client | Tidak ada di `docs/`; handoff hanya menyebut keputusan client | Asal keputusan sulit diaudit |
| Tidak ada stakeholder map/decision rights | Role hanya Pembeli, Admin Biasa, Admin Master | Tidak jelas siapa menyetujui T&C, privacy, omzet, scope |
| Prioritas tidak diskriminatif | 88 Wajib, 4 Pendukung | Sulit memangkas scope |
| Metrik tanpa definisi/baseline | PRD 1.2 | Manfaat sistem tidak bisa dibuktikan |
| Risk register tidak ada | Hanya asumsi/TBD | Risiko baru muncul setelah insiden |
| Traceability asumsi tidak rapi | D-06, D-08, D-17, D-18, C-12 | Implementasi dan laporan bisa memakai status berbeda |
| Data contoh tidak mewakili data asli | D-20 TBD, seeder dummy | UAT memakai asumsi |

## 4. Penerapan di project

### 4.1 Interview kit

Satu sesi discovery minimal mencakup:

| Blok | Pertanyaan inti | Output |
|---|---|---|
| Konteks usaha | SKU aktif, order per minggu per channel, jam operasional, musim ramai | Profil volume dan kapasitas |
| Proses saat ini | Urutan order masuk sampai selesai untuk web, Shopee, custom PO; siapa melakukan apa | Current-state process map |
| Masalah | Tiga contoh terakhir selisih stok, refund, paket hilang, PO bermasalah; frekuensi dan kerugian | Problem statement dan baseline |
| Exception | Bukti transfer ditolak, paket kembali, refund setelah selesai, bahan PO habis | Aturan keputusan dan eskalasi |
| Peran dan persetujuan | Siapa boleh refund, opname, sembunyikan review, ubah harga, ubah status produksi | Decision rights matrix |
| Data dan sistem | Format export Shopee, frekuensi opname, gudang, kurir, rekening, buffer | Data requirements |
| Ukuran sukses | Untuk setiap metrik: angka saat ini, cara hitung, target, tanggal | KPI contract |
| Komitmen | Kapan akun Midtrans/Biteship, T&C, privacy, DPO, jadwal UAT | Dependensi dan tanggal |

Setiap catatan wajib memuat tanggal, peserta, peran, pewawancara, temuan, keputusan, pertanyaan terbuka, status konfirmasi, dan tautan ID keputusan.

### 4.2 Stakeholder dan decision rights

| Stakeholder | Keputusan yang dipegang | Keterlibatan |
|---|---|---|
| Pemilik toko/client sponsor | Scope, harga, DP, refund, T&C, privacy, omzet, akun provider, go-live | Wawancara, workshop, sign-off UAT |
| Admin Biasa | Kelayakan proses harian, verifikasi bukti, pengemasan, stok | Shadowing, uji tugas, UAT |
| Pembeli dan guest | Kebutuhan belanja, kejelasan status, kepercayaan pembayaran | Usability test, survei, UAT |
| Tim pengembang | Kelayakan teknis, estimasi, risiko | Refinement, risk review |
| Midtrans/Biteship | Akun, sandbox, kontrak, webhook | Sesi integrasi, uji sandbox |
| Regulator/UU PDP | Kewajiban perlindungan data | Client sebagai controller |
| Dosen/reviewer | Kualitas requirement/design | Review dokumen |

### 4.3 Risk register awal

| ID | Risiko | Prob | Dampak | Mitigasi | Owner |
|---|---|---|---|---|---|
| R0-01 | Keputusan client, akun provider, T&C, privacy, CSV terlambat | T | T | Daftar open items dengan tenggat dan fallback manual | Client/PM |
| R0-02 | Scope terlalu besar karena 88 FR Wajib | T | T | MoSCoW berbasis effort; Must sekitar 60% | PM/client |
| R0-03 | Metrik tidak bisa dihitung/tidak punya baseline | S | T | KPI contract, event server-side, baseline sebelum UAT | PM/QA |
| R0-04 | Requirement `.docx`, PRD, decision log, kode berbeda | T | T | Satu baseline, change control, traceability | Analis |
| R0-05 | Sandbox Midtrans/Biteship belum siap | T | T | Kontrak adapter, fake/sandbox, tanggal client, manual | Backend lead |
| R0-06 | T&C refund/privacy belum final | S | T | Draft notice, review legal, consent versioning | Client |
| R0-07 | Buffer/CSV Shopee belum ditetapkan | S | T | Buffer awal, jadwal import, toleransi selisih, laporan | Client/operasi |
| R0-08 | Schema drift/provider DB gangguan | S | T | CI PostgreSQL, preflight/postflight, schema diff, restore drill | DevOps/backend |
| R0-09 | Data uji lama masuk laporan/UAT | R | S | Bersihkan data uji, pisahkan staging/production | QA |

## 5. Gap Fase 0

- Discovery belum terdokumentasi sebagai proses.
- Prioritas belum MoSCoW.
- Metrik belum operasional.
- Asumsi/TBD tersebar.
- Risk register belum ada.
- Data client belum tersedia.

## 6. Rekomendasi

1. Jalankan satu sesi discovery resmi dengan client sponsor dan satu shadowing admin.
2. Buat `stakeholder-and-decision-rights.md`, `risk-register.md`, `assumptions.md`, `kpi-contract.md`.
3. Ganti `Wajib/Pendukung` dengan MoSCoW berbasis effort.
4. Tetapkan baseline 6 metrik; tambahkan event `checkout_started`.
5. Tetapkan satu pemilik penutupan `TBD`; review register setiap sprint.

## 7. Artefak yang terpengaruh

- PRD v0.3: tambah definisi metrik, baseline, stakeholder, risk register.
- `docs/decisions.md`: keputusan baseline, KPI contract, MoSCoW, penutupan asumsi lama.
- `.docx` requirement: sinkronkan prioritas, scope, metrik, status.
- `project-management/work-plan.md`: prioritas dan target.
- `docs/ai/GAPS.md`: gap discovery.
- Dokumen baru: interview notes, stakeholder map, risk register, KPI contract.
