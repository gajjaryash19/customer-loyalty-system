# AI Development Log

## 1. Overview

AI assistance was used during the development of the Customer Loyalty Rewards System for planning, implementation guidance, code generation, debugging, and documentation.

The developer reviewed the generated code, made implementation decisions, tested the application, and identified issues requiring correction.

This log records important development interactions and genuine mistakes identified during the work.

## 2. Important AI Interactions

### Interaction 1 — Database Design

**Task:** Design the database for a product-based customer loyalty system.

**AI assistance:**
- Proposed the relational database structure.
- Explained users, products, product-code batches, individual product codes, rewards, reward redemptions, and point transactions.
- Discussed primary keys, foreign keys, uniqueness, and historical point values.

**Developer direction and evaluation:**
- The database was restricted to seven tables.
- The schema was reviewed and approved before implementation.
- Later features were implemented without adding tables or columns.

**Outcome:** The seven-table schema was retained.

### Interaction 2 — Authentication

**Task:** Implement customer registration, login, logout, and role-based access.

**AI assistance:**
- Provided password hashing and verification logic.
- Helped implement session handling.
- Added role checks for customer and administrator pages.
- Added CSRF token generation and verification.
- Added session ID regeneration after login.

**Developer evaluation:**
- Registration was restricted to the customer role.
- Administrator accounts were kept out of public registration.
- Protected pages were checked for role enforcement.

**Outcome:** Authentication implementation was completed.

### Interaction 3 — Product Management

**Task:** Implement administrator product management.

**AI assistance:**
- Provided add, edit, activate, and deactivate workflows.
- Used prepared SQL statements.
- Added server-side validation for product names and points.

**Developer evaluation:**
- Product points must be positive integers.
- Product status changes do not delete historical data.
- Editing a product does not alter previously generated batches.

**Outcome:** Product management was implemented.

### Interaction 4 — Product Code Generation

**Task:** Generate unique product codes and store their original values securely.

**AI assistance:**
- Used `random_bytes()` to generate unpredictable codes.
- Used SHA-256 hashes for database storage.
- Designed batch generation and CSV export.
- Added authenticated CSV download handling.

**Developer evaluation:**
- Original codes must not be stored in the database.
- CSV files must remain outside the public web directory.
- The batch stores the points value used at generation time.
- The generation quantity was limited to 5,000 codes.

**Outcome:** Product-code generation was implemented.

### Interaction 5 — Customer Product-Code Redemption

**Task:** Allow customers to redeem product codes and earn points.

**AI assistance:**
- Designed transactional redemption.
- Used row locking to prevent duplicate redemption.
- Added a positive point transaction after a valid code is redeemed.

**Developer evaluation:**
- The same code must not be redeemable twice.
- Points must be taken from the batch snapshot.
- Customer point changes must be serialized using a consistent lock order.

**Outcome:** Customer code redemption was implemented.

### Interaction 6 — Reward Management

**Task:** Implement administrator reward management.

**AI assistance:**
- Provided reward creation and editing workflows.
- Added activation and deactivation.
- Added validation for points and discount amounts.

**Developer evaluation:**
- Rewards use fixed INR discount amounts.
- Reward points must be positive.
- No reward stock or expiry columns were added.

**Outcome:** Reward management was implemented.

### Interaction 7 — Customer Reward Redemption

**Task:** Allow customers to exchange points for reward coupons.

**AI assistance:**
- Designed transactional reward redemption.
- Added customer-row locking before calculating the balance.
- Added coupon creation and a negative point transaction.
- Used historical snapshots for points spent and discount amount.

**Developer evaluation:**
- The browser must not supply the points or discount amount.
- The server must verify the current balance.
- Each redemption must have one corresponding spending transaction.

**Outcome:** Reward redemption was implemented.

### Interaction 8 — Administrator Coupon Validation

**Task:** Allow administrators to search for and validate customer coupons.

**AI assistance:**
- Implemented coupon lookup.
- Added customer and reward details.
- Added transaction locking.
- Added the `issued` to `redeemed` status transition.
- Recorded the redemption timestamp.

**Developer evaluation:**
- Only administrators can validate coupons.
- A coupon already marked as redeemed must be rejected.
- The database update must be protected against simultaneous validation requests.

**Outcome:** Coupon validation was implemented and reported tested by the developer.

### Interaction 9 — Final Documentation Audit

**Task:** Review the project against the original assignment requirements.

**AI assistance:**
- Compared the documentation with the uploaded source files and actual SQL schema.
- Identified incorrect file paths, table names, features, and setup instructions.
- Prepared corrected documentation based on the implementation.

**Developer evaluation:**
- Documentation must describe the actual seven-table schema.
- Test results and AI mistakes must not be fabricated.
- The existing backend architecture must remain unchanged.

**Outcome:** Replacement documentation was prepared.

## 3. Genuine AI Mistakes Identified and Corrected

### Mistake 1 — Incorrect Exception Handling

**Problem:**

An earlier AI-generated exception-handling approach treated all `RuntimeException` instances as expected validation errors.

However, PHP's `PDOException` extends `RuntimeException`. As a result, database errors could be incorrectly handled as ordinary validation failures.

**How it was identified:**

The developer questioned the exception hierarchy and recognized that database exceptions could enter the wrong catch branch.

**Correction:**

A dedicated exception class was introduced for expected business-validation errors. The code now handles that specific exception separately and logs unexpected database or runtime failures.

**Lesson:**

Exception handling must account for the actual PHP inheritance hierarchy. Broad exception types should not be used to identify business-validation failures.

### Mistake 2 — Documentation Did Not Match the Actual Application

**Problem:**

The earlier AI-assisted documentation described a different application from the one in the source archive.

Examples included:

- A six-table schema instead of the approved seven-table schema.
- References to `coupons` and `points_transactions` instead of `reward_redemptions` and `point_transactions`.
- References to `database/loyalty_system.sql` instead of `database/database.sql`.
- References to nonexistent customer pages such as `my-coupons.php` and `points-history.php`.
- Unsupported reward stock, percentage, free-item, and expiry features.
- A 500-code batch limit instead of the implemented 5,000-code limit.
- A public `exports/` directory instead of private storage outside `htdocs`.

**How it was identified:**

The documentation was compared directly with the uploaded SQL schema, PHP files, and actual directory structure.

**Correction:**

The README, assumptions, architecture, and testing documentation were rewritten to reflect the real implementation. Unsupported features and nonexistent files were removed from the documentation.

**Lesson:**

Documentation generated with AI must be checked against the actual source code and database schema before submission.

## 4. Developer Responsibility

AI-generated code and documentation were treated as assistance rather than automatically correct output.

The developer remained responsible for:

- Reviewing generated SQL and PHP.
- Preserving the approved database schema.
- Checking security and transaction logic.
- Identifying incorrect assumptions.
- Testing implemented workflows.
- Correcting inaccurate code and documentation.
- Reporting test results honestly.

## 5. Final Note

AI assistance accelerated implementation, but the final project decisions, validation, corrections, and testing remain the developer's responsibility.
