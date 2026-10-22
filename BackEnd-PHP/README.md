# BGL Capital portal – PHP edition

Rewrite of the ASP.NET MVC customer portal as two parts that share the **existing SQL Server database**:

| Folder | What it is |
|---|---|
| `api/` | REST API in plain PHP 8 (no framework, no Composer). JWT auth, PDO to SQL Server. Contract: `docs/openapi.yaml`, rules: `docs/API_DOCUMENTATION.md`. |
| `web/` | New PHP frontend (server-rendered, vanilla JS). It only talks to the API, tokens stay in the PHP session. |

```
Browser ──► web/ (PHP pages + /ajax proxies) ──► api/ (REST, JWT) ──► SQL Server (same tables as the .NET app)
```

Nothing in the schema changes: no migrations, no new tables. The old .NET portal can keep running on the same database.

## Requirements

- PHP 8.1+ with `pdo_sqlsrv`, `fileinfo`, `curl`, `mbstring`, `openssl`
- Microsoft ODBC Driver 18 for SQL Server and the matching `pdo_sqlsrv` extension ([install guide](https://learn.microsoft.com/sql/connect/php/installation-tutorial-linux-mac)). On Windows download the DLLs from the `Microsoft/msphpsql` releases and enable `extension=php_pdo_sqlsrv_*` in `php.ini`.
- Apache with `mod_rewrite` (the `.htaccess` files are included) or Nginx with the equivalent `try_files`.

Check the driver: `php -m | findstr sqlsrv`

## Setup

1. **API**

   ```bash
   cd api
   cp .env.example .env      # fill in DB_*, JWT_SECRET, mail settings
   php -r "echo bin2hex(random_bytes(32));"   # use this as JWT_SECRET
   ```

   Point a virtual host (or `php -S 127.0.0.1:8081 -t public public/index.php`) at `api/public`, served under `/api/v1`.
   Make `api/storage/` writable by the web server. Keep it outside the web root in production (only `api/public` should be exposed).

2. **Frontend**

   ```bash
   cd web
   cp .env.example .env      # set API_URL to the API's base URL
   php -S 127.0.0.1:8080 -t public
   ```

3. Open `http://127.0.0.1:8080`. Existing customers sign in with their current email and password.

Quick health check: `curl http://127.0.0.1:8081/api/v1/health`

## What is implemented

Everything in `docs/API_DOCUMENTATION.md`: registration with email OTP and reCAPTCHA, KYC (details + ID upload), login/refresh, forgot/reset password, profile, bank accounts, trading platforms and limits, exchange lookups, deposits, withdrawals, order tracking, dashboard, star rewards and redemption, affiliate programme, group chat.

Frontend pages: login, register, verify email, forgot/reset password, KYC steps, awaiting approval, dashboard, deposit wizard, withdraw wizard, orders, bank accounts, trading platforms, star rewards, affiliate (join / dashboard / members), group chat, profile, terms. Responsive down to phone width.

## Behaviour you should know about

- **Passwords stay plain text by default** (`PASSWORD_MODE=plain`) so the .NET portal sharing the database keeps working. This is insecure. When the .NET portal is retired, set `PASSWORD_MODE=bcrypt`: logins already accept both formats, and new or changed passwords are hashed (the column is `nvarchar(150)`, wide enough). Existing plain rows are not converted automatically.
- **Money maths is server-side.** The client sends the amount; the API looks up the active rates and computes the converted amount (`amount × withdrawalRate ÷ depositRate`, floored to 2 dp), checks platform limits and stores the rates it used. Details in section 19 of the API doc.
- **Payment method `100` + currency `10` is treated as the bank / base pair** (the same convention as the old `GetCurrencyex` code). Check this against your `PaymentMethodlist` / `CurrancyList` rows.
- **Rewards**: balance = Σ deposit bonuses + Σ withdrawal bonuses − pending/approved redemptions; tiers 5000 and 10000. Affiliate rewards use the same `bonus` / `vbonus` columns of the referred customers' orders, as the old code does (the `affliaterbonus` columns are not used by the old portal either).
- **OTP codes** have no expiry because the tables have no timestamp column. They are rate limited per email and password-reset codes are single use. If you want expiry, add a datetime column.
- **Uploads** go to `api/storage/uploads/{deposit,withdrawal,kyc}` (JPG/PNG/WEBP/PDF, 5 MB). The old app stored absolute paths in `depsitFile`, `fileupload` and `verificationdata.filePath`; the new app does the same with its own paths, so any back-office tool that reads those paths must be able to reach this folder.
- **Email**: `MAIL_DRIVER=log` writes messages to `api/storage/logs/mail.log`. Set `smtp` plus the `SMTP_*` values for real delivery. The HTML templates are the old ones in `api/templates/`.
- **Terms page** content is a placeholder in `CustomerController::terms()`.
- **Not ported**: the commented-out exchange-rate admin pages and the `test` controller (they were never customer features).

## Security notes

- Secrets live only in `.env` files (git-ignored). The SMTP password and reCAPTCHA keys in the old `Web.config` / `authController.cs` are in git history, so rotate them.
- Customer identity always comes from the token, never from the request body.
- Every state-changing frontend request is CSRF protected; the API uses bearer tokens (no cookies), so it needs no CSRF token.
- Login, registration, OTP and password-reset endpoints are rate limited per IP / email (file based, `storage/ratelimit`).

## Not verified here

The code was written on a machine without `pdo_sqlsrv`, so **no SQL has been run against your database yet**. What was checked: PHP syntax of every file, the router, JWT, validation, rate maths and error handling of the API (against a stubbed database), and the whole frontend in a browser against a mock API (login, deposit wizard end to end, all pages render, CSRF, session expiry, mobile layout). First thing to do on your side: set up `api/.env`, then run through register → verify → KYC → deposit → withdraw on a copy of the database.

Queries use the table and column names from `BackEnd/dbModel.edmx` (`regCustomers`, `tradePartners`, `depositOrder`, `withdrawOrder`, `StarWIthdrawal`, …). If a deployed database differs from that model, adjust the SQL in `api/src/Controllers` and `api/src/Services`.
