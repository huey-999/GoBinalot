## Plan: Implement Forgot Password feature with PHPMailer email delivery

### Goal
Add a password reset flow: user clicks "Forgot Password?" on login page → enters email → receives a time-limited reset link via email → clicks link → enters new password → logs in with new password.

### Decisions made (from user input)
- **Delivery**: Email via PHPMailer (user has SMTP credentials ready)
- **SMTP**: User will provide host, port, username, password
- **Scope**: All roles (customer, admin, rider) — single users table, single login page
- **Token expiry**: 1 hour (3600 seconds)
- **Rate limit**: Max 3 reset requests per email per hour
- **Token storage**: New `password_resets` table (cleaner than adding columns to users)

### Database change: new `password_resets` table
```sql
CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_password_resets_user` (`user_id`),
  KEY `idx_password_resets_token` (`token`),
  CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
```

### PHPMailer setup
- Download PHPMailer (composer or manual ZIP extract into `vendor/phpmailer/phpmailer/` or `includes/phpmailer/`)
- Add SMTP config to `includes/config.php` (host, port, username, password, encryption, from_email, from_name)
- Helper function `sendResetEmail($to, $token, $userName)` in `includes/actions.php` or a new `includes/mail.php`

### Files to create

**1. `forgot_password.php`** (root)
- Email input form
- POST to `includes/actions.php` with `form_type = 'forgot_password'`
- Reuses existing toast notification pattern
- Link back to login page

**2. `reset_password.php`** (root)
- URL: `reset_password.php?token=xxx`
- Validates token: exists, not expired (`expires_at > NOW()`), not used (`used_at IS NULL`)
- New password input form (with confirmation)
- POST to `includes/actions.php` with `form_type = 'reset_password'` + hidden token field
- On success: redirect to `login.php` with success toast

### Files to modify

**3. `login.php`** (line 47)
- Change `<a href="#">` to `<a href="forgot_password.php">`

**4. `includes/actions.php`** — add two form handlers:

`form_type === 'forgot_password'`:
- Get email from POST
- Validate email exists in `users` table AND `is_active = 1` AND `deleted_at IS NULL`
- Check rate limit: count `password_resets` for this user in last hour; if >= 3, reject
- Invalidate any existing unused tokens for this user (set `used_at = NOW()`)
- Generate token: `bin2hex(random_bytes(32))`
- Insert into `password_resets` (user_id, token, expires_at = NOW() + INTERVAL 1 HOUR)
- Send email via PHPMailer with link: `http://localhost/GoBinalot/reset_password.php?token=xxx`
- Set toast: "Password reset link sent to your email" (always show success, even if email not found — prevent email enumeration)
- Redirect to `login.php`

`form_type === 'reset_password'`:
- Get token from POST (hidden field) + new password + confirm password
- Validate token: `SELECT * FROM password_resets WHERE token = :token AND used_at IS NULL AND expires_at > NOW()`
- Join users to get user_id; verify user is active
- Validate new password: not empty, matches confirmation, minimum length (e.g., 6 chars)
- Update `users.password = password_hash(new_password)` for the user_id
- Mark token as used: `UPDATE password_resets SET used_at = NOW() WHERE token = :token`
- Optionally revoke all other unused tokens for this user
- Set toast: "Password reset successful. Please log in with your new password."
- Redirect to `login.php`

**5. `includes/config.php`** — add SMTP config constants:
```php
define('SMTP_HOST', '...');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '...');
define('SMTP_PASSWORD', '...');
define('SMTP_ENCRYPTION', 'tls'); // or 'ssl'
define('MAIL_FROM_EMAIL', '...');
define('MAIL_FROM_NAME', 'Binalot sa Bukid');
```

**6. `includes/mail.php`** (new) — PHPMailer helper:
```php
function sendResetEmail($toEmail, $toName, $token): bool
```
- Instantiates PHPMailer, sets SMTP config, builds HTML email with reset link
- Returns true/false

### Edge cases to handle
- Email not found: still show success message (prevent email enumeration)
- Token already used: show error "This reset link has already been used"
- Token expired: show error "This reset link has expired. Please request a new one."
- User not active: show generic success or error
- Password too short / mismatch: show validation error
- Concurrent reset requests: invalidate old tokens when new one requested

### Validation checklist
1. `php -l` passes on all modified/created PHP files
2. `forgot_password.php` loads and submits
3. Email arrives with valid reset link
4. Clicking link loads `reset_password.php?token=xxx` with valid form
5. Wrong/expired token shows error
6. Successful reset redirects to login with toast
7. User can log in with new password
8. Rate limiting blocks 4th+ request in an hour

### Out of scope
- SMTP credential values (user will supply)
- Remember me / auto-login after reset
- Two-factor authentication integration
- Password complexity rules beyond minimum length
