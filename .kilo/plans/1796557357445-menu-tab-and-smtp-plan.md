# Plan: Fix SMTP warnings + auth-page styling + menu tab regression

## Status

- **SMTP redefinition warnings** — FIXED already (code-agent turn). `includes/config.php:9-17` now guards SMTP `define()` calls with `if (!defined('SMTP_HOST'))`; `includes/header.php:3` and `includes/admin_header.php:3` changed to `include_once 'config.php'`. All three PHP files pass `php -l`.
- **Forgot password feature** — already implemented (`forgot_password.php`, `reset_password.php`, `includes/mail.php`, handlers in `includes/actions.php`, `password_resets` table in DB, SMTP constants in config.php, `login.php` forgot link).

## New issues reported by user

**Issue C — forgot_password.php styling doesn't match login.php/register.php:**
- `forgot_password.php:14` uses `<main class="main-content">`. `.main-content` is a dashboard-style block (`css/style.css:1043`) — wrong padding/width/button sizing for an auth page → page looks off (oversized pill button, wrong card width).
- `login.php:13` uses `<main class="login-container">`; `register.php:13` uses `<main class="register-container">`. Those are styled for auth cards (`css/style.css:49-875`).
- Fix: change `forgot_password.php` `<main class="main-content">` → `<main class="login-container">`.

**Issue D — JS menu tabs no longer selectable (regression from prior code-agent change):**
- Prior change wrapped `js/script.js` section 2 ("INTERACTIVE MENU FILTERING SYSTEM", lines 191-233) in `document.addEventListener('DOMContentLoaded', ...)`. This broke category tab clicks — "All" stays selected, clicking other categories does nothing.
- Root cause: section 2 was WORKING at top level because `script.js` loads at end of body (`includes/footer.php:95`, no `defer`), so DOM elements already exist when it runs. Wrapping in DOMContentLoaded introduced the regression.
- Fix: revert section 2 back to top-level (remove the DOMContentLoaded wrapper), restoring the exact original working logic.
- Requirement "All selected on reload/F5" is already satisfied: `index.php:60` hardcodes `<button class="nav-link active" data-filter="all">All</button>`, and `updateMenuEmptyState('all')` runs at top level on load to hide the empty state while items exist.

## Files to modify (implementation-capable agent)

1. `forgot_password.php:14` — `<main class="main-content">` → `<main class="login-container">`.
2. `js/script.js` (lines 191-233) — revert section 2 from `DOMContentLoaded`-wrapped back to top-level (original working logic), keeping `updateMenuEmptyState('all')` call. Do NOT add any listener wrapper.

## Verification / Validation

- Load `forgot_password.php` → confirm styling matches `login.php`/`register.php` (same card width, button sizing, centering); no PHP warnings.
- Load `index.php` → confirm "All" tab active on load; clicking other category tabs filters items; "No available menu items in this category right now." does NOT appear while items visible; empty-state appears only when a category has no items.
- `gb/binalot_menus.php` → confirm "All" filter pill active by default.
- Run `php -l` on `forgot_password.php`.

## Open questions / risks

- SMTP credential values (`SMTP_HOST`, `SMTP_USERNAME`, etc.) are empty strings — email sending won't work until credentials populated; out of scope for this plan.
