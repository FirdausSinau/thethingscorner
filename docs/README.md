# Dokumentasi Teknis - Thethingscorner

> **Status 10 Desember 2026:** perencanaan direvisi setelah review aplikasi. Baseline aktif ada di [`plan-revisi-fase-1-2026-12-10.md`](plan-revisi-fase-1-2026-12-10.md). Dokumen PRD, ERD, technical design, dan implementation plan lama masih dipakai sebagai referensi, tetapi delta dan urutan kerja mengikuti baseline baru.

**Update terakhir:** 10 Desember 2026

Folder ini hanya berisi dokumentasi yang berkaitan dengan kode dan produk. Dokumen kerja tim, setup laptop, data request, dan file client ada di [`../project-management/`](../project-management/README.md).

---

## 1. Dokumen teknis

| Dokumen | Versi | Isi |
|---|---|---|
| [`PRD Fase 1 - The Things Corner.md`](PRD%20Fase%201%20-%20The%20Things%20Corner.md) | 0.2 | Kebutuhan produk, role, fitur, aturan bisnis, acceptance criteria |
| [`erd.md`](erd.md) | 0.5 | ERD, relasi, constraint, index, enum status |
| [`technical-design-fase-1.md`](technical-design-fase-1.md) | 0.1 | Arsitektur, state machine, route, authorization, integrasi, deployment |
| [`backend-overview.md`](backend-overview.md) | 0.1 | Alur backend, folder, service, transaksi, keamanan, jalur belajar backend |
| [`sprint-1-catalog-contract.md`](sprint-1-catalog-contract.md) | 2.2 | Kontrak schema produk, warna, varian, route, storage, dan status Sprint 1 |
| [`sprint-2-cart-contract.md`](sprint-2-cart-contract.md) | 1.0 | Kontrak cart_items, CartService, route cart, dan aturan stok Sprint 2 |
| [`sprint-2-checkout-contract.md`](sprint-2-checkout-contract.md) | 1.0 | Kontrak alamat, order, reservasi, CheckoutService, dan expiry Sprint 2 |
| [`sprint-3-payment-contract.md`](sprint-3-payment-contract.md) | 1.0 | Kontrak payments, PaymentStatus, fake gateway, transfer manual, dan refund |
| [`sprint-3-shipping-contract.md`](sprint-3-shipping-contract.md) | 1.0 | Kontrak shipments, ShipmentStatus, fake provider, tarif flat, dan tracking |
| [`sprint-3-order-tracking-contract.md`](sprint-3-order-tracking-contract.md) | 1.0 | Kontrak transisi pesanan, pembatalan, auto-selesai, dan refund |
| [`decisions.md`](decisions.md) | 0.12 | Decision log dan asumsi sementara |
| [`design-system.md`](design-system.md) | 0.1 | Token warna, tipografi, komponen, aksesibilitas |
| [`wireframes.md`](wireframes.md) | 0.1 | Wireframe pembeli dan admin |
| [`implementation-plan-fase-1.md`](implementation-plan-fase-1.md) | 0.1 | Rencana per slice, test, commit, deployment (historis) |
| [`plan-revisi-fase-1-2026-12-10.md`](plan-revisi-fase-1-2026-12-10.md) | 1.0 | Baseline aktif: stock ledger, payment, shipping, guest checkout, refund, webhook, PDP |
| [`data/README.md`](data/README.md) | 0.1 | Penjelasan sample dataset dan urutan import |
| [`data/*.csv`](data/) | 0.1 | Data dummy dan template CSV |

---

## 2. Urutan membaca

1. PRD Fase 1 - apa yang dibangun.
2. ERD - data dan relasi.
3. Technical design - bagaimana membangun.
4. Backend overview - cara kerja backend dan jalur belajar.
5. Decision log - asumsi dan keputusan yang belum dikunci.
6. Design system + wireframes - arah UI.
7. Implementation plan - urutan pengerjaan per slice.
8. Sample data - contoh untuk pengujian.

Dokumen kerja tim:

1. [`../project-management/setup-local.md`](../project-management/setup-local.md) - menyiapkan laptop.
2. [`../project-management/team-workflow.md`](../project-management/team-workflow.md) - branch dan PR.
3. [`../project-management/work-plan.md`](../project-management/work-plan.md) - domain, slice, dan urutan kerja.
4. [`../project-management/database-rules.md`](../project-management/database-rules.md) - aturan Neon dan migrasi.
5. [`../project-management/data-request.md`](../project-management/data-request.md) - data yang perlu diminta ke client.

---

## 3. Status

- Fase 1 sudah disepakati secara lingkup.
- Database: PostgreSQL 16+ untuk lokal, Neon untuk database bersama.
- Provider Fase 1: Midtrans/Xendit, Biteship, `wa.me`, local storage + Cloudflare.
- Provider Fase 2: Shopee API, WA API, Google Maps, analytics, Cloudinary, Sentry, PDF, CAPTCHA.
- Sample data masih dummy; data asli client menyusul.
- Implementasi: Slice 1 auth/role selesai. Slice 2 katalog dan admin produk selesai. Slice 3 cart dan Slice 4 checkout selesai, termasuk admin order dan buyer order history. Backend Sprint 3 (Slice 5-7) baru berupa service prototype: `PaymentService` dan `ShippingService` belum tersambung ke route/controller/UI. Halaman pembeli dan admin belum end-to-end. Total 214 test backend lulus.
- Per 10 Desember 2026: critical path belum siap UAT. Lihat [`plan-revisi-fase-1-2026-12-10.md`](plan-revisi-fase-1-2026-12-10.md) untuk urutan perbaikan payment, shipping, stock ledger, guest checkout, refund, webhook security, dan PDP.

