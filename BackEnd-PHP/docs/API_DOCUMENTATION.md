# BGL Capital Portal – API Documentation

Version 1.0 (draft) · Base URL (proposed): `https://portal.bglcapitalc.com/api/v1`

This document describes the REST API to build for the existing **BGL Capital customer portal** (ASP.NET MVC 5 / .NET 4.8, Entity Framework, SQL Server). The portal today is a server-rendered MVC app that uses cookie sessions and returns views/redirects. Every function in the current application is listed here, with:

- the **proposed REST endpoint** (JSON in / JSON out), and
- the **legacy MVC route** it replaces (`Controller/Action`), so the behaviour can be traced back to source.

The system lets customers register, pass KYC, **deposit** money to a trading platform (e.g. XM) through company bank accounts or other payment methods, **withdraw** from a trading platform to a bank/other method, track orders, earn and redeem **star rewards**, and act as **affiliates** who refer other customers.

> Items marked **⚠ Existing behaviour** describe how the old code works today and are worth deciding on before copying them into the new API.

---

## Table of contents

1. [Conventions](#1-conventions)
2. [Authentication & authorization](#2-authentication--authorization)
3. [Enumerations & business rules](#3-enumerations--business-rules)
4. [Auth & registration](#4-auth--registration)
5. [Customer profile](#5-customer-profile)
6. [Bank accounts](#6-bank-accounts)
7. [Trading platforms](#7-trading-platforms)
8. [Reference data & exchange rates](#8-reference-data--exchange-rates)
9. [Deposits](#9-deposits)
10. [Withdrawals](#10-withdrawals)
11. [Orders / tracking](#11-orders--tracking)
12. [Dashboard](#12-dashboard)
13. [Star rewards (customer)](#13-star-rewards-customer)
14. [Affiliate program](#14-affiliate-program)
15. [Group chat](#15-group-chat)
16. [Legacy route map](#16-legacy-route-map)
17. [Data model summary](#17-data-model-summary)
18. [Issues found in the old code](#18-issues-found-in-the-old-code)

---

## 1. Conventions

| Item | Value |
|---|---|
| Format | JSON (`application/json`); file uploads use `multipart/form-data` |
| Auth header | `Authorization: Bearer <accessToken>` (except public endpoints) |
| Time zone | All server dates/times are **Sri Lanka Standard Time (UTC+05:30)**. Return ISO-8601 with offset, e.g. `2026-10-22T14:30:00+05:30` |
| Money | Numbers (double in DB). Currency is explicit in each field name (`amountLKR`, `amountCurrency`, `amountUSD`) |
| IDs | Integers |
| Naming | `camelCase` in JSON |

### Standard response envelope

Success:

```json
{ "success": true, "data": { } }
```

Error:

```json
{ "success": false, "error": { "code": "VALIDATION_FAILED", "message": "Human readable message", "fields": { "email": "Invalid email" } } }
```

### HTTP status codes

| Code | Meaning |
|---|---|
| 200 | OK |
| 201 | Created |
| 400 | Validation error / bad input |
| 401 | Missing/expired token |
| 403 | Authenticated but not allowed (blocked, not KYC-approved, not an affiliate) |
| 404 | Resource not found |
| 409 | Conflict (e.g. email already registered) |
| 422 | Business rule violation (e.g. insufficient rewards) |
| 500 | Server error (return an `errorId`, do not leak stack traces) |

### Error codes

`VALIDATION_FAILED`, `INVALID_CREDENTIALS`, `ACCOUNT_BLOCKED`, `EMAIL_EXISTS`, `INVALID_OTP`, `CAPTCHA_FAILED`, `REGISTRATION_INCOMPLETE`, `NOT_APPROVED`, `NOT_AFFILIATE`, `NOT_FOUND`, `LIMIT_EXCEEDED`, `INSUFFICIENT_REWARDS`, `RATE_NOT_FOUND`, `FILE_REQUIRED`, `FILE_TYPE_NOT_ALLOWED`, `INTERNAL_ERROR`.

---

## 2. Authentication & authorization

The old app stores `customerID` in an ASP.NET session (timeout **2880 min = 48 h**) and the `[AuthorizeUserSession]` filter protects most pages. The new API replaces this with **JWT access + refresh tokens**.

**Access gates (derived from `AuthorizeUserSessionAttribute` and controller checks):**

| Gate | Rule | Failure |
|---|---|---|
| `authenticated` | Valid token | 401 |
| `notBlocked` | `customer.isBlock != true` and customer exists | 403 `ACCOUNT_BLOCKED` |
| `registrationComplete` | `registrationStage == 4` (email verified, KYC details, ID documents uploaded) | 403 `REGISTRATION_INCOMPLETE` (include `nextStep`) |
| `approved` | `customerPosition == 2` (admin approved) | 403 `NOT_APPROVED` |
| `affiliate` | A `referManager` row exists for the customer | 403 `NOT_AFFILIATE` |

Gate legend used below: **Public**, **Auth** (authenticated + not blocked), **Approved** (Auth + stage 4 + approved), **Affiliate** (Approved + affiliate).

> **Customer-ID rule:** the new API must take the customer from the token, **never from the request body/query**. The old code accepts `customerId`/`wcustomerid`/`customerid`/`affiliateID` from the client in several actions.

---

## 3. Enumerations & business rules

### Registration stage (`regCustomer.RegistrationStage`)

| Value | Meaning | Next step returned to client |
|---|---|---|
| 1 | Basic registration done, email not verified | `VERIFY_EMAIL` |
| 2 | Email verified | `KYC_DETAILS` |
| 3 | KYC personal details saved | `KYC_DOCUMENTS` |
| 4 | ID documents uploaded | `AWAIT_APPROVAL` or `DASHBOARD` |

### Customer position (`customerPosition`)

`1` = customer awaiting approval · `2` = approved (can use deposit/withdraw/rewards) · `3` = leader (per source comment; not used in code paths read).

### Order status

Deposits store `CurrentStatus` as a **string**, withdrawals `orderStatus` as an **int**. Expose both as the same code in the API:

| Code | Label shown to customers |
|---|---|
| 1 | Pending Order |
| 2 | BGL agent processing your Order |
| 3 | Completed |
| 4 | Failed |

Status changes are made by back-office staff (writes to `depositMonitor` / `withdrawMonitor`, which hold the admin `comment`, and `bonus` reward). **No customer endpoint changes order status.**

### Exchange type (`exchangeRate.typeofExchange`)

`1` = deposit rate · `2` = withdrawal rate.

### Reward (star) withdrawal status (`StarWIthdrawal.isApproved`)

`0` = pending · `1` = approved · `2` = rejected/cancelled (inferred: rewards deducted only when `0` or `1`).

### Reward balance

```
rewardBalance = SUM(depositMonitor.bonus for the customer's deposit orders)
              + SUM(withdrawMonitor.vbonus for the customer's withdrawal orders)
              - SUM(starWithdrawal.withAmount where isApproved in (0,1))
```

(`StarController.Index` subtracts everything with `isApproved != 2`, which also counts `NULL`/other values – use one consistent definition.)

**Redeemable tier** (`redeemAmount`):

| Balance | Redeemable |
|---|---|
| < 5000 | 0 |
| 5000 – 9999.99 | 5000 |
| ≥ 10000 | 10000 |

**Conversion** (`StarWithdrawalExchange`, id 1 if amount ≤ 5000, else id 2) gives `withdrawalAmountDoller` (USD value of the redeemed amount). For bank payout: `amountLKR = amountUSD × rate` of the active exchange rate where `typeofExchange=2, tradingplatformID=1, PaymentMethod=100`. Bonus-period variant (see §13) hard-codes 5000 → USD 20, 10000 → USD 40.

### Base rate pair

Payment method `100` + currency `10` is the base pair used by `GetCurrencyex` (it looks like the USD/LKR "dollar rate"). Other payment methods/currencies are converted through it:

- **Deposit:** `depositRate` = base rate (type 1); `withdrawalRate` = rate (type 2) of the platform/payment/currency the customer will later withdraw to (used for "outside" platform deposits).
- **Withdrawal:** reverse of the above. Comment in code: `(value × xm withdrawal rate) / usdt deposit rate`.

Confirm the semantics of `100` / `10` against the database lookup tables before relying on this.

---

## 4. Auth & registration

### 4.1 Register

`POST /auth/register` · **Public** · legacy `auth/Registration` (POST)

Request:

```json
{
  "firstName": "Nimal",
  "email": "nimal@example.com",
  "password": "********",
  "agreeToTerms": true,
  "referralId": 1039,
  "captchaToken": "<Google reCAPTCHA response>"
}
```

Rules:
- reCAPTCHA token verified against Google `siteverify` using the secret key (configure via environment, not in `Web.config`).
- Required: `firstName`, `email`, `password`. Email must be unique → 409 `EMAIL_EXISTS` (legacy message "Already Have Account").
- `referralId` = `referManager.refermgtID` (legacy stored it in `Session["affiliater"]` from the `rf` link). If present it is saved as `RefeManagerID`.
- Creates customer with `customerPosition=1`, `RegistrationStage=1`, `dateofJoin=today`, a random 6-digit `emailverificationcode`, then emails the code ("Email Verification - BGL CAPITAL").

Response `201`:

```json
{ "success": true, "data": { "customerId": 2201, "registrationStage": 1, "nextStep": "VERIFY_EMAIL" } }
```

### 4.2 Verify email

`POST /auth/verify-email` · **Public** (uses the registration token/customerId) · legacy `auth/Emailconfirmation` (POST)

```json
{ "email": "nimal@example.com", "code": "483920" }
```

Success sets `emailVerificationstatus=true`, `emailverifiyDate`, `RegistrationStage=2` → `nextStep: "KYC_DETAILS"`. Wrong code → 400 `INVALID_OTP`.

### 4.3 Resend verification code

`POST /auth/resend-verification` · **Public** · legacy `auth/ResendCode` · body `{ "email": "..." }` → `{ "sent": true }`. Rate limit this.

### 4.4 Login

`POST /auth/login` · **Public** · legacy `auth/Login` (POST)

```json
{ "email": "nimal@example.com", "password": "********" }
```

Response:

```json
{
  "success": true,
  "data": {
    "accessToken": "...", "refreshToken": "...", "expiresIn": 3600,
    "customer": {
      "customerId": 2201, "registrationStage": 4, "customerPosition": 2,
      "isAffiliate": true, "isApproved": true
    },
    "nextStep": "DASHBOARD"
  }
}
```

`nextStep` mapping (legacy redirects): stage 1 → `VERIFY_EMAIL`; 2 → `KYC_DETAILS`; 3 → `KYC_DOCUMENTS`; 4 & position 2 → `DASHBOARD`; 4 & position ≠ 2 → `AWAIT_APPROVAL`. Blocked users → 403 `ACCOUNT_BLOCKED` (legacy message "Too Many Account , Contact BGL Team"). Wrong email/password → 401 `INVALID_CREDENTIALS` (the legacy app distinguishes "Password Incorrect" vs "Username or Password Incorrect"; prefer one generic message to avoid account enumeration).

### 4.5 Refresh token / logout

- `POST /auth/refresh` · body `{ "refreshToken": "..." }` · new.
- `POST /auth/logout` · **Auth** · legacy `auth/Logout` (clears session + forms auth) → revoke refresh token.

### 4.6 Forgot password

`POST /auth/forgot-password` · **Public** · legacy `auth/ForgotPassword` (POST)

```json
{ "email": "nimal@example.com" }
```

Creates/updates a `forgetPassword` row with a new 6-digit `newEmailcode` and emails it ("Reset Password Verification - BGL CAPITAL"). Always return 200 (don't reveal whether the email exists); legacy returns "Invalid Email Address".

`POST /auth/forgot-password/resend` · legacy `auth/ResendCodePasswordReset`.

### 4.7 Reset password

`POST /auth/reset-password` · **Public** · legacy `auth/NewPassword` (POST)

```json
{ "email": "nimal@example.com", "code": "112233", "newPassword": "********" }
```

Valid code + email → password updated, confirmation email sent ("Password has been reset - BGL CAPITAL"). Invalid → 400 `INVALID_OTP`.

### 4.8 KYC – personal details

`GET /kyc/details` · **Auth** · legacy `auth/KYCProcess` (GET) – returns the saved profile fields (without password).
`PUT /kyc/details` · **Auth** · legacy `auth/KYCProcess` (POST)

```json
{
  "firstName": "Nimal", "lastName": "Perera", "mobileNumber": 771234567,
  "nic": "199012345678", "country": "Sri Lanka", "language": "en",
  "dateOfBirth": "1990-05-12", "addressNo": "12/A", "street": "Main St",
  "cityTown": "Colombo", "zipCode": "10100"
}
```

Preserves email, password, join date, position, leader/referral and verification fields. Moves the customer to the next KYC step (`nextStep: "KYC_DOCUMENTS"`).

> ⚠ Existing behaviour: `KYCProcess` POST writes `RegistrationStage = 2` and the *GET* of `reginformation` then promotes it to `3`. In the new API set stage `3` when details are saved and don't change state on a GET.

### 4.9 KYC – identity documents

`POST /kyc/documents` · **Auth** · `multipart/form-data` · legacy `auth/reginformation` (POST)

| Field | Type | Notes |
|---|---|---|
| `front` | file | ID front (legacy field `customFile1`), required |
| `back` | file | ID back (legacy field `customFile2`), required |

Files saved under `~/CustomerRegImage/IdentityImage/` as `yyyyMMddHHmmssfff{Front|Back}.ext`; two `verificationdata` rows are inserted (`customerID`, MIME type, file name, path, size). Sets `RegistrationStage = 4`. Max request size is 100 MB in `Web.config` (restrict per file, e.g. 5 MB; allow `jpg/png/pdf`).

`GET /kyc/status` · **Auth** · legacy `auth/CheckApproval` (polled by the "pending" page) →

```json
{ "success": true, "data": { "registrationStage": 4, "customerPosition": 2, "approved": true } }
```

### 4.10 Referral link click

`GET /referrals/{referralId}/click` · **Public** · legacy `auth/rf?r={id}`

Records a `linkClick` (`referMgtID`, date, month, year) and lets the client store `referralId` for registration. The public link format is `https://portal.bglcapitalc.com/auth/rf?r={refermgtID}`.

---

## 5. Customer profile

### 5.1 Get profile

`GET /customers/me` · **Auth** · legacy `Home/GetCustomerData` (+ `Home/Profile`)

```json
{
  "success": true,
  "data": {
    "customerId": 2201, "firstName": "Nimal", "lastName": "Perera", "mobileNumber": 771234567,
    "email": "nimal@example.com", "addressNo": "12/A", "street": "Main St", "cityTown": "Colombo",
    "registrationStage": 4, "customerPosition": 2, "isAffiliate": true
  }
}
```

Legacy returns `StreetAddress1/2`, `TownCity`; keep or rename consistently. Never return `password`.

### 5.2 Terms

`GET /content/terms` · legacy `Home/Terms` (static page; serve as content or link).

---

## 6. Bank accounts

Customer-owned payout accounts (`customerbankData`; soft-delete via `isVisible = 0`).

### 6.1 List

`GET /customers/me/bank-accounts` · **Auth** · legacy `Home/Bank` and `withdrawal/GetCustomerBankData`

```json
{ "success": true, "data": [
  { "bankAccountId": 17, "accountHolderName": "N Perera", "bankName": "BOC", "branchName": "Colombo 07", "accountNumber": "1234567" }
] }
```

### 6.2 Add

`POST /customers/me/bank-accounts` · **Auth** · legacy `Home/SaveBankData` and `withdrawal/SaveBankData` (duplicates)

```json
{ "accountHolderName": "N Perera", "bankName": "BOC", "branchName": "Colombo 07", "accountNumber": "1234567" }
```

Required: `accountHolderName`, `bankName`, `accountNumber`. Legacy success message: "Data saved successfully".

### 6.3 Delete (soft)

`DELETE /customers/me/bank-accounts/{bankAccountId}` · **Auth** · legacy `Home/deletebankdata` → sets `isVisible=0`.

> ⚠ Legacy does not verify the bank record belongs to the caller. The API must check ownership (404/403 otherwise).

---

## 7. Trading platforms

`tradePartner` rows are brokers/platforms (e.g. XM). Each has deposit/withdraw flags and min/max limits.

### 7.1 List active platforms (with the customer's account names)

`GET /trading-platforms` · **Auth** · legacy `Home/tradingplatform`

```json
{ "success": true, "data": [
  {
    "platformId": 1, "name": "XM", "image": "xm.png", "tradePartnerName": "XM Global",
    "isDeposit": true, "isWithdrawal": true,
    "deposit": { "min": 1000, "max": 500000 }, "withdrawal": { "min": 1000, "max": 500000 },
    "myAccount": "12345678"
  }
] }
```

Filter: `isActive = true`.

### 7.2 Save my account number for a platform

`PUT /trading-platforms/{platformId}/my-account` · **Auth** · legacy `Home/UpdateTradingPlatformData` (POST: `tpartID`, `newValue`)

```json
{ "accountName": "12345678" }
```

Upsert into `customerPlatformData` (`customerID`, `TradingplatformID`, `PlatformName`). Legacy returns `{ success, message: "Update successful" }`.

### 7.3 Order limits

`GET /trading-platforms/{platformId}/limits?type=deposit|withdrawal` · **Auth**
legacy `Deposit/getMinimumLimit?tradingID=` and `withdrawal/getMinimumLimit?tradingID=`

```json
{ "success": true, "data": { "min": 1000, "max": 500000 } }
```

Deposit uses `depoMinLimit/depoMaxLimit` when `isDeposit`; withdrawal uses `WithMinLimit/WithMaxLimit` when `isWithdrawal`. Platform inactive/not enabled → 404 (legacy: `{ "error": "No data found" }`).

---

## 8. Reference data & exchange rates

Used to build the deposit/withdraw forms. All **Auth**, all read-only. Rates come from `exchangeRate` where `isActive = true`.

### 8.1 Payment options for a platform

`GET /exchange/payment-methods?platformId=1&type=1`

legacy `Deposit/GetPaymentMethod` and `withdrawal/GetPaymentMethod` (`tradingPlatformId`, `typeOfExchange`). `type`: 1 deposit, 2 withdrawal.

```json
{ "success": true, "data": [
  { "paymentMethodId": 100, "paymentMethodName": "Bank Transfer", "currencyId": 10, "currencyName": "USD",
    "bglPartnerCode": "BGL01", "paymentMethodListId": 100 }
] }
```

(`bglPartnerCode` and `paymentMethodListId` are only returned by the deposit variant.)

### 8.2 Currencies for a payment method

`GET /exchange/currencies?platformId=1&type=1&paymentMethodId=100`

legacy `GetCurrencyMethod` (`getpayOption`) → `[{ "currencyId": 10, "currencyName": "USD" }]`.

### 8.3 Rates for a platform / payment method / currency

`GET /exchange/rates?platformId=1&type=1&paymentMethodId=100&currencyId=10`

legacy `Deposit/GetCurrencyex` and `withdrawal/GetCurrencyex` (the formulas differ by direction – see §3 "Base rate pair").

```json
{ "success": true, "data": {
  "depositRate": 320.5, "depositRateId": 41,
  "withdrawalRate": 1,  "withdrawalRateId": 1
} }
```

- Base case (`paymentMethodId=100`, `currencyId=10`): the secondary rate is `1` with id `1`.
- Otherwise both rates are looked up and each must be unique – none/duplicate → 422 `RATE_NOT_FOUND` (legacy throws a null reference → HTTP 500).

### 8.4 Latest rate for a currency

`GET /exchange/rates/latest?currencyId=10` · legacy `withdrawal/GetExchangeRate` →
`{ "rate": 320.5, "rateId": 41 }`; `{ "rate": 0, "rateId": 0 }` if none (ordered by `validDate` desc).

### 8.5 Company bank accounts (deposit destinations)

`GET /company-bank-accounts` · legacy `Deposit/DepositMethod` (`ViewBag.companyBank`, `comapnyBank where isActive`)

```json
{ "success": true, "data": [
  { "companyBankId": 3, "bankName": "Commercial Bank", "branch": "Colombo", "accountNumber": "8001234567",
    "accountName": "BGL Capital (Pvt) Ltd", "dailyLimit": 2000000, "color": "#0a3d91" }
] }
```

### 8.6 Bundle for the deposit form

`GET /deposits/form-options` · **Approved** · combines the lists loaded by `Deposit/DepositMethod` (GET): active company banks, active exchange rates, active trade partners.

Withdrawal form equivalent: `GET /withdrawals/form-options` · **Approved** · legacy `withdrawal/Orders` (GET): the customer's visible bank accounts, active rates, trade partners where `isWithdrawal = true`.

---

## 9. Deposits

Customer sends LKR (bank deposit or other method) and gets money credited to a trading platform account. Legacy: `Deposit/DepositMethod`.

### 9.1 Create deposit order

`POST /deposits` · **Approved** · `multipart/form-data`

| Field | Type | Req | Legacy field | Notes |
|---|---|---|---|---|
| `platformId` | int | ✔ | `depotradepatnerID` | Trading platform to credit |
| `platformAccountNumber` | string | ✔ | `xmAccountNumber` | Customer's account on the platform |
| `paymentMethodId` | int | ✔ | `depositPaymentOption` | See §8.1 |
| `currencyId` | int | ✔ | `depositCurrency` | See §8.2 |
| `amountCurrency` | number | ✔ | `depositAmountcurrency` | Amount in the platform currency |
| `amountLKR` | number | ✔ | `depositAmountLKR` | LKR amount the customer pays |
| `companyBankId` | int | – | `depositBankID` | Omit/0 when paying via non-bank method |
| `depositRate` | number | ✔ | `depositCurrencyRate` | Rate shown to the customer |
| `depositRateId` | int | ✔ | `exchangerRateID` | From §8.3 |
| `withdrawalRateId` | int | – | `withdrawalExchangeID` | From §8.3 |
| `withdrawalRate` | number | – | `withexchangeRates` | |
| `outsideWithdrawalPlatformId` | string | – | `outsidewithdrawplatform` | Customer's external platform id |
| `proof` | file | ✔ | `customFile2` | Payment slip / screenshot |

Behaviour:
- File saved to `~/Uploads/Deposit/yyyyMMddHHmmssfff.ext`; if the DB insert fails the orphan file is deleted.
- Order saved with `CurrentStatus="1"`, `orderDate`/`orderTime` = SL time.
- Server **must** validate: platform active and `isDeposit`; amount within `depoMinLimit..depoMaxLimit`; the rate ids are active and match the submitted rates; recompute `amountLKR` server-side rather than trusting the client.

Response `201`:

```json
{ "success": true, "data": { "depositId": 9001, "status": 1, "statusLabel": "Pending Order", "orderDate": "2026-10-22", "orderTime": "14:30:11" } }
```

Errors: 400 `FILE_REQUIRED` (legacy silently re-rendered the form), `LIMIT_EXCEEDED`, 403 `NOT_APPROVED`.

### 9.2 List / get

Use the order-tracking endpoints (§11). A single order: `GET /orders/deposits/{depositId}`.

---

## 10. Withdrawals

Customer withdraws from a trading platform; BGL pays to the customer's bank account or another method. Legacy: `withdrawal/Orders`.

### 10.1 Create withdrawal order

`POST /withdrawals` · **Approved** · `multipart/form-data`

| Field | Type | Req | Legacy field | Notes |
|---|---|---|---|---|
| `platformId` | int | ✔ | `withtradePartnerID` | Platform with `isWithdrawal=true` |
| `platformAccountNumber` | string | ✔ | `xmaccountNumber` | |
| `paymentMethodId` | int | ✔ | `withPaymentMethodID` | |
| `currencyId` | int | ✔ | `currencyID` | |
| `amountCurrency` | number | ✔ | `withamountcurr` | Amount withdrawn from the platform |
| `amountLKR` | number | ✔ | `withdrawAmountLKR` | LKR the customer receives |
| `bonus` | number | – | `bounus` | ⚠ client-supplied today; must be server-calculated or removed |
| `bankAccountId` | int | – | `bankID` | 0/omitted → paid by non-bank method |
| `withdrawalRate` | number | ✔ | `withdrawalcurrencyRate` | |
| `withdrawalRateId` | int | ✔ | `exchangerRateID` | |
| `depositRate` | number | – | `depoCurrencyRate` | Only when no bank account |
| `depositRateId` | int | – | `dexchangerRateID` | Only when no bank account |
| `outsideDepositPlatformId` | string | – | `customerPlatformid` | Only when no bank account |
| `proof` | file | ✔ | `customFile2` | Screenshot of the platform withdrawal |

Saved with `orderStatus=1`, `withorderdate/withordertime` = SL time; file stored in `~/Uploads/Withdrawal/`. The same server-side validation as deposits applies (limits via `WithMinLimit/WithMaxLimit`, bank belongs to the caller, rates active).

Response `201`: `{ "withdrawalId": 4501, "status": 1, "statusLabel": "Pending Order" }`.

> ⚠ Existing behaviour: if the upload is missing or an exception occurs, the legacy action silently re-renders the form (no error). The API must return 400/500 with a message.

---

## 11. Orders / tracking

All **Auth**. Deposits, withdrawals and reward withdrawals are returned in a unified shape (`transactiondata`):

```json
{
  "orderId": 9001, "orderType": "Deposit", "orderTypeId": 1,
  "orderDate": "2026-10-22", "orderTime": "14:30:11",
  "tradingPlatform": "XM", "platformAccount": "12345678",
  "sendAmount": 100.0, "receivedAmount": 32050.0,
  "paymentMethod": "Commercial Bank[8001234567]",
  "status": "Pending Order", "statusCode": 1,
  "message": "Agent comment from monitor table"
}
```

`orderTypeId`: 1 = Deposit, 2 = Withdrawal (reward withdrawals use `orderType: "Rewards Withdrawal"`, id 2).

Field mapping per type:

| Field | Deposit | Withdrawal |
|---|---|---|
| `sendAmount` | `depositAmountcurrency` | `withamountcurr` |
| `receivedAmount` | `depositAmountLKR` | `withdrawAmountLKR` |
| `paymentMethod` | company bank `name[accountNo]` if a bank was used, else payment-method name | customer bank `name[accountNo]` if `bankID`, else currency name |
| `message` | first `depositMonitor.comment` | first `withdrawMonitor.vcomment` |

### 11.1 Recent orders

`GET /orders/recent` · legacy `Trackmyorder/Index` – up to 5 deposits + 5 withdrawals.

### 11.2 All orders (history)

`GET /orders?type=deposit|withdrawal|reward&status=&from=&to=&page=1&pageSize=20` · legacy `Trackmyorder/pastorder` (returns everything unpaged; add paging and sorting by date desc).

### 11.3 Today's ongoing orders

`GET /orders/ongoing` · legacy `Trackmyorder/GetOngoingOrders` (partial view) – today's deposits and withdrawals plus today's reward withdrawals where `data != 1`. Reward-withdrawal statuses are `Pending` (`isApproved = 0`) or `Check Your Account` (otherwise). Reward rows: `tradingPlatform: "Star Rewards"`; paid to XM → `paymentMethod: "XM Account"`, amount in USD; paid to bank → `"Bank Account"`, amount in LKR.

### 11.4 Single order

`GET /orders/deposits/{id}`, `GET /orders/withdrawals/{id}` – new; must verify ownership.

---

## 12. Dashboard

`GET /dashboard` · **Approved** · legacy `Home/Index`

```json
{ "success": true, "data": {
  "totalDeposited": 5400.0,
  "totalWithdrawn": 1250000.0,
  "newsImages": { "xmNews": "https://www.bglcapitaltrading.com/Image/2.jpg?v=1761126000", "update": "https://www.bglcapitaltrading.com/Image/3.jpg?v=1761126000" }
} }
```

- `totalDeposited` = SUM `depositAmountcurrency` of the customer's deposits with `CurrentStatus="3"`.
- `totalWithdrawn` = SUM `withdrawAmountLKR` of withdrawals with `orderStatus=3`. ⚠ Note the two totals are in different units (platform currency vs LKR) – label clearly or normalise.
- News banner image URLs are on `https://www.bglcapitaltrading.com/Image/` with a Unix-timestamp cache-buster.

`GET /content/login-banner` · **Public** · legacy `auth/Login` (GET) → `{ "imageUrl": ".../Image/1.jpg?v=<ts>" }`.

`GET /customers/me/status` · **Auth** · legacy `Home/pending` → `{ "approved": false }` (use `/kyc/status`).

---

## 13. Star rewards (customer)

Customers earn rewards (`depositMonitor.bonus`, `withdrawMonitor.vbonus`, set by staff when orders complete) and redeem them in fixed tiers. Legacy: `StarController`.

### 13.1 Reward summary

`GET /rewards/summary` · **Approved** · legacy `Star/Index`

```json
{ "success": true, "data": {
  "depositRewards": 3200.0, "withdrawalRewards": 2600.0,
  "alreadyRedeemed": 0.0, "balance": 5800.0, "redeemableAmount": 5000,
  "bonusBalance": 0, "bonusRedeemableAmount": 0
} }
```

(`redeemableAmount` per §3. The bonus fields are hard-coded to 0 in the current code.)

### 13.2 Reward withdrawal history

`GET /rewards/withdrawals` – new (data lives in `StarWIthdrawal`; legacy only surfaces today's rows in the ongoing orders view).

### 13.3 Redeem to a trading account (XM)

`POST /rewards/withdrawals/xm` · **Approved** · legacy `Star/toxmReward`

```json
{ "xmAccount": "12345678", "amount": 5000 }
```

- `amount` must equal an allowed tier (5000 or 10000) and be ≤ `balance` → else 422 `INSUFFICIENT_REWARDS`.
- Creates `StarWIthdrawal`: `withAmount`, `thatDayBalance = balance − amount`, `isApproved=0`, `status=1`, `XMAccount`, `amountDoller` from `StarWithdrawalExchange`.
- ⚠ Legacy treats `amount ≤ 5000` as tier 1 and everything else as tier 2, with **no balance check**, and trusts `wcustomerid` from the form.

Response `201`: `{ "rewardWithdrawalId": 88, "amountUSD": 40, "status": "Pending" }`.

### 13.4 Redeem to bank

`POST /rewards/withdrawals/bank` · **Approved** · legacy `Star/toBankReward`

```json
{ "bankAccountId": 17, "amount": 5000 }
```

Creates `StarWIthdrawal` with `customerBankID`, `ExchangeID` = the active USD→LKR rate id, `amountDoller`, `amountLKR = amountDoller × rate`.

### 13.5 Bonus-period redemption

`POST /rewards/withdrawals/bonus-xm` · legacy `Star/bonustoxmReward` (`Star/Bonusrewards` page). Counts only orders on/after the hard-coded bonus date **2025-12-20**; tiers 5000 → USD 20, 10000 → USD 40. The corresponding bank variant (`bonustoBankReward`) and the affiliate bonus variants are commented out in code. Recommended: implement as a configurable campaign (`startDate`, tier table) or drop it.

---

## 14. Affiliate program

Any approved customer can become an affiliate. A `referManager` row holds the affiliate profile (`refermgtID` is the referral id). Customers who register through the link get `RefeManagerID = refermgtID`. Legacy: `affiliateController`, plus `Star/affiliate*`.

### 14.1 Affiliate profile & link

`GET /affiliate` · **Auth** · legacy `affiliate/Index`

```json
{ "success": true, "data": { "isAffiliate": true, "email": "nimal@example.com", "referralId": 1039,
  "referralLink": "https://portal.bglcapitalc.com/auth/rf?r=1039" } }
```

Legacy redirects to Login when the session's `affiliaterauthentication` is 0.

### 14.2 Become an affiliate

`POST /affiliate` · **Approved** · legacy `affiliate/startaff`

```json
{ "name": "Nimal Perera", "email": "nimal@example.com" }
```

Idempotent: if a row already exists nothing changes. Creates `referManager` (`customerID`, `Name`, `getEmail`, `AddDate`).

### 14.3 Affiliate dashboard

`GET /affiliate/dashboard` · **Affiliate** · legacy `affiliate/Dashboard`

```json
{ "success": true, "data": {
  "linkClicks": 134,
  "totalReferred": 25,
  "rewardBalance": 7200.0,
  "redeemableAmount": 5000,
  "bonusBalance": 0,
  "rewardWithdrawals": [
    { "id": 12, "date": "2026-10-01", "amount": 5000, "amountUSD": 40, "status": "Pending" }
  ]
} }
```

- `linkClicks` = count of `linkClick` for the affiliate.
- `totalReferred` = count of customers with `RefeManagerID = referralId`.
- `rewardBalance` = Σ over referred customers (**stage 4 only**) of `withdrawMonitor.vbonus + depositMonitor.bonus` − Σ affiliate `StarWIthdrawal.withAmount` where `isApproved ∈ {0,1}`.
- `rewardWithdrawals` = affiliate's reward withdrawals with `isApproved ∈ {0,1}` and `data != 1`.

### 14.4 Referred members

`GET /affiliate/members` · **Affiliate** · legacy `affiliate/AMembers`

```json
{ "success": true, "data": [
  { "customerId": 2205, "displayName": "Member-483920", "email": "****@****.com", "phone": "********",
    "registrationStage": "Complete", "starRewards": 1200.0 }
] }
```

Stage labels: 1 Basic Stage, 2 Email Verified, 3 KYP Process, 4 Complete. Names, e-mail and phone are masked on purpose – keep that privacy rule; use a stable pseudonym (legacy generates a **random** number per request, so the same member shows a different name every time). Sorted by `starRewards` desc.

> ⚠ Existing behaviour: `AMembers` filters withdrawals with `isApproved == 1 && isApproved == 0` (always empty), so its balance ignores prior redemptions. Use the `Dashboard` calculation.

### 14.5 Affiliate reward summary

`GET /affiliate/rewards` · **Affiliate** · legacy `Star/AffiliateRewards` – returns `{ affiliateId, balance, redeemableAmount }`.

### 14.6 Redeem affiliate rewards to XM

`POST /affiliate/rewards/withdrawals/xm` · **Affiliate** · legacy `Star/affiliatexm`

```json
{ "xmAccount": "12345678", "amount": 5000 }
```

### 14.7 Redeem affiliate rewards to bank

`POST /affiliate/rewards/withdrawals/bank` · **Affiliate** · legacy `Star/affiliatebank`

```json
{ "bankAccountId": 17, "amount": 5000 }
```

Both create `StarWIthdrawal` rows with `affiliateID` (instead of `customerID`) using the same tier and conversion rules as §13. The affiliate id must come from the token's customer → `referManager`, not the request body (legacy takes `affiliateID` from the form).

---

## 15. Group chat

A single global group chat (`GroupChatMessagelist`). Legacy: `ChatsController`. Hard-coded values: `GroupChatID = 1234`, `receiverID = 100`, `affilaiteID = 1234`.

### 15.1 Get messages

`GET /chat/messages?offset=0&limit=50` · **Auth** · legacy `Chats/GetMessages` (`offset`, `limit`, `customerID`)

Newest first (`gChatID` desc), paged by skip/take.

```json
{ "success": true, "data": [
  { "messageId": 5001, "groupChatId": 1234, "senderId": 2201, "firstName": "Nimal", "lastName": "Perera",
    "chatUsername": null, "message": "Hello", "sentAt": "2026-10-22T14:30:00+05:30",
    "isDeleted": false, "whoIs": null, "pingChat": null, "imageUrl": null, "affiliateId": 1234 }
] }
```

### 15.2 Send message

`POST /chat/messages` · **Auth** · legacy `Chats/SendMessage` (`message`, `sender`)

```json
{ "message": "Hello" }
```

Sender = token's customer. Returns `201` with the created message (legacy returns `true`). For real-time updates consider SignalR/WebSocket; the current UI polls `GetMessages`.

(`Chats/Group`, `Chats/test`, `Chats/test2` are views only.)

---

## 16. Legacy route map

MVC default route: `{controller}/{action}/{id}` → default `auth/Login`. Everything below is relative to `https://portal.bglcapitalc.com/`.

| Legacy route | Verb | Purpose | New endpoint |
|---|---|---|---|
| `auth/Login` | GET/POST | Login | `POST /auth/login` |
| `auth/Logout` | GET | Logout | `POST /auth/logout` |
| `auth/Registration` | GET/POST | Register (+reCAPTCHA) | `POST /auth/register` |
| `auth/rf?r=` | GET | Referral landing + click log | `GET /referrals/{id}/click` |
| `auth/Emailconfirmation` | GET/POST | Verify email OTP | `POST /auth/verify-email` |
| `auth/ResendCode` | POST | Resend verification code | `POST /auth/resend-verification` |
| `auth/ForgotPassword` | GET/POST | Start reset | `POST /auth/forgot-password` |
| `auth/ResendCodePasswordReset` | POST | Resend reset code | `POST /auth/forgot-password/resend` |
| `auth/NewPassword` | GET/POST | Set new password | `POST /auth/reset-password` |
| `auth/KYCProcess` | GET/POST | KYC personal details | `GET/PUT /kyc/details` |
| `auth/reginformation` | GET/POST | KYC document upload | `POST /kyc/documents` |
| `auth/CheckApproval` | GET | Poll approval | `GET /kyc/status` |
| `auth/timeout` | GET | Session-expired page | 401 response |
| `auth/temp` | GET | Unused view | – |
| `Home/Index` | GET | Dashboard | `GET /dashboard` |
| `Home/pending` | GET | "Awaiting approval" page | `GET /kyc/status` |
| `Home/Profile` | GET | Profile page | `GET /customers/me` |
| `Home/GetCustomerData` | GET | Profile JSON | `GET /customers/me` |
| `Home/Terms` | GET | Terms page | `GET /content/terms` |
| `Home/Bank` | GET | List bank accounts | `GET /customers/me/bank-accounts` |
| `Home/SaveBankData` | POST | Add bank account | `POST /customers/me/bank-accounts` |
| `Home/deletebankdata` | POST | Delete bank account | `DELETE /customers/me/bank-accounts/{id}` |
| `Home/tradingplatform` | GET | Platforms list | `GET /trading-platforms` |
| `Home/UpdateTradingPlatformData` | POST | Save platform account | `PUT /trading-platforms/{id}/my-account` |
| `Deposit/DepositMethod` | GET/POST | Deposit form / create | `GET /deposits/form-options`, `POST /deposits` |
| `Deposit/GetPaymentMethod` | GET | Payment methods | `GET /exchange/payment-methods` |
| `Deposit/GetCurrencyMethod` | GET | Currencies | `GET /exchange/currencies` |
| `Deposit/GetCurrencyex` | GET | Deposit rates | `GET /exchange/rates?type=1` |
| `Deposit/getMinimumLimit` | GET | Deposit limits | `GET /trading-platforms/{id}/limits?type=deposit` |
| `withdrawal/Orders` | GET/POST | Withdrawal form / create | `GET /withdrawals/form-options`, `POST /withdrawals` |
| `withdrawal/GetExchangeRate` | GET | Latest currency rate | `GET /exchange/rates/latest` |
| `withdrawal/getMinimumLimit` | GET | Withdrawal limits | `GET /trading-platforms/{id}/limits?type=withdrawal` |
| `withdrawal/SaveBankData` | POST | Add bank (dup.) | `POST /customers/me/bank-accounts` |
| `withdrawal/GetCustomerBankData` | GET | List banks (dup.) | `GET /customers/me/bank-accounts` |
| `withdrawal/GetPaymentMethod` | GET | Payment methods | `GET /exchange/payment-methods` |
| `withdrawal/GetCurrencyMethod` | GET | Currencies | `GET /exchange/currencies` |
| `withdrawal/GetCurrencyex` | GET | Withdrawal rates | `GET /exchange/rates?type=2` |
| `Trackmyorder/Index` | GET | Recent orders | `GET /orders/recent` |
| `Trackmyorder/pastorder` | GET | Order history | `GET /orders` |
| `Trackmyorder/GetOngoingOrders` | GET | Today's orders | `GET /orders/ongoing` |
| `Star/Index` | GET | Reward summary | `GET /rewards/summary` |
| `Star/rewards` | GET | Redeem page | (client) |
| `Star/Bonusrewards` | GET | Bonus redeem page | (client) |
| `Star/toxmReward` | POST | Redeem → XM | `POST /rewards/withdrawals/xm` |
| `Star/bonustoxmReward` | POST | Bonus redeem → XM | `POST /rewards/withdrawals/bonus-xm` |
| `Star/toBankReward` | POST | Redeem → bank | `POST /rewards/withdrawals/bank` |
| `Star/AffiliateRewards` | GET | Affiliate rewards page | `GET /affiliate/rewards` |
| `Star/affiliatexm` | POST | Affiliate → XM | `POST /affiliate/rewards/withdrawals/xm` |
| `Star/affiliatebank` | POST | Affiliate → bank | `POST /affiliate/rewards/withdrawals/bank` |
| `affiliate/Index` | GET | Affiliate home + link | `GET /affiliate` |
| `affiliate/startaff` | POST | Join affiliate program | `POST /affiliate` |
| `affiliate/Dashboard` | GET | Affiliate stats | `GET /affiliate/dashboard` |
| `affiliate/AMembers` | GET | Referred members | `GET /affiliate/members` |
| `Chats/Group` | GET | Chat page | (client) |
| `Chats/GetMessages` | GET | Load messages | `GET /chat/messages` |
| `Chats/SendMessage` | POST | Send message | `POST /chat/messages` |
| `test/*`, `Chats/test*` | – | Dev/test pages (`getcustomer`, `recap`, `quickdeposit`) | **Do not expose** |
| `exchangeRates/*` | – | CRUD scaffolding, entirely commented out | Not in scope (back-office) |

---

## 17. Data model summary

EF database-first context `BGLCapitalContext` (also an `.edmx` model `BGLCapitalEntities`).

| Table (entity) | Key fields |
|---|---|
| `regCustomers` / `customers` | `customerID`, `FName`, `LName`, `MobileNumber`, `NIC`, `email`, `Password`, `country`, `language`, `dob`, `addressNo`, `Street`, `city_town`, `Zipcode`, `AgreeToTerms`, `emailverificationcode`, `emailVerificationstatus`, `emailverifiyDate`, `RegistrationStage`, `customerPosition`, `isBlock`, `leaderID`, `RefeManagerID`, `dateofJoin`, `verificationComment` |
| `verificationdata` | `customerID`, `verificationDataType`, `fileName`, `filePath`, `filesize` |
| `forgetPassword` | `psID`, `customerID`, `email`, `newEmailcode` |
| `customerbankData` | `custBankID`, `customerID`, `Bankusername`, `bankName`, `branchName`, `accountNumber`, `isVisible` |
| `customerPlatformData` | `custTradeID`, `customerID`, `TradingplatformID`, `PlatformName` |
| `tradePartner` | `tpartID`, `tpartName`, `tpartImage`, `TradePatnerName`, `isDeposit`, `isWithdrawal`, `depoMin/MaxLimit`, `WithMin/MaxLimit`, `isActive` |
| `exchangeRate` | `exchange_rate_id`, `typeofExchange`, `tradingplatformID`, `PaymentMethod`, `CurrancyID`, `rate`, `validDate/Time`, `isActive`, `Limitation` |
| `PaymentMethodlist` | `paymentmothodID`, `PaymentMethodName`, `ExchangeType`, `BGLPartnerCode`, `isActive` |
| `CurrancyList` | `CurrencyID`, `CurrencyName`, `PaymentMethID`, `isActive` |
| `comapnyBank` | `comBank`, `comBankName`, `combankBranch`, `comBankAccountNo`, `AccountName`, `dailyLimit`, `BankColor`, `isActive` |
| `depositOrder` | `customdepositID`, `customerID`, `depotradepatnerID`, `depositPaymentOption`, `depositCurrency`, `depositAmountcurrency`, `depositAmountLKR`, `xmAccountNumber`, `depositBankID`, `depsitFile`, `depositCurrencyRate`, `exchangerRateID`, `withdrawalRate`, `withdrawalExchangeID`, `outsideWithdrawalplatformID`, `CurrentStatus`, `orderDate`, `orderTime`, `BonusAmount`, `userid` |
| `depositMonitor` | `depositOrderID`, `userID`, `ActionType`, `comment`, `bonus`, `affliaterbonus`, `affliaterID`, `ActionDateTime` |
| `withdrawOrder` | `withdrawalID`, `customerID`, `withtradePartnerID`, `withPaymentMethodID`, `currencyID`, `withamountcurr`, `withdrawAmountLKR`, `xmaccountNumber`, `bankID`, `fileupload`, `withdrawalcurrencyRate`, `exchangerRateID`, `outsidedepsitPlatformiD`, `depositeRate`, `depositRateExchangeID`, `bounus`, `orderStatus`, `withorderdate`, `withordertime` |
| `withdrawMonitor` | `withdrawOrderID`, `userID`, `wActionType`, `vcomment`, `vbonus`, `waffliaterbonus`, `waffliaterID`, `wActionDateTime` |
| `StarWIthdrawal` | `startwithid`, `customerID` / `affiliateID`, `withAmount`, `thatDayBalance`, `isApproved`, `status`, `customerBankID`, `XMAccount`, `ExchangeID`, `amountDoller`, `amountLKR`, `data`, `withDate`, `withTime` |
| `StarWithdrawalExchange` | `starwithexchangeID`, `starExchangeAmount`, `withdrawalAmountDoller` |
| `referManager` | `refermgtID`, `customerID`, `Name`, `getEmail`, `AddDate`, `pointMgtID` |
| `linkClick` | `referMgtID`, `LinkUrl`, `clickCount`, `clickDate/Month/Year` |
| `GroupChatMessagelist` | `gChatID`, `GroupChatID`, `senderID`, `receiverID`, `ChatMessege`, `sendDate`, `isDelte`, `whois`, `pingchat`, `imageup`, `affilaiteID`, `chatusername` |
| Others (back-office, not used by customer flows read here) | `Comapny`, `leaderManager`, `tradePartner`, `systemLogin`, `userData`, `systemImage`, `StarCalculater`, `sysdiagram` |

---

## 18. Issues found in the old code

These affect how the API should be built. Highest priority first.

**Security**
1. **Plaintext passwords.** `regCustomer.Password` is stored and compared as plain text (`Login`, `NewPassword`, `Registration`). Hash with bcrypt/Argon2 (`PBKDF2` at minimum) and migrate on next login.
2. **Secrets in source.** SMTP password (`news@bglcapitalc.com`, in `authController`, also in commented code and `testController`) and reCAPTCHA keys (`Web.config`) are committed. Move to environment variables/secret store and **rotate them now**, since they are in git history.
3. **Client-supplied identity.** `Star/toxmReward`, `toBankReward`, `affiliatexm`, `affiliatebank`, `SaveBankData`, `Chats/SendMessage`, `Chats/GetMessages` take the customer/affiliate id from the request. Any logged-in user can act as another. Derive from the token.
4. **Missing authorization.** `Star/toxmReward`, `bonustoxmReward`, `toBankReward`, `affiliatexm`, `affiliatebank`, `Chats/*`, `Trackmyorder/pastorder`, `Home/GetCustomerData`, `Deposit/*` JSON helpers, `auth/ResendCode*` have no `[AuthorizeUserSession]`. `Home/deletebankdata` deletes any bank id without ownership check.
5. **Weak OTPs.** Codes use `System.Random` (6 digits, no expiry, no attempt limit, reused until changed). Use a crypto RNG, 10-minute expiry, attempt limiting and single use. Password-reset resend even sends `emailverificationcode` instead of the reset code.
6. **No CSRF/XSS hardening on state-changing JSON actions**, and no rate limiting on login/OTP/register.
7. **Uploads.** Extension taken from the user-supplied file name with no type/size check; files stored in the web root (`~/Uploads`, `~/CustomerRegImage`) with absolute server paths in the DB. Validate type/size, store outside web root, serve through an authorised endpoint. Some uploaded deposit/withdrawal images are currently untracked in git (`Uploads/Deposit/*.jpeg`, `Uploads/Withdrawal/*.jpeg`) – do not commit customer documents.
8. **Error disclosure.** `Deposit/DepositMethod` puts `ex.ToString()` in `ViewBag.Error`; `Trackmyorder` returns `ex.Message`; `ForgotPassword` returns `ex.ToString()`.

**Business logic**
9. Reward redemption has **no balance check**, no tier validation (any amount ≤ 5000 uses tier 1; any amount > 5000 tier 2) and is not transactional → double-spend possible via concurrent requests.
10. Deposit/withdrawal amounts, rates and `bounus` come from the client; no min/max limit enforcement on the server (limits are only fetched for the UI).
11. Registration stage handling is inconsistent (KYC POST sets 2, `reginformation` GET sets 3 as a side effect; comments describe a different numbering).
12. `AMembers` uses an impossible filter (`isApproved == 1 && isApproved == 0`).
13. `UpdateTradingPlatformData` returns a MVC `View()` on first insert and JSON on update.
14. Duplicate endpoints (`SaveBankData`, bank list, payment-method/currency lookups) exist in two controllers with slightly different behaviour.
15. The "now" timestamp (`SLLKTime`) is captured **once per controller instance** and `TimeZoneInfo.FindSystemTimeZoneById("Sri Lanka Standard Time")` is Windows-only; compute per request and consider storing UTC.
16. Mixed types: `CurrentStatus` is a string while `orderStatus` is an int; `customerWithdrawal.withdrawAmountLKR` is a string while the entity uses double.
17. `Registration` swallows all exceptions (`catch { return View(); }`); several actions catch and ignore errors.
18. Hard-coded values: bonus date `2025-12-20`, reward tiers 5000/10000, base rate pair `100/10`, platform id `1` for USD→LKR, chat ids `1234/100`, URLs (`portal.bglcapitalc.com`, `bglcapitaltrading.com`). Move to configuration.

---

### Suggested implementation notes

- Keep EF models; create a Web API 2 project (or ASP.NET Core) with a service layer so MVC and API share business logic (rewards balance, rate lookup, order creation).
- Generate an OpenAPI/Swagger spec from the controllers; this document can seed the contract.
- Add idempotency keys on `POST /deposits`, `POST /withdrawals`, and reward redemption.
- Log with a correlation id (existing `Helpers/ErrorLogger.cs` returns an error id) and return it as `error.errorId`.

---

## 19. Corrections made while building the PHP version

The PHP implementation in `BackEnd-PHP/` follows this document with these changes, found by reading the old forms' JavaScript:

1. **Money fields were mis-named above.** In the old database `depositAmountcurrency` is what the customer *pays* (in the chosen currency) and `depositAmountLKR` is the amount *credited* to the trading account (platform currency). Likewise for withdrawals: `withamountcurr` is taken from the platform and `withdrawAmountLKR` is the payout. The API now takes only `payAmount` (deposit) / `amount` (withdrawal) from the client and computes the other side on the server: `converted = floor(amount × withdrawalRate ÷ depositRate, 2 dp)`.
2. **Limits apply to the platform-currency amount**: the credited amount for deposits, the withdrawn amount for withdrawals.
3. **Rates are never client-supplied.** The client sends platform, payment method, currency and amount; the server looks up the active rates (`RateService`).
4. `bonus` on withdrawals is no longer accepted from the client.
5. **Register and verify-email return tokens**, so the client can continue onboarding (KYC) without logging in again. `logout` is stateless (the client discards the tokens).
6. Password-reset codes are single use (`newEmailcode` is cleared); OTP, login, register and reset endpoints are rate limited.
7. Reward redemption runs inside a transaction guarded by `sp_getapplock`, checks the balance, and only accepts the tiers 5000 / 10000. The bonus-period endpoint needs `BONUS_START_DATE` set.
