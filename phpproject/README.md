# BGL Capital - User Portal (UserSide)
## Core PHP & MySQL Architecture & Redesign Guide

This repository contains the complete specification, architecture, and migration blueprint for redesigning the **BGL Capital User Portal** from **ASP.NET MVC 5 (.NET Framework 4.8 / MS SQL Server)** to a clean, modern, secure **Core PHP (PHP 8.x) & MySQL** stack.

---

## 📑 Table of Contents
1. [Project Overview](#-project-overview)
2. [Current vs New Architecture](#-current-vs-new-architecture)
3. [Key Modules & Business Logic](#-key-modules--business-logic)
4. [Directory & Project Structure](#-directory--project-structure)
5. [System Prerequisites](#-system-prerequisites)
6. [Installation & Setup](#-installation--setup)
7. [Configuration Parameters](#-configuration-parameters)
8. [Security Improvements in PHP Redesign](#-security-improvements-in-php-redesign)
9. [Related Documentation](#-related-documentation)

---

## 🌟 Project Overview

**BGL Capital User Portal** is a customer-facing financial web application facilitating:
- Multi-step customer registration, automated email verification (OTP), KYC profile completion, and identity document uploads.
- Customer account approval lifecycle managed by BGL Capital operations.
- Forex & Trading account management (linking XM and partner trading accounts).
- Deposit requests: Uploading bank payment slips, calculating dynamic live currency exchange rates, company bank account selection, and tracking deposit order states.
- Withdrawal requests: Submitting withdrawal requests to verified customer bank accounts or crypto addresses with live exchange conversions and trading balance proof screenshots.
- Real-time order tracking: Order status updates (`Pending`, `Processing`, `Completed`, `Failed`) with administrative feedback and agent remarks.
- Multi-tier Affiliate / Referral Management: Custom referral links, link-click analytics, downline registration stage monitoring, and affiliate commission points.
- Star Rewards Loyalty Program: Points earned on deposits and withdrawals, with redemption to linked XM trading accounts (USD) or direct bank payouts (LKR).

---

## 🔄 Current vs New Architecture

| Dimension | Legacy ASP.NET MVC Application | Modern Core PHP & MySQL Redesign |
|---|---|---|
| **Language & Runtime** | C# / .NET Framework 4.8 | PHP 8.1+ (Object-Oriented, Type-hinted) |
| **Framework / Pattern** | ASP.NET MVC 5, Razor Views (`.cshtml`) | Core PHP MVC Architecture (Clean Front Controller) |
| **Database** | Microsoft SQL Server (EDMX Entity Framework 6) | MySQL 8.0+ / MariaDB (InnoDB, Prepared PDO) |
| **Authentication** | Custom Action Filter (`AuthorizeUserSessionAttribute`) | Reusable Session Middleware (`AuthMiddleware`) |
| **Password Storage** | Plaintext comparisons | Modern `password_hash()` & `password_verify()` (Argon2id/BCrypt) |
| **Email Service** | `System.Net.Mail.SmtpClient` | PHPMailer / Symfony Mailer via SMTP (Port 587/TLS) |
| **CSRF Protection** | ASP.NET AntiForgeryToken | Native CSRF Token Middleware & Blade/HTML helpers |
| **Front-End Stack** | Bootstrap 4/5, jQuery, FontAwesome | Preserved UI templates, Bootstrap, Vanilla JS / jQuery |
| **File Storage** | IIS Server Virtual Folders (`~/Uploads`, `~/CustomerRegImage`) | Structured `/public/uploads/` with mime-type & extension validation |

---

## 📦 Key Modules & Business Logic

### 1. Authentication & 4-Stage Onboarding Flow
The customer registration follows a strict sequential 4-stage pipeline:
```
[Registration] ──► [Stage 1: Email OTP Verification] ──► [Stage 2: KYC Profile Info]
                                                                    │
[Dashboard / Features] ◄── [Admin Approval] ◄── [Stage 4: Approval Pending] ◄── [Stage 3: Identity Doc Upload]
```
- **Registration**: Captures basic info, validates Google reCAPTCHA v2, tracks referral code (`rf?r={id}`) in session, sets `RegistrationStage = 1`, generates 6-digit OTP, and emails verification code.
- **Stage 1 (`EmailConfirmation`)**: User inputs 6-digit OTP. On match, updates `emailVerificationstatus = true`, `RegistrationStage = 2`.
- **Stage 2 (`KYCProcess`)**: Captures full name, NIC, phone, address, city, zip, DOB, and advances to `RegistrationStage = 3`.
- **Stage 3 (`reginformation`)**: Uploads front & back images of National Identity Card (NIC) or Passport. Saves files securely, records metadata in `verification_data`, advances to `RegistrationStage = 4`.
- **Stage 4 (`Pending`)**: Shows pending verification screen until administrator reviews documents and sets `customerPosition = 2` (Approved).

### 2. Live Exchange Rates & Dynamic Calculators
- Dynamic rates are fetched based on Trading Partner (e.g., XM), Exchange Type (`1 = Deposit`, `2 = Withdrawal`), Payment Method (Bank Transfer, Crypto USDT, etc.), and Currency (LKR, USD).
- Live formulas calculate:
  $$\text{LKR Equivalent} = \text{Amount in Currency} \times \text{Deposit Exchange Rate}$$
  $$\text{Withdrawal LKR} = \frac{\text{Withdrawal Amount} \times \text{Withdrawal Rate}}{\text{Deposit Base Rate}}$$
- Min/Max transaction limits are enforced per trading platform.

### 3. Deposit & Withdrawal Workflow
- **Deposit**: Customer selects partner platform, payment method, currency, and company bank account; inputs trading account number; uploads slip screenshot; order stored with status `1 (Pending)`.
- **Withdrawal**: Customer selects trading platform, chooses verified personal bank account (`customer_banks`), inputs withdrawal amount, uploads balance screenshot; order stored with status `1 (Pending)`.
- **Order Tracking**: Polling endpoint (`GetOngoingOrders`) returns transaction timeline, active status badge, and operator comments.

### 4. Affiliate & Referral System
- Unique referral link format: `https://portal.bglcapitalc.com/auth/rf?r={refer_mgt_id}`.
- Tracks incoming link clicks per day/month/year in `link_clicks`.
- Downline monitoring: Lists all referred users with their live onboarding stages (Basic, Email Verified, KYC, Complete).
- Affiliate commissions: Aggregates bonus points generated by referred customers on deposit and withdrawal approvals.

### 5. Star Rewards Loyalty Program
- Customers earn Star points on completed deposits and withdrawals.
- Redemptions allowed at milestone tiers (e.g., 5,000 points, 10,000 points).
- Payout channels:
  - **XM Trading Credit**: Converts star points to USD balance directly deposited into the customer's trading account.
  - **Direct Bank Payout**: Converts star points to USD, applies live USD/LKR exchange rate, and transfers LKR directly to customer's bank account.

---

## 📂 Directory & Project Structure

The proposed Core PHP structure follows clean MVC principles without bloating from heavy frameworks:

```
UserSide-PHP/
├── config/
│   ├── app.php                # Application name, timezone, base URL
│   ├── database.php           # PDO database connection configuration
│   ├── mail.php               # SMTP mail credentials and configuration
│   └── security.php           # reCAPTCHA keys, salt, session limits
├── core/
│   ├── Database.php           # Singleton PDO Database handler with prepared statements
│   ├── Router.php             # Lightweight Front Controller URL router
│   ├── Controller.php         # Base controller class with render() and json()
│   ├── Model.php              # Base PDO Model for CRUD queries
│   ├── Auth.php               # Session validation & onboarding stage guard
│   ├── CSRF.php               # CSRF token generator & validator
│   ├── Mailer.php             # PHPMailer wrapper for HTML email templates
│   └── Validator.php          # Request sanitation and validation rules
├── controllers/
│   ├── AuthController.php     # Login, Register, OTP, KYC, Document Upload, Logout
│   ├── HomeController.php     # Dashboard, Platform Accounts, Bank Management, Profile
│   ├── DepositController.php  # Deposit method, rate calculations, proof upload
│   ├── WithdrawalController.php# Withdrawal request, bank assignment, calculations
│   ├── TrackOrderController.php# Order history, ongoing live order status polling
│   ├── AffiliateController.php# Referral link generation, click tracker, downline
│   └── StarController.php     # Star loyalty points calculation and redemption
├── models/
│   ├── Customer.php           # reg_customers table queries
│   ├── DepositOrder.php       # deposit_orders table queries
│   ├── WithdrawOrder.php      # withdraw_orders table queries
│   ├── CustomerBank.php       # customer_banks queries
│   ├── TradePartner.php       # trade_partners queries
│   ├── ExchangeRate.php       # exchange_rates dynamic lookup
│   ├── Affiliate.php          # refer_managers & link_clicks queries
│   └── StarReward.php         # star_withdrawals and bonus calculation
├── views/
│   ├── layouts/
│   │   ├── main.php           # Main authenticated master layout (Sidebar, Navbar)
│   │   └── auth.php           # Guest authentication layout (Login, Register)
│   ├── auth/
│   │   ├── login.php
│   │   ├── register.php
│   │   ├── email_verify.php
│   │   ├── kyc_process.php
│   │   ├── upload_docs.php
│   │   └── forgot_password.php
│   ├── home/
│   │   ├── dashboard.php
│   │   ├── pending.php
│   │   ├── trading_platforms.php
│   │   ├── banks.php
│   │   └── profile.php
│   ├── deposit/
│   │   └── index.php
│   ├── withdrawal/
│   │   └── index.php
│   ├── track/
│   │   ├── index.php
│   │   ├── history.php
│   │   └── _ongoing_partial.php
│   ├── affiliate/
│   │   ├── index.php
│   │   ├── dashboard.php
│   │   └── members.php
│   └── star/
│       ├── index.php
│       └── rewards.php
├── email_templates/
│   ├── email_verification.html
│   ├── password_reset.html
│   └── password_changed.html
├── public/
│   ├── index.php              # Single Entry Point (Front Controller)
│   ├── .htaccess              # Apache URL Rewrite rules
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   ├── images/
│   │   └── vendor/
│   └── uploads/
│       ├── deposits/          # Customer deposit payment receipts
│       ├── withdrawals/       # Customer withdrawal balance proof screenshots
│       └── identity/          # Front and back images of NIC/Passport
├── database/
│   ├── schema.sql             # Complete MySQL 8.x DDL schema
│   └── seeds.sql              # Initial seed data (currencies, platforms, banks)
├── composer.json              # Autoloading and PHPMailer dependency
├── README.md                  # Project overview and setup instructions
└── DEVELOPMENT.md             # Developer architecture & technical specifications
```

---

## 💻 System Prerequisites

- **Web Server**: Apache 2.4+ (with `mod_rewrite` enabled) or Nginx 1.20+
- **PHP Version**: PHP 8.1 or PHP 8.2 (Required extensions: `pdo`, `pdo_mysql`, `curl`, `mbstring`, `fileinfo`, `openssl`, `json`)
- **Database Engine**: MySQL 8.0+ or MariaDB 10.5+
- **Dependency Manager**: Composer (used for PHPMailer / autoloading)

---

## 🚀 Installation & Setup

### 1. Clone & Set Up Directory
```bash
git clone <repository_url> user-side-php
cd user-side-php
composer install
```

### 2. Configure Database
1. Open your MySQL client (e.g., phpMyAdmin, MySQL Workbench, or CLI).
2. Create a database:
   ```sql
   CREATE DATABASE bgl_userside CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Import the database schema and seed data:
   ```bash
   mysql -u root -p bgl_userside < database/schema.sql
   mysql -u root -p bgl_userside < database/seeds.sql
   ```

### 3. Environment & Configuration
Copy `config/app.example.php` or edit `config/database.php`:
```php
return [
    'host'     => '127.0.0.1',
    'port'     => 3306,
    'database' => 'bgl_userside',
    'username' => 'root',
    'password' => '',
    'charset'  => 'utf8mb4'
];
```

Configure SMTP email settings in `config/mail.php`:
```php
return [
    'host'       => 'bglcapitalcorporation.com',
    'port'       => 587,
    'encryption' => 'tls',
    'username'   => 'news@bglcapitalcorporation.com',
    'password'   => 'YourStrongSmtpPassword',
    'from_email' => 'news@bglcapitalcorporation.com',
    'from_name'  => 'BGL Capital Corporation'
];
```

### 4. File Permissions
Ensure the upload directories are writable by the web server user (`www-data` or `IUSR` / Apache):
```bash
chmod -R 775 public/uploads
```

### 5. Web Server Configuration
Ensure `public/` is configured as the web document root.
- For Apache, `.htaccess` will automatically redirect all requests to `public/index.php`.
- For Nginx, use standard front-controller rewrite:
  ```nginx
  location / {
      try_files $uri $uri/ /index.php?$query_string;
  }
  ```

---

## 🔒 Security Improvements in PHP Redesign

1. **Password Hashing**: The legacy ASP.NET application stored and checked passwords as plain strings. The Core PHP implementation enforces `password_hash($password, PASSWORD_ARGON2ID)` or `PASSWORD_BCRYPT` with dynamic cost.
2. **SQL Injection Defense**: Replaces raw queries and fragile Entity Framework string building with strict **PDO Prepared Statements** across all models.
3. **Session Security**:
   - `session_regenerate_id(true)` upon successful login to prevent session fixation.
   - Session cookies configured with `HttpOnly`, `SameSite=Lax`, and `Secure` flags.
4. **File Upload Hardening**:
   - Randomizes file names with cryptographic UUID / microtime hashes.
   - Enforces strict MIME-type detection using `finfo_file` (not trusting client extensions).
   - Validates maximum file sizes (e.g., 5MB per receipt/ID image).
5. **CSRF Tokens**: Every state-altering `POST` request validates a session-bound CSRF token.
6. **XSS Protection**: Output encoding using a global `e()` / `htmlspecialchars()` helper on all view renders.

---

## 📖 Related Documentation
For full database schemas, entity relationship tables, class implementations, API specifications, and conversion algorithms, refer to:
- **[DEVELOPMENT.md](DEVELOPMENT.md)** - Full Technical Architecture, Database Schemas, Formulas & Code Migration Specifications.
