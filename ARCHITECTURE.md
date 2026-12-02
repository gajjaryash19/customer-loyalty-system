# System Architecture

## 1. Overview

The Customer Loyalty Rewards System is a small web application built with Core PHP and MySQL/MariaDB.

It has two user roles:

- **Customer:** Redeems product codes, earns points, and exchanges points for discount coupons.
- **Administrator:** Manages products, generates product codes, manages rewards, and validates coupons.

The application uses a simple PHP page-based architecture. PHP handles requests, validation, authentication, and database operations.

## 2. Technology Choices

| Technology | Purpose | Reason |
|---|---|---|
| Core PHP | Server-side application logic | Simple and suitable for the assignment |
| MySQL/MariaDB | Relational database | Stores users, products, codes, rewards, and transactions |
| PDO | Database access | Supports prepared statements and transactions |
| HTML | Page structure and forms | Native browser support |
| CSS | Page styling | Lightweight styling without a frontend framework |
| XAMPP | Local development environment | Provides Apache, PHP, and MySQL/MariaDB |

The current uploaded implementation does not load Bootstrap or use a JavaScript framework.

## 3. Application Structure

```text
customer-loyalty-system/
│
├── admin/
│   ├── dashboard.php
│   ├── products.php
│   ├── add-product.php
│   ├── edit-product.php
│   ├── toggle-product.php
│   ├── generate-codes.php
│   ├── download-codes.php
│   ├── rewards.php
│   ├── add-reward.php
│   ├── edit-reward.php
│   ├── toggle-reward.php
│   └── validate-coupon.php
│
├── customer/
│   ├── dashboard.php
│   ├── redeem-code.php
│   └── rewards.php
│
├── config/
│   ├── database.php
│   └── private_storage.php
│
├── includes/
│   └── auth.php
│
├── assets/
│   └── css/
│       └── style.css
│
├── database/
│   └── database.sql
│
├── index.php
├── login.php
├── register.php
└── logout.php
```

## 4. High-Level Architecture

```mermaid
flowchart TD
    A[Customer or Administrator] --> B[Browser]
    B --> C[Core PHP Pages]

    C --> D[Authentication and Role Checks]
    C --> E[CSRF Validation]
    C --> F[Application Business Logic]

    F --> G[PDO Database Connection]
    G --> H[(MySQL / MariaDB)]

    F --> I[Private CSV Storage]
    I --> J[Administrator Code Download]
```

The PHP application handles both customer and administrator requests. Authentication and role checks protect the appropriate pages. PDO communicates with the database. Generated original product codes are stored separately in private CSV files.

## 5. Database Design

The application uses exactly seven tables. No additional tables or columns are required by the current implementation.

### 5.1 `users`

Stores customer and administrator accounts.

Important fields:

- `id`
- `name`
- `email`
- `password`
- `role`
- `created_at`

The email address is unique. Passwords contain password hashes rather than plaintext passwords.

### 5.2 `products`

Stores products managed by administrators.

Important fields:

- `id`
- `name`
- `description`
- `points_per_box`
- `status`
- `created_at`

The product points value is used when generating new code batches.

### 5.3 `code_batches`

Stores product-code generation batch information.

Important fields:

- `id`
- `product_id`
- `points_per_code`
- `quantity_generated`
- `created_by`
- `created_at`

`points_per_code` is a snapshot of the product's points value at batch creation time.

### 5.4 `product_codes`

Stores hashes and redemption information for generated product codes.

Important fields:

- `id`
- `batch_id`
- `code_hash`
- `status`
- `redeemed_by`
- `redeemed_at`

Original product codes are not stored in this table. Only their SHA-256 hashes are stored.

### 5.5 `rewards`

Stores rewards available to customers.

Important fields:

- `id`
- `name`
- `description`
- `points_required`
- `discount_amount`
- `currency_code`
- `status`
- `created_at`

Rewards use fixed discount amounts and INR currency.

### 5.6 `reward_redemptions`

Stores coupons issued when customers redeem rewards.

Important fields:

- `id`
- `user_id`
- `reward_id`
- `points_spent`
- `discount_amount`
- `coupon_code`
- `status`
- `created_at`
- `redeemed_at`

The points spent and discount amount are stored as snapshots so historical coupon information does not depend on later reward edits.

### 5.7 `point_transactions`

Stores every points earning and spending operation.

Important fields:

- `id`
- `user_id`
- `product_code_id`
- `reward_redemption_id`
- `points_change`
- `created_at`

Positive values represent earned points. Negative values represent spent points.

A customer's current points balance is calculated using:

```sql
SELECT COALESCE(SUM(points_change), 0) AS points_balance
FROM point_transactions
WHERE user_id = :user_id;
```

## 6. Database Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ CODE_BATCHES : creates
    USERS ||--o{ PRODUCT_CODES : redeems
    USERS ||--o{ REWARD_REDEMPTIONS : receives
    USERS ||--o{ POINT_TRANSACTIONS : owns

    PRODUCTS ||--o{ CODE_BATCHES : has
    CODE_BATCHES ||--o{ PRODUCT_CODES : contains

    REWARDS ||--o{ REWARD_REDEMPTIONS : produces

    PRODUCT_CODES ||--o| POINT_TRANSACTIONS : earns
    REWARD_REDEMPTIONS ||--o| POINT_TRANSACTIONS : spends
```

## 7. Main Application Workflows

### 7.1 Customer Registration and Login

1. A visitor submits the registration form.
2. PHP validates the submitted details.
3. The password is hashed using `password_hash()`.
4. The new account is assigned the `customer` role.
5. During login, PHP retrieves the account using its email.
6. `password_verify()` checks the submitted password.
7. The session ID is regenerated after successful authentication.
8. The user is redirected according to their role.

### 7.2 Product Code Generation

1. An administrator selects an active product.
2. The administrator specifies a quantity between 1 and 5,000.
3. PHP generates random product codes using `random_bytes()`.
4. Each original code is normalized and hashed using SHA-256.
5. A batch record is inserted into `code_batches`.
6. Hashes are inserted into `product_codes`.
7. Original codes are written to a private CSV file.
8. Administrators download the CSV through an authenticated endpoint.

The private CSV directory is outside the public web directory for the standard XAMPP project location.

### 7.3 Customer Product Code Redemption

1. A customer submits a product code.
2. PHP normalizes the code and calculates its SHA-256 hash.
3. A database transaction begins.
4. The customer row is locked.
5. The matching product-code row is locked.
6. PHP checks that the code exists and is unused.
7. The code is marked as redeemed.
8. A positive point transaction is inserted.
9. The transaction is committed.

The transaction and row locking prevent the same code from being credited more than once.

### 7.4 Customer Reward Redemption

1. A customer selects an active reward.
2. A database transaction begins.
3. The customer row is locked.
4. The active reward is retrieved and locked.
5. The current points balance is calculated from `point_transactions`.
6. PHP checks that the customer has enough points.
7. A coupon is generated and inserted into `reward_redemptions`.
8. A negative point transaction is inserted.
9. The transaction is committed.

### 7.5 Administrator Coupon Validation

1. An administrator searches for a coupon code.
2. PHP retrieves the coupon and associated customer and reward details.
3. The administrator submits the validation form.
4. A database transaction begins.
5. The coupon row is locked.
6. PHP checks that its status is `issued`.
7. The coupon is updated to `redeemed`.
8. The `redeemed_at` timestamp is recorded.
9. The transaction is committed.

Already redeemed coupons are rejected.

## 8. Security Design

### Authentication and Authorization

- Passwords use `password_hash()` and `password_verify()`.
- Session IDs are regenerated after successful login.
- Customer and administrator pages enforce role checks.
- Public registration always assigns the customer role.

### CSRF Protection

State-changing forms contain a session-based CSRF token. Submitted tokens are verified using `hash_equals()`.

### Database Security

- Database queries use PDO.
- User-provided values are passed through prepared statements.
- Database operations that must succeed together use transactions.
- Row locking protects code and coupon redemption.

### Output Escaping

Values displayed in HTML are escaped with `htmlspecialchars()`.

### Product Code Security

- Product codes are generated with cryptographically secure random bytes.
- The database stores only SHA-256 hashes.
- Original codes are stored in private CSV exports.
- CSV downloads require administrator authentication.

## 9. Important Design Decisions

### No Stored Points Balance

The balance is calculated from the transaction ledger instead of maintaining a separate balance field.

This avoids inconsistencies between a stored balance and the transaction history.

### Snapshot of Points Per Code

The batch stores `points_per_code` so editing a product does not change the value of previously generated codes.

### Snapshot of Reward Values

The redemption stores `points_spent` and `discount_amount` so historical coupons retain their original values if the reward is later edited.

### Private Code Storage

Original product codes are kept outside the public web directory to reduce the risk of unauthorized access.

## 10. Known Limitations

- Product-code possession does not independently prove an authorized purchase.
- There is no retailer or payment-gateway integration.
- Coupon validation is manual.
- Points and coupons do not expire.
- The application supports one factory and one currency configuration.
- The current customer pages do not provide a separate points-transaction history screen.
- The current application uses a simple page-based structure rather than a framework-based architecture.
