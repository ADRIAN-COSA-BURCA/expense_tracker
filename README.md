# Developing an AI‑Assisted Personal Finance Web Application

Designing and implementing a secure, Docker-containerised expense-tracking and budgeting platform 
that combines PHP, MariaDB, HTML, CSS, JavaScript and the OpenAI API
to generate financial insights that help users understand and improve their spending habits.



•	PHP computes every financial metric first. The OpenAI API then explains pre-calculated figures instead of producing its own. This directly addresses the error risk shown by Hean, Saha and Saha (2025).
•	standard users register publicly. Administrator accounts come only from the superadmin workflow. Password hashing, CSRF tokens, session controls, login lockout and role-based access protect each account type.
•	Docker Compose runs the application and MariaDB with configuration passed through environment variables.




***

## Project structure: how the codebase is organised

Your root structure is a classic “flat pages + shared classes” PHP app, with a separate admin area and shared libraries.

- **Root PHP endpoints** (user-facing flows):
    - Authentication \& account: `login.php`, `register.php`, `logout.php`, `forgot_password.php`, `recover_account.php`, `verify_email.php`, `change_password.php`, `reset_password.php`, `set_new_password.php`, `profile.php`.[^1_1]
    - Finance features: `dashboard.php`, `transactions.php`, `add_transaction.php`, `edit_transaction.php`, `delete_transaction.php`, `budgets.php`, `categories.php`, `import_transactions.php`, `export_transactions.php`, `export.php`, `bulk_delete.php`.[^1_1]
    - Diagnostics/testing: `check_database.php`, `check_time.php`, `login_history.php`, `test_login_attempts.php`, `test_login_debug.php`, `reset_one_user.php`.[^1_1]
- **Admin area** (`/admin`):
    - `admin_dashboard.php`, `admin_users.php`, `admin_security_logs.php`, `admin_activity_logs.php`, `admin_reset_password.php`, `create_user.php`, `test_security_query.php`.[^1_1]
    - Own `admin_header.php` and `admin.css` to separate admin UI and navigation.
- **Domain classes** (`/classes`):
    - `User`, `Admin`, `UserManagement` → user accounts, roles, admin operations.
    - `Transaction`, `Category` → business logic for money flow and classification.
    - `CSRF` → token generation/validation for POST forms.
- **Infrastructure**:
    - `config/database.php` handles PDO connection, timezone alignment, and credentials.
    - `includes/header.php`, `footer.php`, `auth_check.php` centralise layout and access control (auth guard + session timeout).[^1_1]
    - `logs/` folder stores monthly activity and security log files created by PHP logging functions.
    - `css/` and `js/` hold presentation and client-side behaviour (dashboard charts, password strength, Chart.js local copies).[^1_1]


***


### Authentication and security flow

- Users register with a minimum 8-character password stored as a bcrypt hash in `users.passwordhash`.
- Login:
    - CSRF token is checked.
    - Credentials are validated; on failure, a `loginattempts` row is written and `users.failedattempts/failedloginattempts` is incremented.
    - After 5 failed attempts, `accountlocked` or `accountlockeduntil` is set for 30 minutes; messages show remaining attempts (3, 2, 1) and lockout time.
    - On success, failed counters reset, user session is created, session ID regenerated, and IP/user-agent recorded in `loginsessions`.
- Session handling:
    - `auth_check.php` enforces a 30-minute inactivity timeout (`timeoutduration = 1800`), validates IP and user agent, and destroys sessions on expiry.
    - Each login session is logged in `loginsessions`, with login time, logout time, session duration, IP, user agent, and status (`active`, `loggedout`, `expired`).
- Admin \& superadmin:
    - A hard-coded superadmin (`superadmin@system.local` with `SuperSecure2026!`) bypasses DB auth but is fully logged in `adminactivitylogs` and `loginattempts`.
    - Admin panel pages check role-based access (user/admin/superadmin) and block regular users.
- Logging/audit:
    - `adminactivitylogs` tracks actions such as `SUPERADMIN_LOGIN`, `CREATE_USER`, `UNLOCK_ACCOUNT`, `PASSWORD_RESET`, `VIEWED_ACTIVITY_LOGS`, with admin id/email, target user id/email, IP, and timestamp.[^1_2]
    - Files in `/logs` (like `activity_log_2026-06.txt`, `security_log_2026-06.txt`) record events for file-based auditing, rotated monthly.

### Finance features and analytics

- Core financial data lives in:
    - `transactions`: income/expense rows, linked to `users`, `categories`, and `paymentmethods`, with optional notes, tags, receipt paths, and recurring flags.
    - `categories`: global defaults (salary, rent, food, etc.) plus user-specific categories, with type (income/expense), icon, and color for charts.
    - `budgets`: per-user, per-category budgets with period info (month/year, periodtype weekly/monthly/yearly), alert thresholds, and active status.
- Dashboard behaviour:
    - Shows total income, expenses, net balance, largest expense, transaction count, daily average, savings rate, active budgets, all for a selected date range.
    - Renders three main charts via Chart.js:
        - Spending by category (doughnut).[^1_1]
        - Income vs expenses per month (bar chart using `Transaction::getMonthlyTrends`).
        - Daily cumulative balance (line chart using `Transaction::getDailyBalance`).
    - Date-range filter (today, this week, last 7 days, this month, etc.) drives both cards and charts, with mobile-aware layout and label behaviour.
- Budgets and forecasts:
    - `budgets` tracks `budgetamount`, `spentamount`, period, and alert threshold, with visual progress bars and “On Track/Over Budget” labels on the dashboard and budgets page.[^1_2][^1_1]
    - Forecasting logic uses pace calculations (daily spend vs period length) to estimate end-of-month spending and flag near-threshold categories.
- CSV import/export:
    - `import_transactions.php` supports a structured CSV with columns like date, description, amount, type (income/expense), category, payment method, notes.
    - For each row, category and payment method are matched/created, type is mapped to ENUM, and validation errors are reported per-row; payment methods auto-map to ENUM types via a mapping function.[^1_2][^1_1]
    - `export_transactions.php` exports filtered transactions as UTF‑8 CSV with BOM, including all key fields, ready to re-import or open in Excel.

***

## Database design: tables, relationships, and their roles

### Core business tables

- `users`
    - Stores identity and security state: email, password hash, role (user/admin/superadmin), account status, verification, failed login counters, lockout timestamps, and “must change password” flag.[^1_2]
    - Extra fields for UX: currency, date format, verification tokens, reset tokens, last login, created/updated timestamps.[^1_2]
- `transactions`
    - Foreign keys: `userid` → `users`, `categoryid` → `categories`, `paymentmethodid` → `paymentmethods` (nullable).[^1_2]
    - Stores amount, type (income/expense), date, description, notes, tags, receipt file path, recurring flag, created/updated timestamps.[^1_2]
    - Indexes support performance: by user/date, user/type, category, and date.[^1_2]
- `categories`
    - Global defaults have `userid = NULL`; user-specific categories have `userid` set, with ON DELETE CASCADE to remove user categories on account deletion.[^1_2]
    - Stores name, type (income/expense), icon, color, isactive flag, created timestamp.[^1_2]
- `budgets`
    - Links `userid` and `categoryid` to a specific period via `monthyear`, `month`, `year`, `periodtype`, and `budgetperiod` fields.[^1_2]
    - `unique` constraints enforce one active budget per user/category/period, preventing duplicates.[^1_2]
    - `spentamount` stores actual spending; `alertthreshold` and `isactive` support alerts and status.[^1_2]
- `paymentmethods`
    - Global and user-specific methods with `methodtype` ENUM for type-safe analytics (cash, card, banktransfer, digitalwallet, other).[^1_2]
    - Foreign key to `users` (nullable for global defaults) with cascading deletes.[^1_2]
- Future-ready tables:
    - `recurringexpenses` for auto-generated future transactions, with frequency, start/end dates, next occurrence, and flags for auto-create.[^1_2]
    - `savingsgoals` for goal-based tracking with target amount, current amount, target date, and status (active/completed/cancelled).[^1_2]


### Security and logging tables

- `loginattempts`
    - Tracks every login attempt with email, IP, timestamp, success flag, and whether account was locked at that time.[^1_2]
    - Indexed by email, IP, and attempt time for reporting and brute-force detection.[^1_2]
- `loginsessions`
    - Tracks sessions with login and logout times, session duration in seconds, IP, user agent, and status.[^1_2]
    - `userid` foreign key with ON DELETE CASCADE.[^1_2]
- `adminactivitylogs`
    - Logs admin operations with admin id/email, action names, target user ids/emails, details, IP, and timestamp.[^1_2]
    - Indexed on admin id, action, and created time for efficient filtering and CSV export.[^1_2]
- `passwordresettokens`
    - Stores password reset tokens with email, token, expiry, used flag, and created timestamp.[^1_2]
    - Indexed by token and email.[^1_2]

This design tightly connects security events with user actions while maintaining referential integrity and good performance via indexes.[^1_2]

***




## Project evolution: milestones and changes

Your documentation shows a clear incremental evolution:

**Milestone 1 
 - Core app with authentication, transaction/category/budget CRUD, security basics (CSRF, login attempts, lockout, logging), and a simple dashboard.
**Milestone 2 
 -USER PANEL
**Milestone 3
 - Admin panel introduced with security logs, activity logs, user management, and improved login counter logic (moved counters into `users` table, preserved `loginattempts` history).[^1_1][^1_2]
 - Responsive admin layout and CSV export for security/activity logs.
**Milestone 4
- Charts: spending breakdown, income vs expense trends, daily balance line chart.
**Milestone 5 
 CSV import/export for transactions.
**Milestone 6 
- Year-over-year analytics, advanced dashboard stats, improved budgets with forecasts, and deeper mobile responsiveness.
**Milestone 7
 -Database extended with recurring expenses, savings goals, and more realistic transactions to feed analytics.
**Milestone 8
- local Docker IMPLEMENTED
**Milestone 9
- GITHUB IMPLEMENTED
**Milestone 10 
-AI INSIGHTS CARD IMPLEMENTED
    
***



## login:
http://localhost:8080/login.php

