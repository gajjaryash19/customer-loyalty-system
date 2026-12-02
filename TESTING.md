# Testing Plan and Results

## 1. Testing Approach

The application was developed and tested in phases using XAMPP, PHP, and MySQL/MariaDB.

Testing consists of:

- Database setup checks.
- Manual functional testing.
- Authentication and authorization checks.
- Product-code generation and redemption checks.
- Reward and coupon workflow checks.
- Security-related checks.
- PHP syntax checks.

The application does not currently include an automated test suite.

## 2. Recorded Development Results

The following results reflect the developer's reports during the phased implementation. They are not independently reproduced test results from this documentation audit.

| Phase | Area | Recorded result |
|---|---|---|
| 1 | XAMPP, database creation, PDO connection | Developer confirmed setup and connection test completed |
| 2 | Registration, login, logout, and role protection | Implementation confirmed complete; detailed test evidence not included in the archive |
| 3 | Product management | Developer reported tests passed |
| 4 | Product-code generation and private CSV download | Developer reported tests passed |
| 5 | Customer product-code redemption | Developer reported tests passed |
| 6 | Reward management | Implementation confirmed complete |
| 7 | Customer reward redemption | Developer reported tests passed |
| 8 | Administrator coupon validation | Developer explicitly confirmed completion and testing |

**Evidence limitation:** The uploaded project archive does not contain screenshots, test logs, or automated test reports. The results above are recorded from the developer's reports, not independently verified execution.

## 3. Manual Functional Test Plan

Run these tests against a local XAMPP installation before final submission.

| ID | Test | Expected result |
|---|---|---|
| T01 | Open the login page | Login form loads |
| T02 | Register with valid customer details | Customer account is created |
| T03 | Register with an existing email | Duplicate email is rejected |
| T04 | Register with an invalid email | Validation error is shown |
| T05 | Register with a password shorter than the minimum | Validation error is shown |
| T06 | Log in with valid customer credentials | Customer dashboard opens |
| T07 | Log in with invalid credentials | Login is rejected |
| T08 | Open an admin page as a customer | Access is denied |
| T09 | Open a protected page while logged out | User is redirected to login |
| T10 | Log out using the logout form | Session is destroyed and login page opens |
| T11 | Add a product with valid information | Product is created |
| T12 | Add a product with zero or negative points | Validation rejects the value |
| T13 | Edit an existing product | Product information is updated |
| T14 | Deactivate a product | Product becomes inactive |
| T15 | Generate a batch for an active product | Batch and product-code records are created |
| T16 | Generate a batch with quantity outside 1–5,000 | Request is rejected |
| T17 | Inspect the product-code database records | Only code hashes are stored |
| T18 | Download a batch CSV as an administrator | CSV downloads successfully |
| T19 | Attempt to download a nonexistent batch | Request is rejected |
| T20 | Attempt an administrator download as a customer | Access is denied |
| T21 | Redeem a valid unused product code | Code is marked redeemed and points are credited |
| T22 | Redeem the same code again | Redemption is rejected |
| T23 | Redeem an invalid code | Redemption is rejected |
| T24 | Add and edit a reward | Reward information is saved |
| T25 | Deactivate a reward | Reward is unavailable for new redemptions |
| T26 | Redeem a reward with sufficient points | Coupon is issued and points are deducted |
| T27 | Redeem a reward without sufficient points | Redemption is rejected |
| T28 | View customer reward history | Previously issued coupons are displayed |
| T29 | Search for an existing coupon as admin | Coupon and associated details are displayed |
| T30 | Search for a nonexistent coupon | Coupon-not-found message is displayed |
| T31 | Validate an issued coupon | Status becomes `redeemed` and timestamp is recorded |
| T32 | Validate the same coupon again | Second validation is rejected |
| T33 | Submit a state-changing form with an invalid CSRF token | Request is rejected |
| T34 | Attempt coupon validation as a customer | Access is denied |

## 4. Additional Database Checks

### 4.1 Confirm the Seven Tables

Run:

```sql
SHOW TABLES;
```

Expected tables:

```text
users
products
code_batches
product_codes
rewards
reward_redemptions
point_transactions
```

### 4.2 Verify Points Balance

Replace `1` with a real customer ID:

```sql
SELECT
    user_id,
    COALESCE(SUM(points_change), 0) AS points_balance
FROM point_transactions
WHERE user_id = 1
GROUP BY user_id;
```

### 4.3 Verify Product Code Storage

```sql
SELECT
    id,
    batch_id,
    code_hash,
    status,
    redeemed_by,
    redeemed_at
FROM product_codes
LIMIT 10;
```

The database should contain hashes rather than original product codes.

### 4.4 Verify Coupon Validation

Replace the example coupon code with an actual coupon:

```sql
SELECT
    id,
    coupon_code,
    status,
    created_at,
    redeemed_at
FROM reward_redemptions
WHERE coupon_code = 'YOUR_COUPON_CODE';
```

After successful administrator validation, the expected status is `redeemed` and `redeemed_at` should contain a timestamp.

## 5. PHP Syntax Validation

Run the following PowerShell command from the project directory:

```powershell
Get-ChildItem -Recurse -Filter *.php |
    ForEach-Object {
        C:\xampp\php\php.exe -l $_.FullName
    }
```

Expected result for each PHP file:

```text
No syntax errors detected
```

This command is a test instruction. It has not been executed as part of this documentation audit.

## 6. Responsive UI Verification

After the stylesheet is connected to the application pages, manually check:

- Desktop layout.
- Tablet layout.
- Mobile layout.
- Navigation wrapping.
- Form width and readability.
- Table horizontal scrolling.
- Button and link usability.
- Text contrast and focus visibility.

**Current status:** The uploaded PHP pages do not link to `assets/css/style.css`, so a completed responsive redesign cannot yet be claimed.

## 7. Actual Test Execution Record

Use this section to record tests performed immediately before submission.

| Test date | Test performed | Actual result | Evidence |
|---|---|---|---|
| To be filled | PHP syntax validation | Not independently run in this audit | Add output if run |
| To be filled | Full manual test plan | Re-run before submission | Add screenshots or notes |
| To be filled | Responsive UI test | Pending UI integration | Add screenshots |
| To be filled | Public repository access | Repository page publicly accessible during audit | GitHub URL |

Do not mark a test as passed until it has actually been performed.

## 8. Known Testing Limitations

- The development test results were reported by the developer.
- No automated test suite is included.
- No test screenshots or logs were included in the uploaded archive.
- PHP syntax checks were not executed during this audit.
- The responsive UI redesign was not complete in the uploaded source.
- Concurrency behavior should be tested separately if time permits.

## 9. Final Testing Statement

The developer reported completing and testing all eight implementation phases. This document preserves that report while distinguishing it from independent test execution.

A final submission should include the actual PHP syntax-check output and a record of any manual tests repeated after the final code changes.
