# Buyer Actions & Notifications Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Pembeli bisa membatalkan pesanan, konfirmasi terima, mengajukan refund, dan membaca notifikasi; Admin Master bisa menyetujui/menolak refund request.

**Architecture:** Aksi pembeli masuk lewat `BuyerOrderActionService`; refund request disimpan di `refunds` status `requested` dan diproses `RefundService`; notifikasi memakai tabel `notifications` bawaan Laravel. Akses akun memakai policy, akses guest memakai token/signed URL.

**Tech Stack:** Laravel 13, PHP 8.4, Blade, Tailwind, PHPUnit feature tests.

**Spec:** `docs/superpowers/specs/2026-12-10-buyer-actions-notifications-design.md`

## Global Constraints

- Branch kerja: `rework/phase-1`.
- Jangan commit `.env`, key provider, data client, vendor, atau `node_modules`.
- Semua perubahan stok lewat `StockService`/`OrderStatusService`.
- Copy UI dalam Bahasa Indonesia.
- Tidak menambah dependency baru.
- Setiap task diakhiri test + commit.
- Jangan migrasi Neon.

## Review Focus

- Guest tanpa token tidak boleh membatalkan/mengonfirmasi/mengajukan refund.
- Pembatalan `DIBAYAR` tidak boleh membuat stok kembali dua kali saat refund disetujui.
- Refund request ganda tidak boleh membuat dua baris aktif.
- Approve/reject refund hanya Admin Master aktif.
- Notifikasi hanya boleh dibaca pemiliknya.

---

### Task 1: Refund request foundation

**Files:**
- Modify: `app/Services/RefundService.php`
- Create: `app/Notifications/RefundStatusChanged.php`
- Test: `tests/Feature/RefundRequestServiceTest.php`

**Interfaces:**
- Produces:
  - `RefundService::requestCancellation(Order $order, ?User $requester = null): Refund`
  - `RefundService::request(Order $order, ?User $requester, string $type, int $amount, string $reason, ?UploadedFile $evidence = null, bool $termsAccepted = false): Refund`
  - `RefundService::approve(Refund $refund, User $admin, ?string $notes = null): void`
  - `RefundService::reject(Refund $refund, User $admin, string $notes): void`

- [ ] **Step 1: Write failing tests**

Create `tests/Feature/RefundRequestServiceTest.php` with tests:
- `test_cancellation_refund_is_requested_without_changing_payment` — paid order, call `requestCancellation`, assert refund `requested`, type `before_shipment`, amount = payment amount, payment still `PAID`, stock unchanged.
- `test_buyer_refund_request_does_not_change_payment_or_stock` — paid order, call `request` with `before_shipment`, assert refund `requested`, payment `PAID`, stock unchanged.
- `test_duplicate_active_refund_request_is_rejected` — request twice, expect `ValidationException`.
- `test_admin_master_approves_cancellation_refund_without_restocking_twice` — create paid order, cancel via `OrderStatusService` with `buyerCancel: true`, create cancellation refund, approve; assert payment `REFUNDED`, refund `processed`, stock restored once.
- `test_admin_master_approves_before_shipment_request_and_cancels_order` — requested before shipment on `DIBAYAR`, approve; assert order `DIBATALKAN`, payment `REFUNDED`, stock restored.
- `test_admin_master_rejects_request_without_refunding_payment` — reject; assert refund `rejected`, payment `PAID`.
- `test_regular_admin_cannot_approve_refund_request` — expect `AuthorizationException`.

- [ ] **Step 2: Run tests to verify failure**

Run: `php artisan test tests/Feature/RefundRequestServiceTest.php`
Expected: FAIL karena method belum ada.

- [ ] **Step 3: Implement request methods**

In `RefundService` add `requestCancellation` and `request`:
- Validate admin-independent fields.
- Cancel request requires `OrderStatus::Dibayar`, paid payment, no existing refund.
- Create `Refund` with `status = requested` dan `requested_by` (null untuk guest).
- `request` stores evidence via existing `storeEvidence`, validates type/amount/reason/T&C, and prevents existing refund.
- Do not update payment/order/stock.

- [ ] **Step 4: Implement approve/reject**

Refactor the existing `process` internals into a private `applyRefund(Refund $refund, Payment $payment, Order $order, User $admin, string $reason): void`.
- `approve` locks refund, order, payment; requires Admin Master; requires `requested`.
- If `type === before_shipment` and order status `Dibatalkan`, only mark payment `REFUNDED`, refund `processed`, without `applyOrderState`.
- Other types call `applyOrderState`.
- `reject` sets `rejected`, `reviewed_by`, `processed_at`, `notes`.
- Send `RefundStatusChanged` notification to `$order->user` in try/catch.

- [ ] **Step 5: Add notification class**

`RefundStatusChanged` via `database`, payload: `order_id`, `order_code`, `refund_id`, `status`, `title`, `body`, `url` to `orders.show`.

- [ ] **Step 6: Run tests**

Run: `php artisan test tests/Feature/RefundRequestServiceTest.php tests/Feature/RefundFlowTest.php`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Services/RefundService.php app/Notifications/RefundStatusChanged.php tests/Feature/RefundRequestServiceTest.php
git commit -m "feat: add buyer refund request workflow"
```

---

### Task 2: Buyer cancel and confirm

**Files:**
- Modify: `app/Policies/OrderPolicy.php`
- Modify: `app/Services/OrderStatusService.php`
- Create: `app/Support/OrderAccess.php`
- Create: `app/Services/BuyerOrderActionService.php`
- Create: `app/Http/Controllers/BuyerOrderActionController.php`
- Modify: `routes/storefront.php`
- Modify: `resources/views/storefront/orders/show.blade.php`
- Test: `tests/Feature/BuyerOrderActionTest.php`

**Interfaces:**
- Produces:
  - `OrderAccess::authorize(Request $request, Order $order): ?User`
  - `BuyerOrderActionService::cancel(Order $order, ?User $actor = null): Order`
  - `BuyerOrderActionService::confirm(Order $order, ?User $actor = null): Order`
- Consumes:
  - `RefundService::requestCancellation(...)` from Task 1.

- [ ] **Step 1: Write failing tests**

Create `tests/Feature/BuyerOrderActionTest.php`:
- `test_buyer_cancels_unpaid_order_and_releases_reservation`
- `test_buyer_cancels_paid_order_and_creates_refund_request` — assert order `DIBATALKAN`, stock restored, refund `requested`, payment `PAID`.
- `test_buyer_cannot_cancel_after_packed` — status `DIKEMAS` -> redirect/error, status unchanged.
- `test_other_buyer_cannot_cancel_order` — 404.
- `test_guest_can_cancel_with_token` — guest order, token, 302.
- `test_guest_cannot_cancel_without_token` — 404.
- `test_buyer_confirms_delivered_order` — `DIKIRIM` -> `SELESAI`.
- `test_buyer_cannot_confirm_before_delivered` — `DIPENDING` -> error.
- `test_guest_can_confirm_with_token`.

- [ ] **Step 2: Run tests to verify failure**

Run: `php artisan test tests/Feature/BuyerOrderActionTest.php`
Expected: FAIL route/method belum ada.

- [ ] **Step 3: Implement policy and status service**

`OrderPolicy::cancel` allow only `MENUNGGU_PEMBAYARAN` and `DIBAYAR`.
`OrderStatusService::change` add `bool $buyerCancel = false`; when true require `$to === Dibatalkan` and `$from` in `[MenungguPembayaran, Dibayar]`, bypass normal transition check but keep stock sync.
For `Dibayar`, `syncStock` restocks order items because `$from->isAwaitingPayment()` false and `$cancelling` true.

- [ ] **Step 4: Implement OrderAccess**

Account: require `order.user_id === user.id`, else 404.
Guest: accept valid signature or `token` query/input matching `guest_access_token_hash`.
Return user or null.

- [ ] **Step 5: Implement BuyerOrderActionService and controller**

`cancel`:
- Allowed statuses `MenungguPembayaran`, `Dibayar`.
- If `Dibayar`, create refund request inside transaction via `RefundService::requestCancellation`, then `OrderStatusService::change(..., buyerCancel: true)`.
- If unpaid, just change status.
`confirm`: require `Dikirim`, change to `Selesai`.
Controller authorizes via `OrderAccess`, calls service, redirects back with status message.

- [ ] **Step 6: Add routes and UI**

Routes:
```php
Route::post('/pesanan/{order:order_code}/batal', [BuyerOrderActionController::class, 'cancel'])->name('orders.cancel');
Route::post('/pesanan/{order:order_code}/terima', [BuyerOrderActionController::class, 'confirm'])->name('orders.confirm');
```
On order show: show cancel button for allowed statuses and confirm button for `DIKIRIM`; guest forms include `?token=...`.

- [ ] **Step 7: Run tests**

Run: `php artisan test tests/Feature/BuyerOrderActionTest.php tests/Feature/OrderLifecycleServiceTest.php`
Expected: PASS.

- [ ] **Step 8: Commit**

```bash
git add app/Policies/OrderPolicy.php app/Services/OrderStatusService.php app/Support/OrderAccess.php app/Services/BuyerOrderActionService.php app/Http/Controllers/BuyerOrderActionController.php routes/storefront.php resources/views/storefront/orders/show.blade.php tests/Feature/BuyerOrderActionTest.php
git commit -m "feat: add buyer cancel and confirm actions"
```

---

### Task 3: Buyer refund form and admin review UI

**Files:**
- Create: `app/Http/Controllers/RefundRequestController.php`
- Create: `resources/views/storefront/orders/refund.blade.php`
- Modify: `routes/storefront.php`
- Modify: `app/Http/Controllers/Admin/OrderController.php`
- Modify: `routes/admin.php`
- Modify: `resources/views/admin/orders/partials/refund.blade.php`
- Modify: `resources/views/storefront/orders/show.blade.php`
- Test: `tests/Feature/RefundRequestUiTest.php`

**Interfaces:**
- Consumes:
  - `RefundService::request(...)`, `approve(...)`, `reject(...)` from Task 1.
  - `OrderAccess::authorize(...)` from Task 2.

- [ ] **Step 1: Write failing tests**

`tests/Feature/RefundRequestUiTest.php`:
- `test_buyer_can_open_refund_form_for_paid_order`
- `test_buyer_can_submit_refund_request` — assert `refunds` requested, payment still `PAID`.
- `test_refund_form_requires_evidence_for_after_delivery`
- `test_duplicate_refund_request_is_rejected_by_ui`
- `test_admin_master_can_approve_request_from_order_page`
- `test_admin_master_can_reject_request_with_note`
- `test_regular_admin_cannot_approve_request`
- `test_guest_can_submit_refund_request_with_token`

- [ ] **Step 2: Run tests to verify failure**

Run: `php artisan test tests/Feature/RefundRequestUiTest.php`
Expected: FAIL route/view belum ada.

- [ ] **Step 3: Implement buyer controller and view**

`RefundRequestController::create` shows form with computed type and default amount.
`store` validates `reason`, `amount`, optional `evidence`, `terms`; auto type; calls `RefundService::request`; redirects to order show.
Blade form includes order summary, reason, amount, evidence, T&C checkbox, token for guest.

- [ ] **Step 4: Add admin approve/reject**

`Admin\OrderController::approveRefund(Request, Order, Refund, RefundService)` and `rejectRefund(...)`.
Routes:
```php
Route::post('orders/{order}/refund/{refund}/approve', ...)->name('orders.refund.approve');
Route::post('orders/{order}/refund/{refund}/reject', ...)->name('orders.refund.reject');
```
Admin refund partial: for each `requested` refund show Setujui/Tolak forms; hide direct refund form when active request exists.

- [ ] **Step 5: Add buyer button**

On order show, show “Ajukan refund” when eligible and no active refund; link to `orders.refund.create` with token.

- [ ] **Step 6: Run tests**

Run: `php artisan test tests/Feature/RefundRequestUiTest.php tests/Feature/RefundFlowTest.php`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/RefundRequestController.php resources/views/storefront/orders/refund.blade.php routes/storefront.php app/Http/Controllers/Admin/OrderController.php routes/admin.php resources/views/admin/orders/partials/refund.blade.php resources/views/storefront/orders/show.blade.php tests/Feature/RefundRequestUiTest.php
git commit -m "feat: add buyer refund request and admin review"
```

---

### Task 4: Buyer notifications

**Files:**
- Create: `app/Http/Controllers/NotificationController.php`
- Create: `resources/views/storefront/notifications/index.blade.php`
- Modify: `routes/storefront.php`
- Modify: `resources/views/layouts/storefront.blade.php`
- Test: `tests/Feature/NotificationCenterTest.php`

**Interfaces:**
- Consumes: `RefundStatusChanged` from Task 1 and `OrderStatusChanged` existing.

- [ ] **Step 1: Write failing tests**

`tests/Feature/NotificationCenterTest.php`:
- `test_buyer_sees_only_own_notifications`
- `test_buyer_can_mark_notification_as_read`
- `test_buyer_can_mark_all_notifications_as_read`
- `test_guest_is_redirected_from_notifications`
- `test_order_status_change_creates_notification`
- `test_refund_approval_creates_notification`

- [ ] **Step 2: Run tests to verify failure**

Run: `php artisan test tests/Feature/NotificationCenterTest.php`
Expected: FAIL route/view belum ada.

- [ ] **Step 3: Implement controller and routes**

Routes in `auth,role:buyer` group:
```php
Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'read'])->name('notifications.read');
Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
```
Controller: paginate own notifications, mark one read by id, mark all unread read.

- [ ] **Step 4: Add view and header link**

View lists title/body/time, unread styling, link to order, buttons mark read/all.
Header for authenticated buyer: “Notifikasi” + unread badge.

- [ ] **Step 5: Run tests**

Run: `php artisan test tests/Feature/NotificationCenterTest.php tests/Feature/OrderNotificationTest.php`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/NotificationController.php resources/views/storefront/notifications/index.blade.php routes/storefront.php resources/views/layouts/storefront.blade.php tests/Feature/NotificationCenterTest.php
git commit -m "feat: add buyer notification center"
```

---

### Task 5: End-to-end and regression

**Files:**
- Create: `tests/Feature/BuyerSelfServiceE2ETest.php`
- Modify: `docs/decisions.md` (add decisions for buyer cancellation/refund request)
- Modify: `Handoff Document/context-handoff.md` (outside repo, optional)

- [ ] **Step 1: Write E2E test**

Flow guest:
1. add to cart, checkout, pay manual via admin verify;
2. guest cancels with token;
3. assert order `DIBATALKAN`, stock restored, refund `requested`, payment `PAID`;
4. Admin Master approves refund;
5. assert payment `REFUNDED`, refund `processed`, stock unchanged from after cancellation;
6. guest confirms another delivered order with token;
7. akun pembeli membuka halaman notifikasi dan melihat notifikasi order/refund (bagian terpisah dari flow guest).

- [ ] **Step 2: Run full suite**

Run: `php artisan test`
Expected: all pass.

- [ ] **Step 3: Pint**

Run: `vendor\bin\pint --dirty`
Expected: no errors.

- [ ] **Step 4: Update decisions**

Add:
- Buyer cancel allowed at `MENUNGGU_PEMBAYARAN` and `DIBAYAR`.
- Paid cancellation immediately cancels order, restocks, creates `before_shipment` refund request.
- Refund request requires Admin Master approval.
- Notifications are database-only for account buyers.

- [ ] **Step 5: Commit**

```bash
git add tests/Feature/BuyerSelfServiceE2ETest.php docs/decisions.md
git commit -m "test: cover buyer self-service critical path"
```
