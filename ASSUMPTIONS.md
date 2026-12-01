# Assumptions

1. **Environment**: The application targets PHP 8.2+ with PDO (`pdo_mysql`) enabled and MySQL 8.0+ / MariaDB 10.4+ (standard XAMPP stack).
2. **Authentication**:
   - Public self-registration creates `customer` accounts only.
   - `admin` accounts are provisioned via database seed or direct DB administration.
3. **Code Redemption**:
   - Each generated product code is single-use and tied to the point value at the time of generation (`product_codes.points_value`).
   - Redeeming a code atomically credits the customer's `points_balance` and appends an immutable row to `points_transactions`.
4. **Rewards & Coupons**:
   - Reward `stock = -1` represents unlimited inventory; `stock >= 0` is decremented on each claim.
   - Claimed coupons default to `active` with no automatic expiration unless `expires_at` is set.
5. **Exports**:
   - Generated code CSV files are stored in `exports/` and ignored by Git (except `exports/.gitkeep`).
