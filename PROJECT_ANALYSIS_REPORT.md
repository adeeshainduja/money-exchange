# BGL Capital Portal — Project Analysis & Frontend–Backend Integration Guide

---

## 1. Technical Vocabulary (Simple English Glossary)

* **Frontend**: The visual part of the website that runs in the user's web browser (HTML, buttons, input boxes, CSS styles).
* **Backend**: The server-side code that executes behind the scenes to handle business logic, security, and database operations.
* **REST API (Application Programming Interface)**: A structured messenger protocol where frontend and backend exchange data using standardized HTTP requests (GET, POST, PUT, DELETE) and JSON data.
* **JSON (JavaScript Object Notation)**: A lightweight, human-readable data format used to transmit structured records (e.g., `{"name": "Adeesha", "status": "approved"}`).
* **Database (DB)**: Permanent digital storage where user profiles, transactions, and rates are saved.
* **PDO (PHP Data Objects)**: The standard database abstraction interface built into PHP for secure query execution.
* **JWT (JSON Web Token)**: A cryptographically signed token issued upon login that authenticates requests without requiring server-side session lookups on every API call.
* **Session**: A server-side state store that keeps a user logged in across multiple page requests.
* **CSRF (Cross-Site Request Forgery) Token**: A secret security token embedded in forms to ensure submissions originate from your authentic application.
* **CORS (Cross-Origin Resource Sharing)**: A browser security policy that restricts web pages from requesting resources from a domain or port different from the one that served the page.
* **Monolith**: An architecture where frontend views, backend logic, and database operations reside in a single codebase.
* **Decoupled (Client–Server)**: An architecture where the frontend web client and backend REST API are built and run as independent applications.

---

## 2. Task 1: Project Overview

### 2.1 What is this project?
This repository is an **online financial money exchange and trading deposit/withdrawal portal** called **BGL Capital**.

### 2.2 Main Purpose
The application enables retail traders to:
1. Register and complete identity verification (**KYC — Know Your Customer**).
2. Deposit local currency (LKR) to fund external trading accounts (e.g., **XM**, **Deriv**, **Skrill**) via company bank accounts.
3. Withdraw funds from external trading platforms back into their personal bank accounts.
4. View live currency exchange rates with automated conversion formulas.
5. Earn and redeem **Star Rewards** loyalty points.
6. Participate in an **Affiliate Program** to earn commissions from referrals.
7. Access real-time **Order Tracking** and a customer **Group Chat**.

### 2.3 Application Workflow
```
[1. Registration] ──► 6-digit Email OTP Verification
       │
       ▼
[2. KYC Details]  ──► Full Name, Address, NIC/Passport Number
       │
       ▼
[3. KYC Upload]   ──► Front & Back Identity Card Images
       │
       ▼
[4. Approval]     ──► Pending Admin Review ──► [Approved] ──► Dashboard, Deposits & Withdrawals
```

### 2.4 Technologies Used

| Layer | Technologies |
|---|---|
| **Frontend** | Vanilla PHP (server-side rendering), HTML5, CSS3, Vanilla JavaScript (ES6+), Bootstrap 5, Bootstrap Icons |
| **Backend** | Plain PHP 8.1+ / 8.5 (Custom Router / Controller pattern, no heavy framework) |
| **Database** | MySQL 8.x (in `phpproject/`) or Microsoft SQL Server (in `BackEnd-PHP/api/`) |
| **Authentication** | JWT (JSON Web Tokens) in API; PHP Native Sessions in Web Frontend |
| **Email Service** | PHPMailer / Custom SMTP Mailer with HTML templates |

### 2.5 Important Folders and Files

```
d:\Intern\09\
├── BackEnd-PHP/                   ──► Decoupled Architecture
│   ├── api/                       ──► REST API Backend
│   │   ├── public/index.php       ──► API Entry Point
│   │   ├── src/Controllers/       ──► Auth, KYC, Deposit, Withdrawal, Reward, Chat Controllers
│   │   ├── src/Core/              ──► Router, Db, Auth, Jwt, Validator, RateLimiter, Upload
│   │   ├── src/Services/          ──► RateService, RewardService, OrderService
│   │   └── templates/             ──► Email HTML templates (OTP, reset password)
│   ├── web/                       ──► Web Frontend Client
│   │   ├── public/index.php       ──► Web Entry Point (/login, /dashboard, etc.)
│   │   ├── public/assets/         ──► CSS, app.js, images
│   │   ├── src/Api.php            ──► Server-side cURL API Client
│   │   ├── src/Pages/             ──► Web Page Controllers & Ajax Proxy Handlers
│   │   └── views/                 ──► Blade-style PHP Views (auth, kyc, layout, pages)
│   └── docs/                      ──► OpenAPI 3.0 specification & API documentation
│
└── phpproject/                    ──► Monolithic Architecture & Static Prototypes
    ├── *.html                     ──► Static UI prototypes (login.html, dashboard.html, etc.)
    ├── controllers/               ──► Monolithic Controllers
    ├── models/                    ──► PDO Models (Customer, DepositOrder, CustomerBank, etc.)
    ├── views/                     ──► PHP View templates
    ├── database/                  ──► MySQL schema.sql and seeds.sql
    └── config/                    ──► database.php and app.php
```

---

## 3. Task 2: Frontend Analysis

The repository contains two frontend implementations:

### 3.1 Static Mockups (`phpproject/*.html`)
* **Framework**: Plain HTML5, Bootstrap 5 (CDN), custom CSS (`style.css`, `dashboard.css`), and `script.js`.
* **State**: Prototype only. Links are hardcoded (e.g., `<a href="dashboard.html">`) and forms do not submit to a backend.

### 3.2 Dynamic Web Client (`BackEnd-PHP/web/`)
* **Framework**: Server-rendered PHP with Vanilla JavaScript (`app.js`).
* **State**: Production-ready. Communicates with `BackEnd-PHP/api/` via `src/Api.php` (cURL) and `/ajax/` proxies.

### 3.3 Page Inventory & Functionality

| Route / File | View File | Purpose |
|---|---|---|
| `GET /` | `views/layout/guest.php` | Landing page explaining platform features, rates, and security. |
| `GET /login` | `views/auth/login.php` | User authentication form with email and password. |
| `GET /register` | `views/auth/register.php` | Account creation form (name, email, phone, referral code). |
| `GET /verify-email` | `views/auth/verify.php` | 6-digit OTP email verification input. |
| `GET /forgot-password`| `views/auth/forgot.php` | Request password reset code via email. |
| `GET /reset-password` | `views/auth/reset.php` | Submit new password with reset code. |
| `GET /kyc` | `views/kyc/details.php` | Personal KYC details collection (DOB, address, NIC number). |
| `GET /kyc/documents` | `views/kyc/documents.php` | Front and back ID card document uploads. |
| `GET /pending` | `views/kyc/pending.php` | Verification pending screen with automatic status check. |
| `GET /dashboard` | `views/pages/dashboard.php` | Customer overview: balance, deposits, withdrawals, star points. |
| `GET /deposit` | `views/pages/deposit.php` | Deposit creation wizard: platform selection, rate lookup, proof upload. |
| `GET /withdraw` | `views/pages/withdraw.php` | Withdrawal wizard: select bank, specify amount, rate calculation. |
| `GET /orders` | `views/pages/orders.php` | Ongoing and historical order tracking. |
| `GET /banks` | `views/pages/banks.php` | Add and delete customer personal bank accounts. |
| `GET /platforms` | `views/pages/platforms.php`| Manage linked trading platform accounts (e.g. XM account ID). |
| `GET /rewards` | `views/pages/rewards.php` | Star loyalty rewards balance, tier status, and redemption options. |
| `GET /affiliate` | `views/pages/affiliate-*.php` | Affiliate center: referral link, downline members, commissions. |
| `GET /chat` | `views/pages/chat.php` | Community group chat. |

---

## 4. Task 3: Backend Analysis

### 4.1 Framework & Architecture
* Custom modern PHP 8 architecture without third-party frameworks.
* Clean separation of concerns: Single Front Controller (`public/index.php`) $\rightarrow$ Router (`src/routes.php`) $\rightarrow$ Controllers $\rightarrow$ Services $\rightarrow$ PDO Database Wrapper.

### 4.2 Security & Authentication
1. **JWT Authentication**: Login issues `accessToken` (1 hour expiry) and `refreshToken` (30 days expiry).
2. **Access Gates**:
   * `auth`: Requires a valid JWT token and an unblocked customer record.
   * `approved`: Requires `RegistrationStage == 4` and `customerPosition == 2` (admin approval).
   * `affiliate`: Requires approved status plus an affiliate record (`referManager`).
3. **Password Security**: Supports `bcrypt` hashing with fallback to `plain` mode for legacy database compatibility.
4. **Rate Limiting**: File-based rate limiter in `storage/ratelimit` protecting authentication endpoints.
5. **CSRF Protection**: All POST submissions on the web frontend validate session-bound CSRF tokens.

### 4.3 Key REST Endpoints

| Method | Endpoint | Gate | Description |
|---|---|---|---|
| `GET` | `/health` | None | API status heartbeat. |
| `POST` | `/auth/register` | None | Registers customer and sends email OTP. |
| `POST` | `/auth/verify-email` | None | Validates OTP and updates stage. |
| `POST` | `/auth/login` | None | Authenticates user; returns JWT token pair. |
| `GET` | `/kyc/details` | `auth` | Fetches personal KYC details. |
| `PUT` | `/kyc/details` | `auth` | Updates KYC details. |
| `POST` | `/kyc/documents` | `auth` | Uploads ID card image files. |
| `GET` | `/kyc/status` | `auth` | Returns onboarding stage and approval state. |
| `GET` | `/dashboard` | `approved` | Returns dashboard statistics and banner data. |
| `GET` | `/exchange/rates` | `auth` | Fetches live conversion rates. |
| `GET` | `/deposits/form-options` | `approved` | Returns platform options and company bank accounts. |
| `POST` | `/deposits` | `approved` | Submits a deposit order with receipt image. |
| `GET` | `/withdrawals/form-options`| `approved` | Returns withdrawal limits and customer banks. |
| `POST` | `/withdrawals` | `approved` | Submits a withdrawal request. |
| `GET` | `/orders/ongoing` | `auth` | Returns active pending orders. |
| `GET` | `/rewards/summary` | `approved` | Calculates current Star Points and redeemable balance. |
| `GET` | `/affiliate/dashboard` | `affiliate` | Fetches referral link clicks, downline, and earnings. |
| `GET` | `/chat/messages` | `auth` | Reads community chat history. |
| `POST` | `/chat/messages` | `auth` | Posts a new chat message. |

---

## 5. Task 4: Frontend & Backend Connection Matrix

| Feature | Frontend Page | Backend Endpoint | Status | Work Required |
|---|---|---|---|---|
| User Login | `views/auth/login.php` | `POST /auth/login` | **Pre-wired** | Create `.env` files with `API_URL`. |
| User Register | `views/auth/register.php` | `POST /auth/register` | **Pre-wired** | Set `MAIL_DRIVER=log` for local testing. |
| Email OTP | `views/auth/verify.php` | `POST /auth/verify-email` | **Pre-wired** | Works via local mail log. |
| KYC Details | `views/kyc/details.php` | `PUT /kyc/details` | **Pre-wired** | Functional. |
| KYC Uploads | `views/kyc/documents.php` | `POST /kyc/documents` | **Pre-wired** | Ensure `api/storage/uploads` is writable. |
| Approval Polling | `views/kyc/pending.php` | `GET /kyc/status` | **Pre-wired** | Works via `/ajax/kyc-status`. |
| Dashboard Data | `views/pages/dashboard.php` | `GET /dashboard` | **Pre-wired** | Functional. |
| Dynamic Rate Calculation | `views/pages/deposit.php` | `GET /exchange/rates` | **Pre-wired** | Works via `/ajax/rates`. |
| Submit Deposit | `views/pages/deposit.php` | `POST /deposits` | **Pre-wired** | Multipart form submission wired. |
| Submit Withdrawal | `views/pages/withdraw.php` | `POST /withdrawals` | **Pre-wired** | Functional. |
| Manage Bank Accounts | `views/pages/banks.php` | `POST /customers/me/bank-accounts` | **Pre-wired** | Add / soft-delete wired. |
| Order Tracking | `views/pages/orders.php` | `GET /orders/ongoing` | **Pre-wired** | JavaScript auto-polls every 8s. |
| Star Rewards | `views/pages/rewards.php` | `POST /rewards/withdrawals/*` | **Pre-wired** | XM and Bank redemption wired. |
| Affiliate Program | `views/pages/affiliate-*.php` | `GET/POST /affiliate` | **Pre-wired** | Functional. |
| Group Chat | `views/pages/chat.php` | `GET/POST /chat/messages` | **Pre-wired** | Polled via `/ajax/chat`. |
| Static HTMLs | `phpproject/*.html` | None | **Not Connected** | Pure UI prototypes. |

### Technical Integration Details:
* **CORS**: Not an issue. The frontend uses a **Backend-For-Frontend (BFF)** pattern. The browser makes requests to `localhost:8080/ajax/...` (same-origin). The PHP web server forwards these requests server-to-server via cURL to `localhost:8081/api/v1`.
* **Token Storage**: JWT tokens remain in `$_SESSION['tokens']` on the web server; they are never exposed in browser cookies or client-side storage.

---

## 6. Task 5: Step-by-Step Development Roadmap

### Task 5.1: Create Environment Configuration Files
* **Action**: Copy `BackEnd-PHP/api/.env.example` to `api/.env` and `BackEnd-PHP/web/.env.example` to `web/.env`.
* **Rationale**: Both applications require `.env` files to locate ports, keys, and endpoints.
* **Files Affected**: `BackEnd-PHP/api/.env`, `BackEnd-PHP/web/.env`.
* **Testing**: Verify both `.env` files exist on disk.

### Task 5.2: Configure JWT Secret and Development Mailer
* **Action**: Generate a 64-character random string and assign it to `JWT_SECRET` in `api/.env`. Set `MAIL_DRIVER=log`.
* **Rationale**: Ensures token generation works and redirects emails to `api/storage/logs/mail.log` for offline development.
* **Files Affected**: `BackEnd-PHP/api/.env`.
* **Testing**: Inspect `api/.env` values.

### Task 5.3: Database Setup & Driver Alignment
* **Action**: Determine target database engine.
  * Your PHP environment has `pdo_mysql` installed.
  * If using MySQL: adapt `BackEnd-PHP/api/src/Core/Db.php` to use `mysql:` DSN and load `phpproject/database/schema.sql`.
  * If using SQL Server: install the Microsoft ODBC Driver and `php_pdo_sqlsrv` extension in `php.ini`.
* **Rationale**: The API cannot authenticate users without an active database connection.
* **Files Affected**: `BackEnd-PHP/api/src/Core/Db.php`, `BackEnd-PHP/api/.env`.
* **Testing**: Run a test query or access `/api/v1/health`.

### Task 5.4: Launch the REST API Server
* **Action**: Start the API server on port 8081:
  `php -S 127.0.0.1:8081 -t public public/index.php`
* **Rationale**: Provides backend services for the web frontend.
* **Files Affected**: `BackEnd-PHP/api/public/index.php`.
* **Testing**: Request `http://127.0.0.1:8081/api/v1/health` and verify `{"status":"ok"}`.

### Task 5.5: Launch the Web Frontend Client
* **Action**: Start the web client on port 8080:
  `php -S 127.0.0.1:8080 -t public public/index.php`
* **Rationale**: Serves HTML pages to the browser.
* **Files Affected**: `BackEnd-PHP/web/public/index.php`.
* **Testing**: Open `http://127.0.0.1:8080` in a browser.

### Task 5.6: End-to-End User Verification Flow
* **Action**: Register a test user $\rightarrow$ read OTP from `api/storage/logs/mail.log` $\rightarrow$ complete KYC $\rightarrow$ verify dashboard rendering.
* **Rationale**: Validates the complete browser $\rightarrow$ frontend $\rightarrow$ API $\rightarrow$ database chain.
* **Testing**: Complete full registration cycle via browser UI.

---

## 7. Task 6: Execution Instructions

### Step 1: Create Environment Files (PowerShell)
```powershell
# Copy API environment template
Copy-Item "d:\Intern\09\BackEnd-PHP\api\.env.example" "d:\Intern\09\BackEnd-PHP\api\.env"

# Copy Web environment template
Copy-Item "d:\Intern\09\BackEnd-PHP\web\.env.example" "d:\Intern\09\BackEnd-PHP\web\.env"
```

### Step 2: Generate and Set JWT Secret
```powershell
php -r "echo bin2hex(random_bytes(32));"
```
Paste the generated output into `d:\Intern\09\BackEnd-PHP\api\.env` under `JWT_SECRET`. Ensure `MAIL_DRIVER=log`.

### Step 3: Run the API Server (Terminal 1)
```powershell
cd d:\Intern\09\BackEnd-PHP\api
php -S 127.0.0.1:8081 -t public public/index.php
```

### Step 4: Run the Web Server (Terminal 2)
```powershell
cd d:\Intern\09\BackEnd-PHP\web
php -S 127.0.0.1:8080 -t public public/index.php
```

### Step 5: Test Connection
* **API Healthcheck**: [http://127.0.0.1:8081/api/v1/health](http://127.0.0.1:8081/api/v1/health)
* **Frontend Portal**: [http://127.0.0.1:8080](http://127.0.0.1:8080)

---

## 8. Recommended Next Step

> [!IMPORTANT]
> **Start with Task 5.1 & 5.2 (Environment Setup):**
> 1. Create `BackEnd-PHP/api/.env` and `BackEnd-PHP/web/.env`.
> 2. Generate a secure `JWT_SECRET` and set `MAIL_DRIVER=log`.
> 
> *Awaiting your approval before making any file modifications.*
