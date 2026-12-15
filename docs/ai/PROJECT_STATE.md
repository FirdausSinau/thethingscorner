# Project State - Thethingscorner

**Terakhir diperbarui:** 15 Desember 2026

**Branch:** `main` dan `rework/phase-1`

**Commit terakhir:** `9811a1b` (design/plan review dan laporan)

**Test terakhir:** 330 passed, 1212 assertions

**Status:** critical path Fase 1 selesai; review dan laporan sudah direncanakan, belum diimplementasikan

## Sudah selesai

- Katalog, cart, checkout, ongkir, guest checkout.
- Pembayaran manual, bukti transfer, verifikasi admin, Midtrans adapter.
- Shipment, tracking, label, LOST/RETURNED, Biteship adapter.
- Stock ledger, buffer, reservasi, backfill saldo awal.
- Refund dan buyer self-service.
- Privacy, consent, audit admin, security headers.
- Notifikasi database.
- Guard `DIBAYAR` wajib payment `PAID`.
- Schema Neon sinkron; data stok dan payment sudah dibersihkan.
- Smoke test guest, pembeli, dan admin lulus.

## Sedang dikerjakan

- Sistem dokumen AI: `AGENTS.md`, `docs/ai/`, `docs/research/`.
- Inventaris 36 skill agent.
- Traceability FR-001..FR-093.
- Deep dive riset fase 0-2.

## Belum diimplementasikan

- Review produk (FR-053..FR-057): desain dan plan sudah ada.
- Laporan penjualan, kartu stok, statistik pengguna (FR-067, FR-068, FR-071, FR-072, FR-089, FR-090): desain dan plan sudah ada.
- Custom PO (FR-042..FR-052).
- Import/export CSV Shopee (FR-063..FR-066, FR-088).
- Laporan PO dan rekonsiliasi Shopee (FR-069, FR-070): menunggu Custom PO dan CSV Shopee.
- Provider asli Midtrans/Biteship dan Xendit fallback.
- UAT staging dan deploy.

## Blocker

- Sandbox key Midtrans/Biteship, KYC, rekening, origin area, aktivasi kurir.
- T&C refund, privacy policy final, retensi, DPO.
- Format CSV Shopee.
- Nilai `stock_buffer`.
- Definisi omzet bruto/neto.

## Catatan data

- Order 7 total `999999999` adalah data uji lama; bersihkan sebelum UAT.
- `stock_buffer` semua varian masih 0.
- Semua order berstatus bayar sudah punya payment record.

## Next step

1. Selesaikan batch 1 dokumen AI: katalog skill, traceability, riset 0-2.
2. Review hasil dengan user.
3. Deep dive fase 3-9.
4. Susun final `OPERATING_GUIDE`, `SKILL_CATALOG`, `TRACEABILITY`.
5. Kembali ke implementasi review dan laporan setelah sistem dokumen disetujui.
