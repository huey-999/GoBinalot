# GoBinalot

GoBinalot is a PHP-based restaurant ordering and admin management prototype for a Filipino food brand focused on traditional binalot meals and home-style dishes.

## Project status

This project is a working mid-stage build with a usable front-end, PHP backend, and session-based user flow. The app includes:

- Public home and storefront views
- Login and registration flow
- Session-based authentication and redirection
- Admin/customer role-based page routing
- Dashboard, menu, order, payment, report, and settings screens
- Password reset / account recovery flow (forgot password → email reset link → set new password)
- Bootstrap 5 + custom styling and JavaScript interactions
- Menu/category/address management actions tied to PHP processing logic
- Customer cart, checkout summary, and saved-address flow
- Customer ordering flow: cart → checkout (Delivery/Pickup) → place order → GCash payment (QR + receipt upload) → order tracking
- Admin order management: dynamic order table, view-order modal, inline GCash payment verification (approve/reject), status updates
- Admin payment verification page: dynamic queue, receipt viewing, approve/reject with reasons
- Admin delivery management: dynamic delivery table, rider assignment, delivery status updates, delivery history tracking
- Rider dashboard: assigned deliveries, status updates, delivery details
- Shared modal includes (`gcash_modal.php`, `payment_receipt_modal.php`)

The app is not yet production-ready (delivery management, reports, notifications, and security hardening remain), but the ordering and payment-verification workflows are functional end-to-end.

## Recent fixes (customer ordering flow)

- Fixed missing closing braces in `css/style.css` and `js/script.js` that broke parsing.
- Fixed PHP syntax error in `gb/binalot_menus.php`.
- Category filter pills and search bar now filter menu items by category/name/description.
- Empty-state message centers correctly when all items are filtered out.
- Fixed `Uncaught ReferenceError: $ is not defined` on public pages by loading jQuery in `includes/header.php` before `script.js`.
- Checkout summary shows an itemized list (names, quantities, subtotals) and updates `Items` count correctly.
- "Proceed to Checkout" button is visually disabled and does not open the modal when the cart is empty; modal "Place Order" button is also disabled when empty.
- Checkout modal customer name shows first + last name as printed text instead of an editable input field.
- "Default" saved-address badge styling is confined to the badge span only.

## Recent additions (ordering & payment flow)

- Customer ordering: cart → checkout (Delivery/Pickup) → place order with server-side totals and item snapshots → GCash payment (QR + receipt upload) → order tracking (`gb/my_orders.php`).
- `order_type` persisted (0 = Pickup, 1 = Delivery); delivery fee = 0 for Pickup.
- GCash payment modal shared include (`includes/gcash_modal.php`) with polished styling.
- Admin order management (`gb/orders.php`): dynamic table, stat cards, view-order modal with items/totals/status, inline GCash verification, status updates.
- Admin payment verification (`gb/payments.php`): dynamic queue, receipt viewing, approve/reject with reasons.
- Shared receipt modal include (`includes/payment_receipt_modal.php`) reused by payments and orders.
- `get_order_items` and `get_order_payment` endpoints (role-aware ownership checks).

## Recent additions (delivery & rider workflow)

- Admin delivery management (`gb/deliveries.php`): dynamic table with rider assignment.
- Rider dashboard (`gb/my_deliveries.php`): assigned deliveries, status updates, delivery details.
- Rider "Cancel Delivery" opens a confirmation modal containing the Failure Reason field (shown only on cancel).
- Rider Notes displayed as read-only text in Delivery Summary section.
- Admin order modal payment status badge capitalizes first letter (e.g., "Approved").
- Rider status section hidden when no action buttons are available.
- Admin order Actions section hidden when no status buttons/links are available.

## Recent additions (account recovery)

- Password reset flow: `forgot_password.php` (request reset link by email) → `reset_password.php` (set new password via validated token)
- Email delivery via PHPMailer (`includes/mail.php`) using SMTP constants in `includes/config.php`
- `password_resets` table (`user_id`, `token`, `expires_at`, `used_at`, `created_at`) with 1-hour token expiry and single-use revocation
- Rate-limited reset requests (max 3 per hour) with anti-email-enumeration
- Login page "Forgot Password?" link now points to `forgot_password.php`
- Account verification flow: registration sets `users.is_active = 0` and sends a 6-digit code to the user's email; unverified users log in with a correct password then land on `verify_code.php` to enter the code. `verify_account.php` still resolves legacy token links. Auto-resend skips re-sending when an unexpired code already exists. `account_verifications` table (`id`, `user_id`, `token`, `code`, `expires_at`, `used_at`, `created_at`) tracks codes with 24-hour expiry.

## Recent additions (reports)

- Reports page (`gb/reports.php`): dynamic sales/feedback queries, date-range filters, stat cards, empty-state handling, print-ready CSS
- Print-only header ("Reports & Feedbacks" + date range summary) hidden on web via `d-none d-print-block`, visible in print
- Stat boxes and rating cards display in one horizontal row in print output
- "Sales Report" and "Customer Feedback" headers restored to original positions before their tables

## What is working

- PHP page structure and navigation are organized and consistent
- Auth flow starts from `login.php`, `register.php`, and `includes/actions.php`
- Users can register and log in with password hashing via `password_hash()`
- Session data is stored for authenticated users with role-based redirect logic
- Admin screens exist under `gb/` and use a shared header/sidebar structure
- Category and menu item CRUD logic is present in `includes/actions.php`
- Menu image upload handling is implemented with validation and deduplication checks
- Customer cart, checkout, and saved-addresses flow functional
- Customer ordering flow: cart → checkout (Delivery/Pickup) → place order → GCash payment (QR + receipt upload) → order tracking (`gb/my_orders.php`)
- Admin order management: dynamic table, view-order modal, inline GCash verification, status updates (`gb/orders.php`)
- Admin payment verification: dynamic queue, receipt viewing, approve/reject (`gb/payments.php`)
- Admin delivery management: dynamic delivery table, rider assignment (`gb/deliveries.php`)
- Rider dashboard: assigned deliveries, status updates, delivery details (`gb/my_deliveries.php`)
- Rider cancel delivery with confirmation modal containing Failure Reason field
- Rider Notes displayed as read-only text in Delivery Summary
- Admin notification bell with real-time order-status alerts (picked up, out for delivery, delivered)
- Customer feedback submission with activity logging, plus ratings/comments table on the admin reports page
- About Us page updated with full Binalot Sa Bukid history on `index.php`

## What still needs cleanup before the app is considered complete

### 1. Database setup needs to be formalized
- The project still relies on a manually created MySQL database named `gobinalot`
- There is no migration or schema file in the repository yet
- Table structure for `users`, `menu_items`, `categories`, `orders`, `payments`, `addresses`, and `deliveries` should be documented and versioned

### 2. Auth and authorization are still basic
- Login and registration work at a functional level, but role enforcement is still minimal
- Access checks exist, but they are not yet centrally enforced across all protected pages
- Session hardening should be improved before production use

### 3. Demo/static data still exists in some modules
- Several admin pages are UI-focused and still resemble placeholders rather than fully connected workflow screens
- Some content and business actions still assume data exists without graceful fallback handling
- Payment, orders, and delivery pages should be verified for real workflow logic rather than mock/demo behavior

### 4. Error handling should be more consistent
- Database connection errors are printed directly in `includes/config.php`
- Some actions fail with generic messages, but there is no centralized logging or error layer
- Invalid form submissions and edge cases should be consistently validated and reported

### 5. File upload and media handling needs stricter review
- Image uploads are present and generally validated (mime type + SHA-1 dedup)
- Uploaded files should be further restricted to approved directories and naming conventions
- Unused images cleanup is implemented, but global validation and file security should be checked across admin flows

### 6. Testing and validation are still missing
- No automated tests are present for auth, menu updates, category management, or order processing
- The app should be verified against a clean database setup before release

## Tech stack

- PHP
- HTML
- CSS
- JavaScript
- Bootstrap 5
- Font Awesome
- MySQL / PDO
- PHPMailer (password reset email delivery)
- XAMPP / Apache local environment

## Current app structure

```text
GoBinalot/
├── gb/
│   ├── binalot_menus.php
│   ├── dashboard.php
│   ├── deliveries.php
│   ├── menus.php
│   ├── my_deliveries.php
│   ├── my_orders.php
│   ├── orders.php
│   ├── payments.php
│   ├── profile.php
│   ├── reports.php
│   └── settings.php
├── sql/
│   └── schema.sql
├── css/
│   └── style.css
├── img/
│   └── menu/
├── includes/
│   ├── actions.php
│   ├── admin_footer.php
│   ├── admin_header.php
│   ├── auth.php
│   ├── config.php
│   ├── footer.php
│   ├── gcash_modal.php
│   ├── header.php
│   ├── payment_receipt_modal.php
│   └── sidebar.php
├── js/
│   ├── action.js
│   └── script.js
├── index.php
├── login.php
├── logout.php
├── register.php
├── README.md
├── GoBinalot_Current_Project_Progress.md
├── GoBinalot_Final_Project_Plan.md
└── .
```

## Local setup

1. Install XAMPP or any PHP + MySQL environment.
2. Place the project in your server folder, usually:
   - `C:/xampp/htdocs/GoBinalot`
3. Start Apache and MySQL in XAMPP.
4. Create a MySQL database named `gobinalot`.
5. Create the necessary schema for the main tables:
   - `users`
   - `categories`
   - `menu_items`
   - `orders`
   - `order_items`
   - `payments`
   - `password_resets`
   - `deliveries`
   - `addresses`
6. Start the app in a browser:
   - `http://localhost/GoBinalot/`

## Database connection notes

The project currently expects a MySQL connection using the settings in `includes/config.php`:

- Host: `localhost`
- Username: `root`
- Database: `gobinalot`

If the database is not yet created, the app may show connection or auth errors during login and form actions.

## Admin access

Admin screens are under the `gb/` directory.

Example:

- `http://localhost/GoBinalot/gb/dashboard.php`

A valid `users` record with role `admin` should exist for access to protected admin pages.

## Final cleanup checklist

Completed:
- [x] Customer cart, checkout, and order submission connected to real DB queries
- [x] Customer order tracking (`gb/my_orders.php`) fetches real data
- [x] Admin order management (`gb/orders.php`) fetches real data
- [x] Admin payment verification (`gb/payments.php`) fetches real data
- [x] GCash payment submission + admin verification flow implemented
- [x] Shared modal includes (`gcash_modal.php`, `payment_receipt_modal.php`)

Still to address:
- [ ] Add migration scripts for the project schema
- [ ] Remove or guard demo-only logic that assumes data always exists (dashboard still static)
- [ ] Standardize validation across all forms
- [x] Connect remaining admin workflows (deliveries, reports) to real database queries
- [x] Reports page dynamic: real sales/feedback queries, date-range filters, stat cards, empty states, print CSS
- [ ] Harden session and role-based authorization rules
- [ ] Improve centralized error logging and message handling
- [ ] Review upload storage and security for menu images and receipts
- [ ] Add tests for authentication, menu updates, and order flows
- [ ] Document all required database tables and expected columns
- [ ] Clean up placeholder content and static/demo labels in UI modules

- Add migration scripts for the project schema
- Remove or guard demo-only logic that assumes data always exists
- Standardize validation across all forms
- Connect remaining admin workflows to real database queries
- Harden session and role-based authorization rules
- Improve centralized error logging and message handling
- Review upload storage and security for menu images
- Add tests for authentication, menu updates, and order flows
- Document all required database tables and expected columns
- Clean up placeholder content and static/demo labels in UI modules

## Roadmap

Planned improvements:

- Real MySQL integration and schema documentation
- Secure authentication and session handling
- CRUD support for menu items and categories
- Order management and delivery updates
- Payment processing and reporting
- Responsive UX improvements and UI polish
- Deployment-ready configuration and environment setup

## License

This project is intended for educational and demo purposes.
