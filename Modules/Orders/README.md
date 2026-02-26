# Orders Module

## Overview

Orders is the **master** domain; **Invoices** and **Shipments** are derived entities tied to an order. The module supports partial invoicing and partial shipping, multi-store (`store_id` per order), and full audit logging for status changes.

## Architecture

- **Order** – Master entity: status, customer snapshot, addresses, totals, `placed_at`, `paid_at`, `delivered_at`, `payment_status`, `shipment_status`.
- **OrderItem** – Snapshot per line: `qty_ordered`, `qty_invoiced`, `qty_shipped`, `qty_refunded` (never exceed `qty_ordered`).
- **OrderStatusHistory** – Audit log: every status change and note (actor, action, from/to status, note, IP, `created_at`).
- **Invoice** – Derived from order: `createInvoice(order, [order_item_id => qty])`; invoice number generated per store/year.
- **Shipment** – Derived from order: `createShipment(order, [order_item_id => qty], carrier/tracking)`; timeline in `shipment_events`.

## Business Rules

- **Partial invoicing / shipping**: `qty_invoiced` and `qty_shipped` must never exceed `qty_ordered` per line. Enforced in `InvoiceService::createInvoice()` and `ShipmentService::createShipment()`.
- **Status history**: Every order status change and support note is recorded in `order_status_histories` (user, action, old/new status, note, IP).
- **Shipment timeline**: Each status or tracking update is recorded in `shipment_events`.

## Permissions

- **orders.view** – View orders, invoices, shipments (list and detail).
- **orders.manage** – Create invoices/shipments, update order/shipment status, download/send invoice.
- **orders.add_note** – Add a note to order history (e.g. support).

**Roles (typical):**

- **Admin / Manager**: `orders.view` + `orders.manage` (full access).
- **Support**: `orders.view` + `orders.add_note` (read-only + add notes).

Permissions are registered in `Database\Seeders\RolesAndPermissionsSeeder` and assigned to Admin by default.

## Admin UI

- **Orders list** (`/admin/orders`): Filters (status, store, date range, payment/shipment status), sort, pagination, Export CSV.
- **Order detail** (`/admin/orders/{id}`): Tabs – Overview, Items, Payment, Invoices, Shipments, History/Notes.
  - **Invoices tab**: List; “Create invoice” (select items/qty); Download PDF; Send to customer.
  - **Shipments tab**: List; “Create shipment” (items/qty, carrier, tracking); update tracking and status; view timeline from `shipment_events`.
  - **History tab**: All `order_status_histories` entries; “Add note” (for users with `orders.add_note` or `orders.manage`).

## Frontend (My Account)

- **List**: `/account/orders` – Orders for the current user (matched by `customer.email`).
- **Detail**: `/account/orders/{order_number}` – Items, invoices (download PDF), shipments (tracking + timeline).

Invoice download for customers: `/account/orders/{order_number}/invoices/{invoice}/download` (authorized by order ownership).

## Services

- **OrderService**: `create()`, `updateStatus()`, `cancel()`, `recalculateTotals()`, `addNoteToHistory()`. All status changes and cancel write to `order_status_histories`; `updateStatus(..., delivered)` sets `order.delivered_at`.
- **InvoiceService**: `createInvoice(Order, [order_item_id => qty])` – validates qty, creates invoice + invoice items, increments `qty_invoiced`.
- **ShipmentService**: `createShipment(Order, [order_item_id => qty], data)`, `updateTracking()`, `updateStatus()`, `recordEvent()` – validates qty, creates shipment + shipment items and events.

## Review Email Automation (Reviews module)

When an order becomes **delivered**, `CreateReviewInvitationsOnOrderDelivered` creates review invitations per product. Invitations are sent by the daily command `reviews:send-due-invitations` (7 days after delivery). Token TTL is 30 days (`reviews.invitation_token_ttl_days`). Order must have `delivered_at` set (done in `OrderService::updateStatus` when status is `delivered`).

## Tests

- **OrderInvoiceShipmentValidationTest**: Cannot invoice/ship more than ordered; can invoice/ship up to ordered.
- **OrderStatusHistoryTest**: Status change and cancel write to `order_status_histories` with correct action/from/to/note.
- **OrderPermissionTest**: Admin can view and update; support can view and add note but not update status.

Run: `php artisan test --testsuite=Orders`

## Extension Points

- **PDF generation**: Invoice PDF is optional; store path in `invoices.pdf_path`. Hook in controller or listen for a custom `InvoiceCreated` event.
- **Invoice email**: “Send to customer” triggers a placeholder; implement via job/event and link from `InvoiceController::send()`.
- Eventi: `OrderPlaced`, `OrderStatusChanged`, `OrderCancelled` (existing).
