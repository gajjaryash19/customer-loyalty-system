# Customer Loyalty System

A PHP 8.2+ and MySQL web application for managing product-based loyalty points, rewards catalogs, and redeemable customer coupons.

## Features

- **Role-Based Access**: Separate portals for **Admin** and **Customer** accounts.
- **Product & Code Management (Admin)**:
  - Add, edit, and activate/deactivate loyalty-eligible products.
  - Batch-generate unique product codes (up to 500 per batch) with automatic CSV export to `exports/`.
- **Rewards & Coupon Validation (Admin)**:
  - Create fixed-amount, percentage, or free-item rewards with optional stock limits.
  - Look up and validate customer coupon codes at checkout.
- **Customer Portal**:
  - Redeem unique product codes to earn loyalty points.
  - Browse the rewards catalog and claim coupons.
  - View active/used coupons and full points transaction history.

## Local Setup (XAMPP)

1. Copy `.env.example` to `.env` and adjust database credentials if needed:
   ```bash
   cp .env.example .env
   ```
2. Start **Apache** and **MySQL** in XAMPP.
3. Import `database/loyalty_system.sql` via phpMyAdmin or the MySQL CLI:
   ```sql
   SOURCE c:/xampp/htdocs/customer-loyalty-system/database/loyalty_system.sql;
   ```
4. Open `http://localhost/customer-loyalty-system/` in your browser.

## Demo Accounts

- **Admin**: `admin@loyalty.local` / `Admin@123`
- **Customer**: `customer@loyalty.local` / `Customer@123`
