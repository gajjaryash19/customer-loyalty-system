# Architecture

## Directory Layout

- `config/database.php`: Loads `.env` configuration and provides a singleton `PDO` connection (`getDB()`).
- `includes/`:
  - `auth.php`: Session initialization, `currentUser()`, `requireLogin()`, `requireRole()`, `loginUser()`, `logoutUser()`.
  - `functions.php`: HTML escaping (`e()`), CSRF helpers (`csrfField()`, `verifyCsrf()`), flash messages, URL helpers, and cryptographic code generation (`generateRandomCode()`).
  - `header.php` & `footer.php`: Shared layout shell and role-aware navigation.
- `admin/`: Admin-only routes protected by `requireRole('admin')`.
- `customer/`: Customer-only routes protected by `requireRole('customer')`.
- `database/loyalty_system.sql`: Normalized InnoDB schema with foreign keys and seed data.
- `assets/`: Vanilla CSS (`style.css`) and JS (`script.js`) with zero external runtime dependencies.

## Data Model & Integrity

- **Transactional Operations**:
  - `customer/redeem-code.php` uses `BEGIN` + `SELECT ... FOR UPDATE` on `product_codes` to prevent double-redemption under concurrent requests.
  - `customer/rewards.php` locks both `users` and `rewards` rows before deducting points, decrementing stock, and issuing a coupon.
  - `admin/validate-coupon.php` locks the `coupons` row before transitioning `active -> used`.
- **Security**:
  - Prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`) across all queries.
  - `password_hash()` / `password_verify()` for credentials.
  - Session ID regeneration on login and CSRF token verification on all state-changing `POST` forms.
