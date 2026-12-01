# Testing Guide

## 1. Static Syntax Check (PHP CLI)

Verify all PHP files parse without syntax errors:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }
```

## 2. Manual End-to-End Verification

1. **Database Setup**: Import `database/loyalty_system.sql` and configure `.env` from `.env.example`.
2. **Authentication**:
   - Visit `/login.php` and sign in as `admin@loyalty.local` / `Admin@123`.
   - Verify redirect to `/admin/dashboard.php`.
   - Log out and register a new customer via `/register.php`, then verify redirect to `/customer/dashboard.php`.
3. **Admin Flows**:
   - Add and edit a product (`/admin/add-product.php`, `/admin/edit-product.php`).
   - Generate a batch of codes (`/admin/generate-codes.php`) and confirm a CSV is created in `exports/`.
   - Create a reward in `/admin/rewards.php`.
4. **Customer Flows**:
   - Redeem a seeded code (`LOY-COF1001A`) on `/customer/redeem-code.php` and verify points increase by 50.
   - Attempt to redeem `LOY-COF1001A` again and confirm it is rejected.
   - Claim a reward on `/customer/rewards.php` and verify the coupon appears on `/customer/my-coupons.php` and a `spend` entry appears on `/customer/points-history.php`.
5. **Coupon Validation**:
   - Look up the claimed coupon code on `/admin/validate-coupon.php` and mark it as used.
   - Confirm its status updates to `used` on `/customer/my-coupons.php`.
