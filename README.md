# Customer Loyalty Rewards System

A college project built with Core PHP and MySQL/MariaDB. It allows customers to earn loyalty points by redeeming unique product codes and exchange those points for discount coupons.

Administrators manage products, generate product codes, manage rewards, and validate customer coupons.

## Features

### Customer

- Register and log in securely.
- Redeem a unique product code to earn points.
- View the current points balance.
- Browse active rewards.
- Redeem points for discount coupons.
- View coupon redemption history and coupon status.

### Administrator

- Access an admin-only dashboard.
- Add, edit, activate, and deactivate products.
- Generate batches of unique product codes.
- Download generated product codes as CSV files.
- Add, edit, activate, and deactivate rewards.
- Search for customer coupons.
- Validate issued coupons and mark them as redeemed.

## Technology Stack

- **Backend:** Core PHP
- **Database:** MySQL or MariaDB
- **Database access:** PDO
- **Frontend:** HTML and CSS
- **Local development:** XAMPP
- **Database engine:** InnoDB

The current application uses plain PHP and CSS. It does not currently load Bootstrap or require a JavaScript framework.

## Project Structure

```text
customer-loyalty-system/
│
├── admin/
│   ├── add-product.php
│   ├── edit-product.php
│   ├── toggle-product.php
│   ├── products.php
│   ├── generate-codes.php
│   ├── download-codes.php
│   ├── add-reward.php
│   ├── edit-reward.php
│   ├── toggle-reward.php
│   ├── rewards.php
│   ├── validate-coupon.php
│   └── dashboard.php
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
├── .env.example
├── .gitignore
├── README.md
├── ASSUMPTIONS.md
├── AI_LOG.md
├── ARCHITECTURE.md
├── TESTING.md
├── index.php
├── login.php
├── register.php
└── logout.php
```

## Requirements

Install XAMPP with:

- Apache
- MySQL or MariaDB
- PHP with the PDO MySQL extension enabled

The application was developed for a local XAMPP environment.

## Installation and Setup

### 1. Copy the project

Copy the project folder into XAMPP's `htdocs` directory.

Example:

```text
C:\xampp\htdocs\customer-loyalty-system
```

### 2. Start XAMPP

Open the XAMPP Control Panel and start:

- Apache
- MySQL

### 3. Create the database

Open:

```text
http://localhost/phpmyadmin
```

Import the following SQL file:

```text
database/database.sql
```

The SQL file creates the database named:

```text
customer_loyalty_system
```

It also creates the seven application tables.

### 4. Configure the database connection

Open:

```text
config/database.php
```

The current connection settings are:

```php
$host = "localhost";
$dbname = "customer_loyalty_system";
$username = "root";
$password = "";
```

Change these values if your local MySQL configuration is different.

**Important:** The current application reads its database settings directly from `config/database.php`. It does not load `.env` files. `.env.example` is provided as a configuration reference, not as an active configuration mechanism.

### 5. Create an administrator account

Public registration creates customer accounts only. An administrator must be created manually.

First, generate a password hash using the PHP executable included with XAMPP. Replace the example password with a strong password of your choice:

```powershell
C:\xampp\php\php.exe -r "echo password_hash('REPLACE_WITH_A_STRONG_PASSWORD', PASSWORD_DEFAULT), PHP_EOL;"
```

Copy the generated hash.

Open phpMyAdmin, select the `customer_loyalty_system` database, open its SQL tab, and execute the following query after replacing the example name, email, and hash:

```sql
INSERT INTO users (name, email, password, role)
VALUES (
    'Project Administrator',
    'admin@example.com',
    'PASTE_GENERATED_PASSWORD_HASH_HERE',
    'admin'
);
```

Do not insert a plaintext password into the `password` column.

### 6. Run the application

Open:

```text
http://localhost/customer-loyalty-system/
```

The project root should redirect to the login page after the `index.php` redirect is configured.

You can also open the login page directly:

```text
http://localhost/customer-loyalty-system/login.php
```

Register a customer account using:

```text
http://localhost/customer-loyalty-system/register.php
```

Log in with the administrator account created in the previous step to access the admin dashboard.

## Product Code Generation and Storage

Administrators can generate between 1 and 5,000 product codes in a batch.

- Each generated code contains 32 hexadecimal characters.
- Codes are generated using PHP's cryptographically secure random generator.
- Only SHA-256 hashes of product codes are stored in the database.
- Original codes are written to a private CSV file.
- CSV files are stored outside the public `htdocs` directory.
- Administrators download CSV files through an authenticated PHP endpoint.

For the default XAMPP project location, private files are stored under:

```text
C:\xampp\private_exports\customer-loyalty-system
```

Keep these CSV files private. They contain original redeemable product codes.

If a generated CSV file is permanently lost, the original codes cannot be recovered from the database hashes.

## Points and Reward Rules

- Each valid product code can be redeemed only once.
- Points per code are copied from the product's points value when the batch is generated.
- Changing a product's points value affects future batches, not previously generated batches.
- Customer points are calculated from the sum of point transactions.
- Positive transactions represent earned points.
- Negative transactions represent spent points.
- Rewards provide fixed INR discount amounts.
- Each issued coupon can be validated only once.
- Coupons do not have automatic expiry in this version.

## Database Tables

The application uses exactly seven tables:

1. `users`
2. `products`
3. `code_batches`
4. `product_codes`
5. `rewards`
6. `reward_redemptions`
7. `point_transactions`

See `ARCHITECTURE.md` for the database relationships and transaction flows.

## Security Measures

- Passwords are stored using `password_hash()`.
- Password verification uses `password_verify()`.
- Database operations use PDO prepared statements.
- Session IDs are regenerated after successful login.
- Role checks protect customer and administrator pages.
- State-changing forms use CSRF tokens.
- Displayed database values are escaped using `htmlspecialchars()`.
- Code redemption and reward redemption use database transactions and row locking.
- Original product codes are not stored in the database.

## Known Limitations

- A valid unused product code proves possession of a genuine generated code. It does not independently prove that the product was purchased from an authorized retailer.
- There is no retailer or payment-gateway integration.
- Coupon validation is performed manually by an administrator.
- Points and coupons do not expire.
- The system supports one factory and one currency configuration (INR).
- Advanced analytics, OTP verification, mobile applications, and membership tiers are outside the project scope.

See `ASSUMPTIONS.md` for the complete assumptions and reasons.

## Testing

See `TESTING.md` for the manual test plan and the testing status reported during development.

The project does not currently include an automated PHP test suite.

## AI Assistance

AI assistance was used during development for implementation guidance, code generation, debugging, and documentation.

See `AI_LOG.md` for the key interactions, identified mistakes, and corrections.
