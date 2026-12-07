# GoBinalot — Pickup Order Workflow Enhancement Plan

## Problem
Pickup orders currently skip the delivery section properly, but:
1. The Delivery section (Rider, Dispatched, ETA, Delivered) still renders in both customer and admin order detail modals for pickup orders — it should be hidden.
2. Pickup orders jump directly from `Preparing` to `Completed` — there's no intermediate "Ready for Pickup" status so the customer knows when the order is ready.
3. Admin can mark a pickup order `Completed` directly from `Preparing` — should require `Ready for Pickup` first (i.e., only after the customer has picked up).

## Desired Pickup Flow
```
Pending → Paid → Preparing → Ready for Pickup → Completed
```

- Admin moves `Preparing` → `Ready for Pickup` (new admin action "Mark Ready for Pickup")
- Admin (or customer confirmation) moves `Ready for Pickup` → `Completed` only after pickup
- Customer sees "Ready for Pickup" in timeline and order summary
- Delivery section hidden entirely for pickup orders in both modals

## Files Affected

1. `gb/my_orders.php` — Customer order detail modal
2. `gb/orders.php` — Admin order detail modal + order action buttons
3. `includes/actions.php` — `update_order_status` handler + status restrictions

## Tasks

### Task 1 — Hide Delivery Section for Pickup Orders (Customer Modal)
**File:** `gb/my_orders.php`
**Location:** Lines 168-177 (Delivery section wrapper)
**Change:** Wrap the Delivery section (`<div class="mt-3 border rounded p-3">` containing Rider/Dispatched/ETA/Delivered + Confirm Delivery button) in a conditional so it only renders when `order.order_type !== '0'` (i.e., delivery orders only).
- Use JS: check `isDeliveryOrder` (already computed at line 433) and toggle the delivery section container.
- Also hide the "Confirm Delivery" button in the order row (line 114-118) — already gated on `order_type === 1`, verify it stays that way.

### Task 2 — Hide Delivery Section for Pickup Orders (Admin Modal)
**File:** `gb/orders.php`
**Location:** Lines 204-210 (Delivery section wrapper with id not present)
**Change:** Add an `id` to the Delivery section container (e.g., `id="orderDeliverySection"`) and hide it via JS when `isDeliveryOrder` is false. The section contains Rider/Dispatched/ETA/Delivered fields.

### Task 3 — Add "Ready for Pickup" to Timelines
**Files:** `gb/my_orders.php` line 436, `gb/orders.php` line 436-437
**Change:**
- Customer timeline (pickup): `['Pending', 'Paid', 'Preparing', 'Completed']` → `['Pending', 'Paid', 'Preparing', 'Ready for Pickup', 'Completed']`
- Admin timeline (pickup): same change.

### Task 4 — Add Badge Class for "Ready for Pickup"
**File:** `gb/orders.php` lines 290-300
**Change:** Add `'Ready for Pickup': 'bg-info text-dark'` to `orderStatusBadgeClass`.

### Task 5 — Update Admin Order Action Buttons for Pickup
**File:** `gb/orders.php` lines 362-393
**Change:**
- At `Preparing` status for pickup: Show "Mark Ready for Pickup" button (new button `btnMarkReadyForPickup`) instead of "Mark Completed".
- At `Ready for Pickup` status for pickup: Show "Mark Completed" button.
- At `Preparing` status for delivery: Keep existing behavior (Assign Rider via Delivery page).
- Add the new button HTML to `#orderActionsGroup` (line 195-199).

### Task 6 — Add Customer "Confirm Pickup" Button (Order Row)
**File:** `gb/my_orders.php` lines 114-118
**Change:** Add a new button `btn-confirm-pickup` shown when `order_type === 0` (pickup) and `orderStatus === 'Ready for Pickup'`. Mirrors the existing `btn-confirm-delivery` pattern.
- Add click handler (near line 492) that calls `confirm_pickup` AJAX endpoint.

### Task 7 — Add Status Restrictions & New Handlers
**File:** `includes/actions.php`
**Change in `update_order_status` handler (around line 1378):**
- Block `Completed` for pickup orders unless current status is `Ready for Pickup`.
- Block `Ready for Pickup` for pickup orders unless current status is `Preparing`.
- Allow `Ready for Pickup` for pickup orders from `Preparing`.
- Keep delivery order restrictions (`Out for Delivery`/`Completed` managed via Delivery page).

**New handler `confirm_pickup`** (customer confirms pickup → sets order to `Completed`):
- Customer-owned order check (user_id matches).
- Only allowed when order_type = 0 (pickup) and status = `Ready for Pickup`.
- Sets order_status = `Completed`, adds order_status_history row, creates customer notification.
- JSON response for AJAX.

**Update notification logic** (around line 1418):
- Add `Ready for Pickup` notification: "Your order GB-XXXXXX is ready for pickup."
- Update `Completed` notification wording if needed.

**Update activity log map** (around line 1429):
- Add `'Ready for Pickup' => 'order_ready_for_pickup'`.

### Task 8 — Add `confirm_pickup` Endpoint
**File:** `includes/actions.php`
Add a new `form_type === 'confirm_pickup'` block:
- CSRF validation.
- Customer authentication.
- Verify order belongs to customer, order_type = 0, status = `Ready for Pickup`.
- Update order_status to `Completed`, insert order_status_history row, create notification.

## Risks
- Existing pickup orders already in `Preparing` or `Completed` status won't have gone through `Ready for Pickup` — this is fine (new flow applies to new orders only).
- The `Completed` status restriction must not break delivery orders (which go through the Delivery page).
- Customer "Confirm Pickup" must verify order ownership to prevent customers completing others' orders.

## Validation
- Place a pickup order → verify Delivery section is hidden in customer modal.
- Admin views pickup order → verify Delivery section hidden in admin modal.
- Admin moves pickup order `Preparing` → `Ready for Pickup` → verify customer timeline shows "Ready for Pickup".
- Admin tries `Completed` from `Preparing` (pickup) → should be blocked.
- Admin moves `Ready for Pickup` → `Completed` → should succeed.
- Customer confirms pickup → order goes to `Completed`.
- Delivery orders unaffected — delivery section still shows, delivery statuses still work.

## Bug Fix — Missing Click Handler for "Mark Ready for Pickup"
**File:** `gb/orders.php`
**Location:** After the `#btnStartPreparing` click handler (around line 699).
**Root cause:** The button HTML and show/hide logic were added, but no `$(document).on('click', '#btnMarkReadyForPickup', ...)` handler was wired up, so clicking the button does nothing.
**Change:** Add a click handler mirroring `#btnStartPreparing` that calls `updateOrderStatus(order.id, 'Ready for Pickup', 'Marked ready for pickup')`:

```js
$(document).on('click', '#btnMarkReadyForPickup', function () {
  const order = currentViewOrder;
  if (!order) return;
  updateOrderStatus(order.id, 'Ready for Pickup', 'Marked ready for pickup');
});
```

**Validation:** Open a `Preparing` pickup order modal → click "Mark Ready for Pickup" → order status changes to `Ready for Pickup` without JS errors.

## New Task — Move Confirm Pickup Button from Table to Modal
**User decision:** "Confirm Pickup" replaces "Mark Completed" in admin modal for pickup orders at "Ready for Pickup" status.

**File 1:** `gb/my_orders.php` (customer side)
**Location:** Lines 119-123 (order row table)
**Change:** Remove the `btn-confirm-pickup` button from the customer order row table. Add it to the customer order details modal (`#viewOrderModal`) instead — in the Order Actions section, shown when `order_type === 0` and status is `Ready for Pickup`. Add a click handler that calls `confirm_pickup` AJAX endpoint.

**File 2:** `gb/orders.php` (admin side)
**Location:** Lines 196-199 (modal action button HTML) and lines 707-711 (click handler)
**Change:** For pickup orders at `Ready for Pickup` status, replace `#btnMarkCompleted` button with `#btnConfirmPickup` button (text "Confirm Pickup"). The click handler calls `updateOrderStatus(order.id, 'Completed', 'Confirmed pickup')`. This replaces the "Mark Completed" button for pickup orders per user decision.

**Validation:**
- Customer views pickup order at "Ready for Pickup" → "Confirm Pickup" button appears in customer modal, NOT in order row table.
- Customer clicks "Confirm Pickup" → order status changes to `Completed` without JS errors.
- Admin views pickup order at "Ready for Pickup" → "Confirm Pickup" button appears in admin modal (replacing "Mark Completed"), NOT in order table Actions column.
- Admin clicks "Confirm Pickup" → order status changes to `Completed` without JS errors.
