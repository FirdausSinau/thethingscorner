# Traceability Matrix - Thethingscorner

**Tanggal:** 15 Desember 2026

**Status:** Draft terverifikasi dari dokumen requirement, kode, route, migration, view, dan daftar test

**Sumber requirement:** `project-management/client-docs/Dokumen Requirement & Design Final - The Things Corner.docx`

**Sumber pembanding:** kode, `php artisan route:list --except-vendor` (83 route), `app/`, `routes/`, `tests/`, `database/migrations/`, `resources/views/`, `docs/decisions.md` v0.17, PRD v0.3, plan revisi, spec review/laporan, plan review/laporan, `PROJECT_STATE`, dan `GAPS`.

**Catatan metode:** tidak ada migrasi yang dijalankan dan database tidak diubah. Status `Implemented` berarti route/controller, service/logika domain, dan test relevan ada dan terbaca, bukan jaminan siap produksi. Test tidak dijalankan ulang saat matrix ini disusun.

## 0. Cara memakai dan maintain

- Baca matrix ini sebelum mengubah fitur atau mengklaim FR selesai.
- `Implemented` bukan berarti siap produksi; provider asli, UAT, dan deploy tetap dicek terpisah.
- `Partial` berarti ada kode tetapi AC/UI/test belum lengkap.
- `Planned` berarti desain/plan ada tetapi kode belum ada.
- `Missing` berarti belum ada kode dan belum ada plan aktif.
- `Deferred` berarti masih FR Fase 1 tetapi sengaja ditunda karena bergantung fitur lain.
- Setelah mengubah fitur, update baris FR terkait dan bukti test/route.
- FR-076 tidak ada di dokumen; jangan mengarang isinya.

## 1. Metodologi ekstraksi

- Tabel definisi FR: **92 baris unik** `FR-001`..`FR-093` tanpa `FR-076`.
- Tabel traceability requirement ke design: **92 baris**.
- Tabel Acceptance Criteria: **184 baris AC** untuk 92 FR.
- Tabel Use Case: 32 UC.
- Tabel halaman/UI: 18 baris.
- Backlog: 16 task DEV.
- Mapping UC diambil dari kolom FR Terkait Tabel 1, bukan hanya panah di Tabel 18.
- Mapping AC diambil dari Tabel 7 per FR.
- `FR-004` tidak dipetakan ke UC tertentu; otorisasi dijaga C-01, C-24, C-27, FR-004, dan AC-004a..c.

## 2. Crosswalk ID

Brief user menyebut **FR-13 (Custom PO)** dan **FR-18 (CSV Shopee)**. Label itu berasal dari **PRD Fase 1 v0.3 yang memakai ID 2 digit**, bukan dokumen aktif 3 digit.

| Label yang disebut | Asal | Arti di PRD 2 digit | Arti di dokumen aktif 3 digit | Lokasi sebenarnya di dokumen aktif |
|---|---|---|---|---|
| FR-13 (Custom PO) | PRD v0.3 FR-13 | Custom PO: pengajuan, penawaran, DP, produksi, pelunasan | **FR-013 = validasi nama penerima, telepon, alamat, kota, kode pos saat checkout** | **Custom PO = FR-042..FR-052 + FR-086 + FR-087**; UC-08/UC-15; data `custom_pos`, `po_status_logs`, `po_payments`, `po_shipments`; status **Missing** |
| FR-18 (CSV Shopee) | PRD v0.3 FR-18 | Import/export CSV Shopee, validasi duplikat | **FR-018 = sistem membuat reservasi stok untuk setiap item pesanan** | **CSV Shopee = FR-063..FR-066 + FR-088**; UC-17; data `shopee_imports`, `orders`, `stock_movements`; status **Missing** |

Crosswalk lain:

| PRD Fase 1 | Dokumen requirement aktif |
|---|---|
| FR-13 Custom PO | FR-042..FR-052, FR-086, FR-087 |
| FR-14 Review produk | FR-053..FR-057 |
| FR-15 Balas review | FR-055 |
| FR-16 Sembunyikan review | FR-056 |
| FR-17 Kartu stok | FR-058..FR-062 |
| FR-18 Import/export CSV Shopee | FR-063..FR-066, FR-088 |
| FR-19 Laporan | FR-067..FR-072, FR-089, FR-090 |
| FR-20 Notifikasi web dan `wa.me` | FR-073, FR-074 |
| FR-28 Guest checkout | Tidak ada FR 3-digit khusus; tercakup FR-011..018, D-40, FR-013/017 |
| FR-29 Refund setelah SELESAI/RETURNED/LOST | FR-027 (diperluas D-41/D-43), FR-034 |
| FR-30 Stock ledger dan buffer | FR-018, FR-058, FR-059, FR-061, FR-092, FR-093 |
| FR-31 Webhook signature/dedupe | FR-022, FR-031 |

## 3. Ringkasan status

| Status | Jumlah | FR |
|---|---:|---|
| `Implemented` | 51 | FR-001–FR-007, FR-009–FR-041, FR-059, FR-061, FR-073, FR-077, FR-079–FR-082, FR-085, FR-091, FR-092 |
| `Partial` | 9 | FR-008, FR-058, FR-060, FR-062, FR-075, FR-078, FR-083, FR-084, FR-093 |
| `Planned` | 12 | FR-053–FR-057, FR-067, FR-068, FR-071, FR-072, FR-074, FR-089, FR-090 |
| `Missing` | 18 | FR-042–FR-052, FR-063–FR-066, FR-086–FR-088 |
| `Deferred` | 2 | FR-069, FR-070 |
| **Total** | **92** | FR-001..FR-093 tanpa FR-076 |

- Punya kode (Implemented + Partial): **60/92** FR (65,2%).
- Belum ada kode (Planned + Missing + Deferred): **32/92** FR (34,8%).
- FR-069 dan FR-070 `Deferred` karena ditunda plan laporan, bukan pindah Fase 2.

## 4. Traceability matrix

Kolom Tabel/Data dan UI target berasal dari mapping dokumen, dengan koreksi dari kode. Kolom Route/Controller, Service, UI, Test, dan Bukti berasal dari verifikasi kode.

| FR | Fitur | UC | AC | Tabel/Data | Route/Controller | Service | UI | Test | Status | Bukti/Catatan |
|---|---|---|---|---|---|---|---|---|---|---|
| FR-001 | Registrasi pembeli | UC-01 | AC-001a, AC-001b | users/sessions | GET/POST /register → AuthController | ConsentService; User password hash | auth/register.blade.php | AuthTest; PrivacyComplianceTest | `Implemented` | Email unik divalidasi. AC-001a menyebut redirect login, kode auto-login ke katalog (deviasi kecil). |
| FR-002 | Login pengguna aktif | UC-01A | AC-002a..c | users/sessions | GET/POST /login → AuthController; EnsureRole | Auth::attempt; UserRole | auth/login.blade.php | AuthTest; DashboardAccessTest | `Implemented` | Akun nonaktif ditolak; redirect sesuai role. |
| FR-003 | Reset password | UC-01B | AC-003a, AC-003b | users/sessions | GET/POST /forgot-password; /reset-password → AuthController | ResetPasswordNotification | auth/forgot-password.blade.php; auth/reset-password.blade.php | PasswordResetTest; IndonesianCopyTest | `Implemented` | Respons netral untuk email tidak terdaftar. |
| FR-004 | Otorisasi role dan kepemilikan | — | AC-004a..c | users/sessions | EnsureRole, AuditAdmin, OrderPolicy, OrderAccess, FormRequest | Policy/middleware | — | DashboardAccessTest; AdminOrderTest; BuyerOrderHistoryTest; BuyerOnlyPurchaseTest; AdminUserManagementTest; PhaseAFoundationTest; MinorFixesTest | `Implemented` | UC-27 dihapus; otorisasi lewat constraint dan policy. |
| FR-005 | Kelola akun Admin Biasa | UC-19 | AC-005a, AC-005b | users/sessions | admin/admins → Admin\UserController | FormRequest | admin/admins/* | AdminUserManagementTest | `Implemented` | Hanya Admin Master; tidak bisa menonaktifkan Admin Master. |
| FR-006 | Daftar katalog | UC-02 | AC-006a, AC-006b | products, product_colors, product_variants, product_images | GET /produk → CatalogController | Product::scopeListed; stock_available | product/index; product-card | CatalogTest | `Implemented` | Produk nonaktif tersembunyi. |
| FR-007 | Detail produk dan varian | UC-02 | AC-007a, AC-007b | products, product_colors, product_variants, product_images | GET /produk/{slug} → ProductController | stock_available; effective_price | product/product-show; partials | CatalogTest | `Implemented` | Varian stok 0 dinonaktifkan; AC-007b belum diuji eksplisit. |
| FR-008 | Pencarian dan filter produk | UC-02 | AC-008a, AC-008b | products, product_colors, product_variants, product_images | GET /produk → CatalogController | Query Eloquent di controller | product/index | CatalogTest (keyword) | `Partial` | Filter warna, ukuran, ketersediaan belum ada; category belum diuji. |
| FR-009 | Buat produk | UC-11 | AC-009a, AC-009b | products, product_colors, product_variants, product_images | POST admin/products; colors; variants; images | StockService::setInitialStock | admin/products/create; edit; partials | CatalogTest; ProductImageStorageTest | `Implemented` | Pembuatan warna/varian via HTTP belum diuji eksplisit. |
| FR-010 | Nonaktifkan produk/varian | UC-11 | AC-010a, AC-010b | products, product_colors, product_variants, product_images | PATCH products/{product}/deactivate; DELETE variants/colors | Guard orderItems/stock_reserved | admin/products/partials/deactivate | AdminProductTest; CatalogTest | `Implemented` | Tidak ada delete produk permanen. |
| FR-011 | Tambah item keranjang | UC-03 | AC-011a, AC-011b | cart_items, product_variants | POST/GET /keranjang → CartController | CartService add/addGuest/summary | storefront/cart | CartServiceTest; CartCheckoutUiTest | `Implemented` | Guest cart diizinkan; AC-011b sudah berubah karena D-40. |
| FR-012 | Validasi qty keranjang | UC-03 | AC-012a | cart_items, product_variants | POST/PATCH /keranjang | CartService::ensureStock | cart; size-picker | CartServiceTest | `Implemented` | Memakai stock_available. |
| FR-013 | Validasi alamat checkout | UC-04 | AC-013a, AC-013b | orders, order_items, stock_reservations | POST /checkout → CheckoutController | CheckoutService placeOrder/placeGuestOrder | checkout; address-form | CartCheckoutUiTest; CheckoutServiceTest; PrivacyComplianceTest | `Implemented` | FR-013 bukan Custom PO. AC-013b belum diuji eksplisit. |
| FR-014 | Kurir dan tarif ongkir | UC-04 | AC-014a, AC-014b | orders, order_items, stock_reservations | GET/POST /checkout | ShippingService rates/weight | checkout/shipping-rates | CartCheckoutUiTest; ShippingServiceTest; CriticalPathE2ETest | `Implemented` | Fallback flat berlabel. |
| FR-015 | Tolak checkout stok kurang | UC-04 | AC-015a, AC-015b | orders, order_items, stock_reservations | POST /checkout | CheckoutService; StockService::reserve | cart; checkout/summary | CheckoutServiceTest; CartCheckoutUiTest | `Implemented` | Rollback order/reservasi/cart. |
| FR-016 | Hitung subtotal, ongkir, total | UC-04 | AC-016a, AC-016b | orders, order_items, stock_reservations | POST /checkout | CheckoutService | checkout/summary | CheckoutServiceTest; CriticalPathE2ETest | `Implemented` | Total dari server. |
| FR-017 | Buat order, kode unik, snapshot | UC-04 | AC-017a, AC-017b | orders, order_items, stock_reservations | POST /checkout | CheckoutService | orders/show; partials | CheckoutServiceTest; CriticalPathE2ETest | `Implemented` | Snapshot item/alamat; AC-017b belum diuji eksplisit. |
| FR-018 | Reservasi stok per item | UC-04 | AC-018a, AC-018c | orders, order_items, stock_reservations | POST /checkout | CheckoutService; StockService::reserve | checkout/summary | CheckoutServiceTest; StockLedgerTest | `Implemented` | FR-018 bukan CSV Shopee. AC-018c belum diuji konkurensi nyata. |
| FR-019 | Order KEDALUWARSA saat reservasi expired | UC-22 | AC-019a, AC-019b | orders, stock_reservations | reservations:release-expired | ReleaseExpiredReservations; ReservationService | — | ReservationLifecycleTest; CheckoutServiceTest | `Implemented` | Reservasi belum expired tidak disentuh. |
| FR-020 | Tampilkan metode pembayaran | UC-05 | AC-020a, AC-020b | payments, integration_logs | GET /checkout; GET/POST payment | PaymentService; PaymentMethod | checkout/payment-methods; payments/show | CartCheckoutUiTest; PaymentFlowTest | `Implemented` | QRIS/VA/e-wallet/transfer dirender; test fokus transfer manual. |
| FR-021 | Buat transaksi payment gateway | UC-05 | AC-021a..c | payments, integration_logs | POST payment → PaymentController | PaymentService; Midtrans/Fake | payments/show | PaymentServiceTest; MidtransWebhookTest; FakePaymentGatewayTest; PaymentExpiryTest | `Implemented` | RISIKO: default QRIS 30 detik, bukan 30 menit; test mengunci 30 detik. |
| FR-022 | Callback payment idempotent | UC-05, UC-24 | AC-022a..d | payments, integration_logs | POST webhooks/payment/{provider} | PaymentService; WebhookEvent; Midtrans SHA512 | — | MidtransWebhookTest; PaymentWebhookTest; PhaseAFoundationTest | `Implemented` | Signature/dedupe/nominal; sandbox asli belum ada. |
| FR-023 | Instruksi transfer manual | UC-05 | AC-023a | payments, integration_logs | GET payment → PaymentController | PaymentService; config/payment | payments/show | PaymentFlowTest; CriticalPathE2ETest | `Implemented` | Rekening masih placeholder. |
| FR-024 | Upload bukti transfer | UC-05 | AC-024a..c | payments, integration_logs | POST payment/bukti | PaymentService::attachProof | payments/show | PaymentProofTest; PaymentFlowTest | `Implemented` | Disk privat, MIME/ukuran, file lama dihapus. |
| FR-025 | Verifikasi bukti transfer | UC-06 | AC-025a | payments, integration_logs | admin/payments/* → Admin\PaymentController | PaymentService verifyManual/markPaid | admin/payments | PaymentServiceTest; PaymentFlowTest; CriticalPathE2ETest | `Implemented` | Bukti wajib; markPaid konsumsi stok sekali. |
| FR-026 | Expire payment dan lepas reservasi | UC-05, UC-22 | AC-026a, AC-026b | payments, integration_logs | payments:expire; webhook | ExpirePayments; PaymentService::expire | payments/show | PaymentExpiryTest; PaymentServiceTest; MidtransWebhookTest | `Implemented` | Stok fisik tidak berkurang. |
| FR-027 | Refund manual Admin Master | UC-20 | AC-027a..c | payments, order_status_logs | admin/orders/{order}/refund* | RefundService; PaymentService::refundManual | admin/orders/refund; orders/refund | RefundFlowTest; OrderLifecycleServiceTest; RefundRequestServiceTest; RefundRequestUiTest | `Implemented` | Refund penuh; LOST tanpa restock; RETURNED restock; partial ditunda. |
| FR-028 | Tarif ongkir dan fallback flat | UC-14 | AC-028a, AC-028b | shipments, integration_logs | GET/POST checkout | ShippingService; Fake/Biteship | checkout/shipping-rates | ShippingServiceTest; FakeShippingProviderTest | `Implemented` | Fallback flat + integration log. |
| FR-029 | Buat shipment DIKEMAS | UC-14 | AC-029a, AC-029b | shipments, integration_logs | POST admin/orders/{order}/shipment | ShippingService::createForOrder | admin/orders/shipment | ShippingServiceTest; AdminShipmentFlowTest; CriticalPathE2ETest; BiteshipAdapterTest | `Implemented` | Idempotent shipment aktif. |
| FR-030 | Update status shipment | UC-14 | AC-030a, AC-030b | shipments, integration_logs | PATCH admin/shipments/{shipment}/tracking; webhook | ShippingService; ShipmentStatus | admin/orders/shipment; orders/shipping | ShippingServiceTest; AdminShipmentFlowTest; ShippingWebhookTest; ShipmentStatusTest | `Implemented` | Resi duplikat hanya unique index, belum validasi ramah/test. |
| FR-031 | Sinkron status shipment ke order | UC-14, UC-25 | AC-031a..c | shipments, integration_logs | webhook shipping; PATCH tracking | ShippingService; OrderStatusService; Biteship/Fake | orders/shipping | ShippingServiceTest; ShippingWebhookTest; BiteshipAdapterTest; CriticalPathE2ETest | `Implemented` | PICKUP/IN_TRANSIT → DIKIRIM; DELIVERED → SELESAI. |
| FR-032 | Catat exception shipment | UC-14 | AC-032a, AC-032b | shipments, integration_logs | PATCH tracking status EXCEPTION | ShippingService; ShipmentStatus | admin/orders/shipment; orders/shipping | ShippingServiceTest; ShipmentStatusTest | `Implemented` | Order tetap DIKIRIM; auto-complete dikecualikan. |
| FR-033 | Catat shipment LOST | UC-14 | AC-033a, AC-033b | shipments, integration_logs | POST admin/shipments/{shipment}/lost | ShippingService; RefundService | admin/orders/shipment; orders/shipping | ShippingServiceTest; AdminShipmentFlowTest; RefundFlowTest; OrderLifecycleServiceTest | `Implemented` | Eskalasi Admin Master belum ada (FR-084). |
| FR-034 | Catat shipment RETURNED | UC-14 | AC-034a, AC-034b | shipments, integration_logs | POST admin/shipments/{shipment}/returned | ShippingService; RefundService; OrderStatusService | admin/orders/shipment; orders/shipping | ShippingServiceTest; AdminShipmentFlowTest; RefundFlowTest; OrderLifecycleServiceTest | `Implemented` | Tidak otomatis batal; refund/force-cancel restock. |
| FR-035 | Cetak label | UC-14 | AC-035a..c | shipments, integration_logs | GET admin/shipments/{shipment}/label | ShipmentLabelService (dompdf/barcode) | pdf/shipment-label; admin/orders/shipment | ShipmentLabelTest | `Implemented` | AC-035c log gagal PDF belum diuji. |
| FR-036 | Pembeli lihat status dan resi | UC-07 | AC-036a, AC-036b | orders, order_status_logs, notifications | GET orders.show; guest.orders.show | OrderPolicy; OrderAccess | orders/show; orders/shipping | BuyerOrderHistoryTest; AdminShipmentFlowTest; CriticalPathE2ETest | `Implemented` | Guest dengan token/signed URL. |
| FR-037 | Validasi transisi status order | UC-13 | AC-037a, AC-037b | orders, order_status_logs, notifications | PATCH admin/orders/{order}/status; bulk-status | OrderStatusService; OrderStatus | admin/orders/status-form; bulk-actions | AdminOrderTest; OrderStatusTest; OrderLifecycleServiceTest | `Implemented` | DIBAYAR wajib payment PAID (D-54). |
| FR-038 | Pembeli batalkan pesanan | UC-07A | AC-038a, AC-038b | orders, order_status_logs, notifications | POST orders/{order}/batal | BuyerOrderActionService; OrderPolicy; RefundService | orders/actions | BuyerOrderActionTest; OrderLifecycleServiceTest; MinorFixesTest; BuyerSelfServiceReviewFixTest | `Implemented` | Hanya MENUNGGU_PEMBAYARAN/DIBAYAR (D-49). |
| FR-039 | Konfirmasi penerimaan | UC-07B | AC-039a, AC-039b | orders, order_status_logs, notifications | POST orders/{order}/terima | BuyerOrderActionService; OrderPolicy | orders/actions | BuyerOrderActionTest; BuyerSelfServiceE2ETest; BuyerSelfServiceReviewFixTest | `Implemented` | Hanya DIKIRIM; guest token/signed URL. |
| FR-040 | Auto-selesai 7 hari | UC-23 | AC-040a, AC-040b | orders, shipments | orders:auto-complete | AutoCompleteOrders; OrderStatusService | — | AutoCompleteOrdersTest | `Implemented` | Kecuali RETURNED/LOST/EXCEPTION. |
| FR-041 | Notifikasi perubahan status | UC-26 | AC-041a, AC-041b | orders, order_status_logs, notifications | via OrderStatusService | OrderStatusService; OrderStatusChanged | notifications/index | OrderNotificationTest; NotificationCenterTest | `Implemented` | Database untuk pembeli berakun; guest lihat halaman pesanan. |
| FR-042 | Pengajuan Custom PO | UC-08 | AC-042a, AC-042b | custom_pos, po_status_logs, po_payments, po_shipments (belum ada) | — | CustomPoService (belum ada) | — | — | `Missing` | Tidak ada tabel/model/route/service/UI/test. |
| FR-043 | Penawaran harga PO | UC-15 | AC-043a, AC-043b | idem | — | — | — | — | `Missing` | Belum ada. |
| FR-044 | Setujui/tolak penawaran PO | UC-08 | AC-044a, AC-044b | idem | — | — | — | — | `Missing` | Belum ada. |
| FR-045 | Bayar DP PO | UC-08 | AC-045a, AC-045b | idem | — | — | — | — | `Missing` | DP 50% masih asumsi/TBD. |
| FR-046 | Verifikasi DP PO | UC-15 | AC-046a, AC-046b | idem | — | — | — | — | `Missing` | Belum ada. |
| FR-047 | Update status produksi PO | UC-15 | AC-047a, AC-047b | idem | — | — | — | — | `Missing` | Belum ada state machine/log. |
| FR-048 | Bayar pelunasan PO | UC-08 | AC-048a, AC-048b | idem | — | — | — | — | `Missing` | Belum ada. |
| FR-049 | Verifikasi pelunasan PO | UC-15 | AC-049a, AC-049b | idem | — | — | — | — | `Missing` | Belum ada. |
| FR-050 | Buat pengiriman PO | UC-15 | AC-050a, AC-050b | idem | — | — | — | — | `Missing` | Belum ada. |
| FR-051 | Batalkan PO setelah produksi | UC-15 | AC-051a, AC-051b | idem | — | — | — | — | `Missing` | Belum ada. |
| FR-052 | Riwayat status PO | UC-15 | AC-052a, AC-052b | idem | — | — | — | — | `Missing` | Belum ada. |
| FR-053 | Tulis review | UC-09 | AC-053a..c | reviews, review_photos (belum ada) | rencana POST orders/{order}/item/{item}/ulasan | rencana ReviewService | rencana form review + produk | rencana test | `Planned` | Spec/plan lengkap; belum ada migration/model. |
| FR-054 | Validasi kelayakan review | UC-09 | AC-054a..c | idem | rencana ReviewController | rencana ReviewService | rencana state review | rencana test | `Planned` | 30 hari, satu review per item. |
| FR-055 | Balas review satu kali | UC-16 | AC-055a, AC-055b | idem | rencana admin/reviews/{review}/reply | rencana ReviewService::reply | rencana admin review | rencana test | `Planned` | Belum ada kode. |
| FR-056 | Sembunyikan review | UC-21 | AC-056a, AC-056b | idem | rencana admin/reviews/{review}/hide | rencana ReviewService::hide | rencana admin review | rencana test | `Planned` | Hanya Admin Master; alasan wajib. |
| FR-057 | Tampilkan review publik | UC-09 | AC-057a, AC-057b | idem | rencana ProductController | rencana ReviewService/recalculate | rencana product partial | rencana test | `Planned` | Hidden tidak tampil. |
| FR-058 | Kartu stok per varian | UC-12 | AC-058a, AC-058b | product_variants, stock_movements | — | StockService; StockMovement | — | StockLedgerTest (ledger) | `Partial` | Data ada; UI/route kartu stok belum. |
| FR-059 | Catat perubahan stok | UC-12 | AC-059a, AC-059b | product_variants, stock_movements | via checkout/payment/status/admin/refund | StockService; StockMovement | admin/products/stock-matrix | StockLedgerTest; StockServiceTest; StockOpeningBackfillTest; PaymentServiceTest; RefundFlowTest; AdminProductTest | `Implemented` | UI kartu stok penuh belum (FR-058). |
| FR-060 | Penyesuaian stok alasan wajib | UC-12 | AC-060a, AC-060b | product_variants, stock_movements | PUT admin/colors/{color}/variants | StockService::setPhysicalStock | admin/products/color-card; stock-matrix | AdminProductTest; StockLedgerTest | `Partial` | Note hardcoded; alasan tidak wajib; belum ada UI khusus. |
| FR-061 | Tolak stok negatif/di bawah reserved | UC-12 | AC-061a..c | product_variants, stock_movements | PUT admin/colors/{color}/variants | StockService | admin/products/color-card; stock-matrix | StockServiceTest; AdminProductTest; StockLedgerTest | `Implemented` | Reserved tidak negatif. |
| FR-062 | Peringatan stok kritis | UC-12 | AC-062a, AC-062b | product_variants, stock_movements | GET admin/products | Logika di Blade | admin/products/partials/row | — | `Partial` | Threshold hardcode <=3; belum configurable/test. |
| FR-063 | Import CSV pesanan Shopee | UC-17 | AC-063a, AC-063b | shopee_imports, orders (belum ada) | — | ShopeeImportService (belum ada) | — | — | `Missing` | Format CSV masih blocker. |
| FR-064 | Tolak baris CSV duplikat | UC-17 | AC-064a, AC-064b | idem | — | — | — | — | `Missing` | Dedupe belum ada. |
| FR-065 | Simpan sumber/referensi Shopee | UC-17 | AC-065a, AC-065b | idem | — | OrderChannel::Shopee ada, belum dipakai | — | — | `Missing` | `orders` belum punya external_order_id. |
| FR-066 | Export pesanan Shopee CSV | UC-17 | AC-066a, AC-066b | idem | — | — | — | — | `Missing` | Belum ada. |
| FR-067 | Laporan penjualan | UC-18A | AC-067a, AC-067b | orders, payments, stock_movements, custom_pos | rencana admin.reports.sales + export | rencana ReportService::sales | rencana halaman sales | rencana test | `Planned` | Omzet dipisah; belum ada kode. |
| FR-068 | Laporan kartu stok | UC-18 | AC-068a..c | orders, payments, stock_movements, custom_pos | rencana admin.reports.stock + export | rencana ReportService::stockCard | rencana halaman stock | rencana test | `Planned` | Data ledger siap. |
| FR-069 | Laporan Custom PO | UC-18 | AC-069a, AC-069b | custom_pos (belum ada) | rencana kartu RPT-03 | — | rencana kartu menunggu | — | `Deferred` | Menunggu Custom PO. |
| FR-070 | Rekonsiliasi Shopee | UC-18A | AC-070a, AC-070b | shopee_imports (belum ada) | rencana kartu RPT-04 | — | rencana kartu menunggu | — | `Deferred` | Menunggu CSV Shopee. |
| FR-071 | Statistik pengguna | UC-18A | AC-071a, AC-071b | users | rencana admin.reports.users + export | rencana ReportService::users | rencana halaman users | rencana test | `Planned` | Tanpa visitor tracking. |
| FR-072 | Filter laporan sesuai role | UC-18, UC-18A | AC-072a, AC-072b | orders, payments, stock_movements, custom_pos | rencana filter + role middleware | rencana ReportService | rencana filter | rencana test | `Planned` | Belum ada kode. |
| FR-073 | Pusat notifikasi web | UC-26 | AC-073a, AC-073b | orders, order_status_logs, notifications | GET/POST notifikasi → NotificationController | OrderStatusChanged; RefundStatusChanged | notifications/index | NotificationCenterTest; OrderNotificationTest | `Implemented` | Hanya pembeli berakun. |
| FR-074 | Tombol WhatsApp CS | UC-07 | AC-074a | orders, order_status_logs, notifications | Config ada, route/helper belum | rencana WhatsAppLink | rencana tombol pesanan | — | `Planned` | Belum ada kode/test. |
| FR-075 | Simpan satu alamat default | UC-10 | AC-075a, AC-075b | addresses, orders | Tidak ada route alamat; CheckoutController | Logika di CheckoutController | checkout/address-form | CartCheckoutUiTest; CheckoutServiceTest | `Partial` | Tidak ada halaman/route kelola alamat. |
| FR-077 | Logout dan akhiri sesi | UC-01C | AC-077a, AC-077b | users/sessions | POST /logout → AuthController | Auth::logout; session invalidate | layouts storefront/admin | AuthTest | `Implemented` | Redirect home, bukan login (deviasi kecil). |
| FR-078 | Ubah produk/varian/harga/foto/status | UC-11 | AC-078a, AC-078b | products, product_colors, product_variants, product_images | PUT products/{product}; variants; images; deactivate | StockService (stok) | admin/products/edit; partials | AdminProductTest; ProductImageStorageTest | `Partial` | Update sukses belum diuji; mapping dokumen kosong. |
| FR-079 | Ubah qty keranjang | UC-03 | AC-079a | cart_items, product_variants | PATCH /keranjang/{cartItem} | CartService update/updateGuest | cart/item | CartServiceTest; CartCheckoutUiTest | `Implemented` | Qty min 1, <= stok. |
| FR-080 | Hapus item keranjang | UC-03 | AC-080a | cart_items, product_variants | DELETE /keranjang/{cartItem}; /keranjang | CartService remove/clear | cart/item | CartServiceTest; CartCheckoutUiTest | `Implemented` | Milik user/session lain 404. |
| FR-081 | Hitung ulang harga keranjang | UC-03 | AC-081a | cart_items, product_variants | GET /keranjang | CartItem unit_price/line_total | cart/index | CartServiceTest | `Implemented` | AC-081a belum diuji dengan mutasi harga. |
| FR-082 | Tolak bukti transfer dengan alasan | UC-06 | AC-082a | payments, integration_logs | POST admin/payments/{payment}/reject | PaymentService::rejectManual | admin/payments/show | PaymentServiceTest; PaymentFlowTest | `Implemented` | Status tetap PENDING; alasan tersimpan. |
| FR-083 | Update nomor resi | UC-14 | AC-083a | shipments, integration_logs | POST shipment (resi saat create) | ShippingService::attachManualTracking | admin/orders/shipment | ShippingServiceTest | `Partial` | Tidak ada route/UI update resi setelah ada. |
| FR-084 | Eskalasi LOST ke Admin Master | UC-14 | AC-084a | shipments, integration_logs | POST admin/shipments/{shipment}/lost | ShippingService | admin/orders/shipment | ShippingServiceTest; AdminShipmentFlowTest | `Partial` | Notifikasi/eskalasi Admin Master belum ada. |
| FR-085 | Catat perubahan status order | UC-13 | AC-085a | orders, order_status_logs | via OrderStatusService | OrderStatusService; OrderStatusLog | admin/orders/status-history; orders/status | AdminOrderTest; PaymentServiceTest; ShippingServiceTest; AutoCompleteOrdersTest | `Implemented` | Log append-only; mapping dokumen kosong. |
| FR-086 | Estimasi produksi PO | UC-15 | AC-086a | custom_pos (belum ada) | — | — | — | — | `Missing` | Belum ada. |
| FR-087 | Resi pengiriman PO | UC-15 | AC-087a | custom_pos (belum ada) | — | — | — | — | `Missing` | Belum ada. |
| FR-088 | Import CSV stok Shopee | UC-17 | AC-088a, AC-088b | shopee_imports, orders (belum ada) | — | Konstanta ledger ada, importer belum | — | — | `Missing` | Menunggu format CSV. |
| FR-089 | Export laporan sesuai filter | UC-18, UC-18A | AC-089a..c | orders, payments, stock_movements, custom_pos | rencana *.export | rencana *ForExport + fputcsv + audit | rencana tombol export | rencana test | `Planned` | CSV, bukan PDF/Excel. |
| FR-090 | Batasi akses laporan | UC-18, UC-18A | AC-090a | orders, payments, stock_movements, custom_pos | rencana role middleware | rencana ReportService/Request | rencana menu Laporan | rencana test | `Planned` | Sales/users Master; stock Admin/Master. |
| FR-091 | Pakai alamat default saat checkout | UC-10 | AC-091a | addresses, orders | GET/POST /checkout | CheckoutService | checkout/address-form | CartCheckoutUiTest; CheckoutServiceTest | `Implemented` | Alamat default mengisi form dan snapshot. |
| FR-092 | Konsumsi reservasi saat bayar | UC-05 | AC-018b, AC-092a, AC-092b | payments, stock_reservations | via PaymentService/webhook/admin | PaymentService; OrderStatusService; StockService | payments/show; orders/status | PaymentServiceTest; StockLedgerTest; AdminOrderTest; PaymentWebhookTest; CriticalPathE2ETest | `Implemented` | Idempotent; AC-018b menaut ke FR-092. |
| FR-093 | Lepas reservasi saat gagal/expired | UC-22 | AC-093a, AC-093b | payments, stock_reservations | payments:expire; webhook; reservations:release-expired | ExpirePayments; PaymentService; OrderStatusService; StockService | — | PaymentServiceTest; PaymentExpiryTest; ReservationLifecycleTest | `Partial` | AC-093a belum persis: markFailed tidak langsung melepas reservasi. |

## 5. 15 gap paling penting

| # | Gap | FR | Risiko | Bukti | Rekomendasi |
|---:|---|---|---|---|---|
| 1 | Custom PO belum ada | FR-042..052, FR-086, FR-087 | Tinggi; fitur inti hilang, memblokir laporan PO | Tidak ada migration/route/service/UI/test; nav placeholder | Kunci DP, buat schema/service/UI/test |
| 2 | CSV Shopee belum ada | FR-063..066, FR-088 | Tinggi; stok web vs Shopee tidak bisa direkonsiliasi | Tidak ada `shopee_imports`/service; format CSV blocker | Dapatkan format final, dedupe sumber+referensi, import via StockService |
| 3 | Review belum ada kode | FR-053..057 | Sedang-tinggi; fitur pembeli hilang | Spec/plan ada; migration/model belum | Eksekusi plan reviews |
| 4 | Laporan inti belum ada | FR-067, FR-068, FR-071, FR-072, FR-089, FR-090 | Sedang-tinggi; rekap manual | Plan/spec ada; ReportService/route/view belum | Eksekusi plan reports; definisikan omzet |
| 5 | RPT-03/04 ditunda | FR-069, FR-070 | Sedang; bergantung Custom PO/CSV | Spec §7.1 | Setelah gap 1/2 |
| 6 | QRIS default 30 detik | FR-018/021/026/019/093 | Tinggi operasional; order bisa hilang | `.env.example` dan `config/payment.php` 30 detik; test mengunci 30 detik | Set 1800 detik, ubah test boundary |
| 7 | Provider asli belum siap | FR-021/022/028/031/035 | Tinggi rilis; fake gateway | `.env.example` fake; Xendit belum ada | Sandbox/KYC/key, uji nyata, matikan fake |
| 8 | LOST tidak dieskalasi | FR-084 | Tinggi; refund terlewat | Hanya `lost_at` + log; tidak ada notifikasi admin | Notifikasi Admin Master + test |
| 9 | Kartu stok/penyesuaian/threshold | FR-058, FR-060, FR-062 | Sedang-tinggi; audit stok lemah | Tidak ada UI kartu stok; note hardcoded; threshold <=3 | Halaman kartu stok, alasan wajib, config threshold |
| 10 | Resi tidak bisa diupdate | FR-083, AC-030b | Sedang; koreksi resi | Hanya create; unique index tanpa validasi ramah | Route PATCH resi + validasi/test |
| 11 | Alamat default tanpa halaman | FR-075 | Sedang; user tidak bisa kelola alamat | Hanya otomatis saat checkout | Halaman alamat atau change request resmi |
| 12 | FAILED tidak langsung lepas reservasi | FR-093 | Sedang; stok tertahan | `markFailed` hanya status | Ubah atau catat deviasi AC |
| 13 | Filter katalog belum lengkap | FR-008 | Sedang; discovery rendah | Hanya q + category | Filter warna/ukuran/ketersediaan + test |
| 14 | WhatsApp CS belum ada | FR-074 | Sedang-rendah; jalur CS hilang | Config ada, helper/route belum | Helper + tombol + test |
| 15 | Kebersihan requirement/QA | Lintas FR | Sedang; salah tafsir/acceptance | FR-076 hilang; mapping kosong; beberapa AC belum diuji; UAT belum | Crosswalk, perbaiki hitungan, tambah test, UAT |

## 6. FR implemented tetapi belum punya test relevan

| FR | Kode | Test yang ada | Yang belum |
|---|---|---|---|
| FR-078 | update produk/varian/harga/foto/status | AdminProductTest (render/validasi); ProductImageStorageTest (upload) | Test update sukses, 404, update varian/harga |

Sub-AC dari FR `Implemented` yang belum diuji eksplisit:

- FR-001: AC-001a redirect login vs kode auto-login ke katalog.
- FR-007: AC-007b varian stok 0 nonaktif.
- FR-009: pembuatan warna/varian via HTTP.
- FR-013: AC-013b field kosong.
- FR-017: AC-017b snapshot tidak berubah setelah produk diubah.
- FR-018: AC-018c konkurensi dua pembeli.
- FR-020: tampilan QRIS/VA/e-wallet.
- FR-021: AC-021c batas 30 menit; config 30 detik.
- FR-030: AC-030b resi duplikat.
- FR-035: AC-035c log gagal PDF.
- FR-077: AC-077a redirect login vs home.
- FR-081: AC-081a harga berubah setelah item masuk.

## 7. FR punya test tetapi implementasi belum lengkap

| FR | Test | Yang belum | Status |
|---|---|---|---|
| FR-008 | CatalogTest keyword | Filter warna/ukuran/ketersediaan; category belum diuji | `Partial` |
| FR-058 | StockLedgerTest; StockServiceTest | Route/controller/view kartu stok | `Partial` |
| FR-060 | AdminProductTest; StockLedgerTest | Alasan wajib; UI penyesuaian | `Partial` |
| FR-075 | CartCheckoutUiTest; CheckoutServiceTest | Halaman/route alamat default; AddressService | `Partial` |
| FR-083 | ShippingServiceTest | Update resi setelah shipment ada; validasi duplikat | `Partial` |
| FR-084 | ShippingServiceTest; AdminShipmentFlowTest | Notifikasi/eskalasi Admin Master | `Partial` |
| FR-093 | PaymentServiceTest; PaymentExpiryTest; ReservationLifecycleTest | AC-093a: lepas reservasi saat markFailed | `Partial` |

## 8. FR-076

- FR-076 tidak ada di seluruh dokumen: tidak ada definisi, mapping, AC, UC, atau backlog.
- Urutan melompat dari FR-075 ke FR-077.
- Rentang FR-001..FR-093 berisi 93 nomor, tetapi hanya **92 FR unik**.
- `RESEARCH_LOG.md` sebelumnya menulis 93 FR unik; angka yang benar adalah 92.
- Jangan mengarang isi FR-076. Perlu konfirmasi client/dosen apakah dihapus, digabung, atau nomor terlewat.

## 9. Catatan tambahan

- Mapping dokumen kosong untuk FR-078 dan FR-085; matrix mengisi dari kode.
- Deviasi kode vs AC kecil: FR-001, FR-077, FR-011, FR-041.
- `docs/implementation-plan-fase-1.md` historis; baseline aktif `plan-revisi-fase-1-2026-12-10.md`.
- Provider default fake; Xendit hanya config tanpa kelas adapter.
- Beberapa constraint DB belum dibungkus validasi ramah, misalnya resi duplikat.
- Matrix ini belum mencakup NFR dan belum diverifikasi dengan menjalankan ulang test.
