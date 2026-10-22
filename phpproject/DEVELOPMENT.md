# BGL Capital User Portal - Technical Development & Migration Guide
## Comprehensive Architecture, Database Schema, and Core PHP Implementation

This document serves as the exhaustive technical reference manual for engineering teams migrating and developing the **BGL Capital User Portal** using **Core PHP 8.1+** and **MySQL 8.0+**.

---

## 📋 Table of Contents
1. [Component Migration Mapping](#1-component-migration-mapping)
2. [MySQL 8.x Database Schema (Complete DDL)](#2-mysql-8x-database-schema-complete-ddl)
3. [Initial Seed Data (DML)](#3-initial-seed-data-dml)
4. [State Machines & Business Algorithms](#4-state-machines--business-algorithms)
   - [Customer Onboarding & Verification Pipeline](#customer-onboarding--verification-pipeline)
   - [Deposit & Withdrawal Lifecycle](#deposit--withdrawal-lifecycle)
   - [Star Loyalty Points Engine](#star-loyalty-points-engine)
   - [Affiliate Network & Commission Tracking](#affiliate-network--commission-tracking)
5. [Core Framework Architecture](#5-core-framework-architecture)
   - [Database Connection Wrapper (`Database.php`)](#database-connection-wrapper)
   - [Front Controller Router (`Router.php`)](#front-controller-router)
   - [Authentication & Stage Middleware (`Auth.php`)](#authentication--stage-middleware)
   - [CSRF Token Protection (`CSRF.php`)](#csrf-token-protection)
   - [Email Dispatcher (`Mailer.php`)](#email-dispatcher)
   - [Base Controller & Model Classes](#base-controller--model-classes)
6. [Controller Implementations & Ported Logic](#6-controller-implementations--ported-logic)
   - [`AuthController.php`](#authcontrollerphp)
   - [`DepositController.php`](#depositcontrollerphp)
   - [`WithdrawalController.php`](#withdrawalcontrollerphp)
   - [`TrackOrderController.php`](#trackordercontrollerphp)
   - [`StarController.php`](#starcontrollerphp)
   - [`AffiliateController.php`](#affiliatecontrollerphp)
7. [API & AJAX Endpoint Contracts](#7-api--ajax-endpoint-contracts)
8. [Testing & Verification Checklist](#8-testing--verification-checklist)

---

## 1. Component Migration Mapping

### A. Controllers & Actions Mapping

| Legacy ASP.NET Controller / Action | HTTP Method | Core PHP Controller / Action | Description |
|---|---|---|---|
| `Auth/Login` | `GET` / `POST` | `AuthController::login()` | User authentication, stage-based redirect, session init |
| `Auth/Registration` | `GET` / `POST` | `AuthController::register()` | Form validation, reCAPTCHA v2, referral manager linkage |
| `Auth/Emailconfirmation` | `GET` / `POST` | `AuthController::emailConfirmation()` | 6-digit OTP email verification; advances to Stage 2 |
| `Auth/ResendCode` | `POST` (AJAX) | `AuthController::resendCode()` | Re-generates & sends new verification OTP via email |
| `Auth/KYCProcess` | `GET` / `POST` | `AuthController::kycProcess()` | Captures personal data, NIC, address; advances to Stage 3 |
| `Auth/reginformation` | `GET` / `POST` | `AuthController::uploadDocuments()` | Handles front & back identity file uploads; sets Stage 4 |
| `Auth/CheckApproval` | `GET` (AJAX) | `AuthController::checkApproval()` | Polling endpoint checking if `customerPosition == 2` |
| `Auth/ForgotPassword` | `GET` / `POST` | `AuthController::forgotPassword()` | Generates password reset OTP code & emails user |
| `Auth/NewPassword` | `GET` / `POST` | `AuthController::newPassword()` | Verifies OTP code, updates hashed password in DB |
| `Auth/rf?r={id}` | `GET` | `AuthController::referralRedirect()` | Logs link click in DB, sets referral in session, redirects to Register |
| `Auth/Logout` | `GET` | `AuthController::logout()` | Destroys session, clears cookies, redirects to Login |
| `Home/Index` | `GET` | `HomeController::index()` | Main dashboard; sums completed deposits and withdrawals |
| `Home/Pending` | `GET` | `HomeController::pending()` | "Verification Pending" splash screen prior to approval |
| `Home/tradingplatform` | `GET` | `HomeController::tradingPlatforms()` | Lists available trading partners (e.g. XM) |
| `Home/UpdateTradingPlatformData`| `POST` (AJAX) | `HomeController::updatePlatformData()` | Saves customer's trading account ID / platform tag |
| `Home/Bank` | `GET` | `HomeController::banks()` | Lists customer's active bank accounts |
| `Home/SaveBankData` | `POST` (AJAX) | `HomeController::saveBank()` | Adds a new customer bank account |
| `Home/deletebankdata` | `POST` (AJAX) | `HomeController::deleteBank()` | Soft deletes customer bank account (`isVisible = 0`) |
| `Home/Profile` | `GET` | `HomeController::profile()` | Customer account profile page |
| `Deposit/DepositMethod` | `GET` / `POST` | `DepositController::index()` / `create()` | Deposit creation, file proof upload, rate calculation |
| `Deposit/GetPaymentMethod` | `GET` (AJAX) | `DepositController::getPaymentMethods()` | Cascading dropdown: payment methods for selected partner |
| `Deposit/GetCurrencyMethod` | `GET` (AJAX) | `DepositController::getCurrencies()` | Cascading dropdown: currencies for selected payment method |
| `Deposit/GetCurrencyex` | `GET` (AJAX) | `DepositController::getExchangeRates()` | Calculates live deposit exchange rate and conversion |
| `Deposit/getMinimumLimit` | `GET` (AJAX) | `DepositController::getLimits()` | Returns minimum and maximum deposit limit for partner |
| `withdrawal/Orders` | `GET` / `POST` | `WithdrawalController::index()` / `create()` | Withdrawal request submission, balance screenshot upload |
| `withdrawal/GetCustomerBankData`| `GET` (AJAX) | `WithdrawalController::getCustomerBanks()` | Fetches customer verified bank accounts for dropdown |
| `withdrawal/GetExchangeRate` | `GET` (AJAX) | `WithdrawalController::getRate()` | Returns live currency rate for withdrawal calculation |
| `Trackmyorder/Index` | `GET` | `TrackOrderController::index()` | Lists latest 5 deposits and 5 withdrawals |
| `Trackmyorder/pastorder` | `GET` | `TrackOrderController::history()` | Complete historical log of deposits and withdrawals |
| `Trackmyorder/GetOngoingOrders` | `GET` (AJAX) | `TrackOrderController::getOngoingOrders()`| Live AJAX polling of today's pending/processing orders |
| `affiliate/Index` | `GET` | `AffiliateController::index()` | Affiliate landing, displays personal referral link |
| `affiliate/Joinnow` / `Join` | `GET` / `POST` | `AffiliateController::join()` | Enrolls customer as an active affiliate manager |
| `affiliate/Dashboard` | `GET` | `AffiliateController::dashboard()` | Link click counts, downline member count, commission points |
| `affiliate/AMembers` | `GET` | `AffiliateController::members()` | Lists all referred users with their onboarding stage & points |
| `Star/Index` | `GET` | `StarController::index()` | Star points overview, milestone calculations (5K, 10K) |
| `Star/rewards` | `GET` | `StarController::rewards()` | Reward redemption selection screen |
| `Star/toxmReward` | `POST` | `StarController::redeemToXM()` | Converts stars to USD credited to XM trading account |
| `Star/toBankReward` | `POST` | `StarController::redeemToBank()` | Converts stars to USD -> LKR credited to bank account |
| `Star/affiliatexm` | `POST` | `StarController::redeemAffiliateXM()`| Affiliates redeeming commission points to XM account |
| `Star/affiliatebank` | `POST` | `StarController::redeemAffiliateBank()`| Affiliates redeeming commission points to Bank account |

---

## 2. MySQL 8.x Database Schema (Complete DDL)

Save this script as `database/schema.sql`:

```sql
-- =============================================================================
-- BGL Capital User Portal - MySQL 8.0+ Database Schema
-- Character Set: utf8mb4, Collation: utf8mb4_unicode_ci, Engine: InnoDB
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `star_withdrawals`;
DROP TABLE IF EXISTS `withdraw_monitors`;
DROP TABLE IF EXISTS `deposit_monitors`;
DROP TABLE IF EXISTS `withdraw_orders`;
DROP TABLE IF EXISTS `deposit_orders`;
DROP TABLE IF EXISTS `customer_platform_data`;
DROP TABLE IF EXISTS `customer_banks`;
DROP TABLE IF EXISTS `link_clicks`;
DROP TABLE IF EXISTS `refer_managers`;
DROP TABLE IF EXISTS `forget_passwords`;
DROP TABLE IF EXISTS `verification_data`;
DROP TABLE IF EXISTS `exchange_rates`;
DROP TABLE IF EXISTS `currencies`;
DROP TABLE IF EXISTS `payment_methods`;
DROP TABLE IF EXISTS `company_banks`;
DROP TABLE IF EXISTS `companies`;
DROP TABLE IF EXISTS `trade_partners`;
DROP TABLE IF EXISTS `star_withdrawal_exchanges`;
DROP TABLE IF EXISTS `user_data`;
DROP TABLE IF EXISTS `reg_customers`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Administrative / Back-office Users (Supervisors / Agents)
CREATE TABLE `user_data` (
    `user_id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(150),
    `role` VARCHAR(50) DEFAULT 'Agent',
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Customer Master Table
CREATE TABLE `reg_customers` (
    `customer_id` INT AUTO_INCREMENT PRIMARY KEY,
    `fname` VARCHAR(100) NOT NULL,
    `lname` VARCHAR(100) NOT NULL,
    `mobile_number` VARCHAR(25),
    `nic` VARCHAR(50),
    `agree_to_terms` TINYINT(1) NOT NULL DEFAULT 0,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `country` VARCHAR(100) DEFAULT 'Sri Lanka',
    `language` VARCHAR(50) DEFAULT 'English',
    `dob` DATE NULL,
    `address_no` VARCHAR(100),
    `street` VARCHAR(150),
    `city_town` VARCHAR(100),
    `zipcode` VARCHAR(20),
    `password` VARCHAR(255) NOT NULL,
    `email_verification_code` VARCHAR(10) NULL,
    `email_verification_status` TINYINT(1) DEFAULT 0,
    `email_verify_date` DATETIME NULL,
    `verification_comment` TEXT NULL,
    `date_of_join` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `data_verification_data_id` INT NULL,
    `customer_position` INT DEFAULT 1 COMMENT '1: Customer Pending, 2: Approved / Active, 3: Leader',
    `leader_id` INT NULL,
    `refer_manager_id` INT NULL COMMENT 'ID of the referrer who invited this customer',
    `registration_stage` INT DEFAULT 1 COMMENT '1: Email Verify, 2: KYC Details, 3: Document Upload, 4: Complete/Pending Approval',
    `is_block` TINYINT(1) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_cust_email` (`email`),
    INDEX `idx_cust_stage` (`registration_stage`),
    INDEX `idx_cust_position` (`customer_position`),
    INDEX `idx_cust_ref` (`refer_manager_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. KYC Identity Documents
CREATE TABLE `verification_data` (
    `verification_id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT NOT NULL,
    `verification_data_type` VARCHAR(50) NOT NULL COMMENT 'MIME Type (e.g. image/jpeg, image/png, application/pdf)',
    `file_name` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `file_size` VARCHAR(50) NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_verif_customer` FOREIGN KEY (`customer_id`) REFERENCES `reg_customers` (`customer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Password Reset OTP Verification
CREATE TABLE `forget_passwords` (
    `ps_id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `new_email_code` VARCHAR(10) NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `expires_at` DATETIME NULL,
    CONSTRAINT `fk_fp_customer` FOREIGN KEY (`customer_id`) REFERENCES `reg_customers` (`customer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Trading Partners / Platforms (e.g., XM, Exness)
CREATE TABLE `trade_partners` (
    `tpart_id` INT AUTO_INCREMENT PRIMARY KEY,
    `tpart_name` VARCHAR(100) NOT NULL,
    `tpart_image` VARCHAR(255) NULL,
    `trade_partner_name` VARCHAR(100) NULL,
    `is_deposit` TINYINT(1) DEFAULT 1,
    `is_withdrawal` TINYINT(1) DEFAULT 1,
    `depo_min_limit` DECIMAL(15,2) DEFAULT 0.00,
    `depo_max_limit` DECIMAL(15,2) DEFAULT 0.00,
    `with_min_limit` DECIMAL(15,2) DEFAULT 0.00,
    `with_max_limit` DECIMAL(15,2) DEFAULT 0.00,
    `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Payment Methods (Bank Transfer, USDT TRC20, etc.)
CREATE TABLE `payment_methods` (
    `payment_method_id` INT AUTO_INCREMENT PRIMARY KEY,
    `payment_method_name` VARCHAR(100) NOT NULL,
    `exchange_type` INT NOT NULL COMMENT '1: Deposit, 2: Withdrawal',
    `bgl_partner_code` VARCHAR(100) NULL,
    `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Currencies (USD, LKR, USDT)
CREATE TABLE `currencies` (
    `currency_id` INT AUTO_INCREMENT PRIMARY KEY,
    `currency_name` VARCHAR(50) NOT NULL,
    `payment_method_id` INT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    CONSTRAINT `fk_curr_pm` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`payment_method_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Live Exchange Rates
CREATE TABLE `exchange_rates` (
    `exchange_rate_id` INT AUTO_INCREMENT PRIMARY KEY,
    `typeof_exchange` INT NOT NULL COMMENT '1: Deposit, 2: Withdrawal',
    `trading_platform_id` INT NOT NULL,
    `payment_method_id` INT NOT NULL,
    `currency_id` INT NOT NULL,
    `rate` DECIMAL(18,4) NOT NULL,
    `valid_date` DATE NOT NULL,
    `valid_time` TIME NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `limitation` INT NULL,
    CONSTRAINT `fk_er_platform` FOREIGN KEY (`trading_platform_id`) REFERENCES `trade_partners` (`tpart_id`),
    CONSTRAINT `fk_er_pm` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`payment_method_id`),
    CONSTRAINT `fk_er_curr` FOREIGN KEY (`currency_id`) REFERENCES `currencies` (`currency_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Company Entities & Receiving Bank Accounts
CREATE TABLE `companies` (
    `company_id` INT AUTO_INCREMENT PRIMARY KEY,
    `company_name` VARCHAR(150) NOT NULL,
    `registration_number` VARCHAR(100) NULL,
    `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `company_banks` (
    `com_bank_id` INT AUTO_INCREMENT PRIMARY KEY,
    `com_bank_name` VARCHAR(100) NOT NULL,
    `com_bank_branch` VARCHAR(100) NOT NULL,
    `com_bank_account_no` VARCHAR(100) NOT NULL,
    `daily_limit` DECIMAL(18,2) DEFAULT 0.00,
    `is_active` TINYINT(1) DEFAULT 1,
    `company_id` INT NULL,
    `account_name` VARCHAR(150) NOT NULL,
    `bank_color` VARCHAR(50) NULL,
    CONSTRAINT `fk_cb_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`company_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Customer Bank Accounts (For Withdrawals)
CREATE TABLE `customer_banks` (
    `cust_bank_id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT NOT NULL,
    `bank_username` VARCHAR(150) NOT NULL,
    `bank_name` VARCHAR(100) NOT NULL,
    `branch_name` VARCHAR(100) NOT NULL,
    `account_number` VARCHAR(100) NOT NULL,
    `is_visible` TINYINT(1) DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_cbank_cust` FOREIGN KEY (`customer_id`) REFERENCES `reg_customers` (`customer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Customer Trading Platform Accounts (e.g. Linking XM ID)
CREATE TABLE `customer_platform_data` (
    `cust_trade_id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT NOT NULL,
    `trading_platform_id` INT NOT NULL,
    `platform_name` VARCHAR(100) NOT NULL COMMENT 'Customer account number on that platform',
    CONSTRAINT `fk_cpd_customer` FOREIGN KEY (`customer_id`) REFERENCES `reg_customers` (`customer_id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cpd_platform` FOREIGN KEY (`trading_platform_id`) REFERENCES `trade_partners` (`tpart_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Deposit Orders
CREATE TABLE `deposit_orders` (
    `deposit_id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT NOT NULL,
    `depo_trade_partner_id` INT NOT NULL,
    `deposit_payment_option` INT NULL,
    `deposit_currency` INT NULL,
    `deposit_amount_currency` DECIMAL(18,4) NOT NULL,
    `xm_account_number` VARCHAR(100) NOT NULL,
    `deposit_amount_lkr` DECIMAL(18,2) NOT NULL,
    `bonus_amount` DECIMAL(18,2) DEFAULT 0.00,
    `deposit_bank_id` INT NULL,
    `deposit_file` VARCHAR(255) NOT NULL COMMENT 'Proof of payment slip screenshot',
    `deposit_currency_rate` DECIMAL(18,4) NULL,
    `current_status` VARCHAR(10) DEFAULT '1' COMMENT '1: Pending, 2: Processing, 3: Completed, 4: Failed',
    `exchange_rate_id` INT NULL,
    `order_date` DATE NOT NULL,
    `order_time` TIME NOT NULL,
    `user_id` INT NULL COMMENT 'Back-office admin who approved',
    `outside_withdrawal_platform_id` VARCHAR(100) NULL,
    `withdrawal_rate` DECIMAL(18,4) NULL,
    `withdrawal_exchange_id` INT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_do_customer` FOREIGN KEY (`customer_id`) REFERENCES `reg_customers` (`customer_id`),
    CONSTRAINT `fk_do_partner` FOREIGN KEY (`depo_trade_partner_id`) REFERENCES `trade_partners` (`tpart_id`),
    CONSTRAINT `fk_do_bank` FOREIGN KEY (`deposit_bank_id`) REFERENCES `company_banks` (`com_bank_id`),
    INDEX `idx_do_status` (`current_status`),
    INDEX `idx_do_date` (`order_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Deposit Monitoring & Status Logs
CREATE TABLE `deposit_monitors` (
    `deposit_monitor_id` INT AUTO_INCREMENT PRIMARY KEY,
    `deposit_order_id` INT NOT NULL,
    `user_id` INT NULL,
    `action_date_time` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `action_type` VARCHAR(50) NULL,
    `month_id` INT NULL,
    `year_id` INT NULL,
    `comment` TEXT NULL,
    `bonus` DECIMAL(18,2) DEFAULT 0.00 COMMENT 'Customer loyalty points earned',
    `add_time` TIME NULL,
    `affiliate_bonus` DECIMAL(18,2) DEFAULT 0.00 COMMENT 'Affiliate commission points earned',
    `affiliate_id` INT NULL,
    `customer_id` INT NULL,
    CONSTRAINT `fk_dm_order` FOREIGN KEY (`deposit_order_id`) REFERENCES `deposit_orders` (`deposit_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Withdrawal Orders
CREATE TABLE `withdraw_orders` (
    `withdrawal_id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT NOT NULL,
    `with_trade_partner_id` INT NOT NULL,
    `with_payment_method_id` INT NOT NULL,
    `currency_id` INT NOT NULL,
    `with_amount_curr` DECIMAL(18,4) NOT NULL,
    `xm_account_number` VARCHAR(100) NOT NULL,
    `withdraw_amount_lkr` DECIMAL(18,2) NOT NULL,
    `bonus` DECIMAL(18,2) DEFAULT 0.00,
    `file_upload` VARCHAR(255) NOT NULL COMMENT 'Proof of balance screenshot',
    `withdrawal_currency_rate` DECIMAL(18,4) NULL,
    `exchange_rate_id` INT NULL,
    `bank_id` INT NULL COMMENT 'Customer bank account ID for payout',
    `order_status` INT DEFAULT 1 COMMENT '1: Pending, 2: Processing, 3: Completed, 4: Failed',
    `with_order_date` DATE NOT NULL,
    `with_order_time` TIME NOT NULL,
    `user_id` INT NULL,
    `outside_deposit_platform_id` VARCHAR(100) NULL,
    `deposite_rate` DECIMAL(18,4) NULL,
    `deposit_rate_exchange_id` INT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_wo_customer` FOREIGN KEY (`customer_id`) REFERENCES `reg_customers` (`customer_id`),
    CONSTRAINT `fk_wo_partner` FOREIGN KEY (`with_trade_partner_id`) REFERENCES `trade_partners` (`tpart_id`),
    CONSTRAINT `fk_wo_bank` FOREIGN KEY (`bank_id`) REFERENCES `customer_banks` (`cust_bank_id`),
    INDEX `idx_wo_status` (`order_status`),
    INDEX `idx_wo_date` (`with_order_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Withdrawal Monitoring & Status Logs
CREATE TABLE `withdraw_monitors` (
    `withdraw_monitor_id` INT AUTO_INCREMENT PRIMARY KEY,
    `withdraw_order_id` INT NOT NULL,
    `user_id` INT NULL,
    `w_action_date_time` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `w_action_type` VARCHAR(50) NULL,
    `month_id` INT NULL,
    `year_id` INT NULL,
    `vcomment` TEXT NULL,
    `vbonus` DECIMAL(18,2) DEFAULT 0.00 COMMENT 'Customer loyalty points earned',
    `add_time` TIME NULL,
    `w_affiliate_bonus` DECIMAL(18,2) DEFAULT 0.00 COMMENT 'Affiliate commission points earned',
    `w_affiliate_id` INT NULL,
    `customer_id` INT NULL,
    CONSTRAINT `fk_wm_order` FOREIGN KEY (`withdraw_order_id`) REFERENCES `withdraw_orders` (`withdrawal_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Affiliate Program & Managers
CREATE TABLE `refer_managers` (
    `refer_mgt_id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `get_email` VARCHAR(150) NOT NULL,
    `point_mgt_id` INT NULL,
    `add_date` DATE NOT NULL,
    CONSTRAINT `fk_rm_customer` FOREIGN KEY (`customer_id`) REFERENCES `reg_customers` (`customer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Referral Link Click Tracking
CREATE TABLE `link_clicks` (
    `link_id` INT AUTO_INCREMENT PRIMARY KEY,
    `link_url` VARCHAR(255) NOT NULL,
    `click_count` INT DEFAULT 0,
    `leader_id` INT NULL,
    `refer_mgt_id` INT NOT NULL,
    `custom_id` INT NULL,
    `click_date` DATE NOT NULL,
    `click_month` INT NOT NULL,
    `click_year` INT NOT NULL,
    CONSTRAINT `fk_lc_ref` FOREIGN KEY (`refer_mgt_id`) REFERENCES `refer_managers` (`refer_mgt_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Star Loyalty Rewards Redemption Tier Configuration
CREATE TABLE `star_withdrawal_exchanges` (
    `star_with_exchange_id` INT AUTO_INCREMENT PRIMARY KEY,
    `star_exchange_amount` INT NOT NULL COMMENT 'Star points milestone (e.g. 5000, 10000)',
    `withdrawal_amount_dollar` DECIMAL(18,2) NOT NULL COMMENT 'USD equivalent value (e.g. 20.00, 40.00)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. Star Point Redemption Orders (Customer & Affiliate)
CREATE TABLE `star_withdrawals` (
    `star_with_id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT NULL,
    `affiliate_id` INT NULL,
    `with_date` DATE NOT NULL,
    `with_time` TIME NOT NULL,
    `with_amount` DECIMAL(18,2) NOT NULL COMMENT 'Star points deducted',
    `that_day_balance` DECIMAL(18,2) NOT NULL,
    `is_approved` INT DEFAULT 0 COMMENT '0: Pending, 1: Approved, 2: Rejected',
    `status` INT DEFAULT 1,
    `customer_bank_id` INT NULL,
    `xm_account` VARCHAR(100) NULL,
    `exchange_id` INT NULL,
    `amount_dollar` DECIMAL(18,2) NULL,
    `amount_lkr` DECIMAL(18,2) NULL,
    `user_id` INT NULL,
    `data` INT NULL,
    `data_two` VARCHAR(100) NULL,
    CONSTRAINT `fk_sw_customer` FOREIGN KEY (`customer_id`) REFERENCES `reg_customers` (`customer_id`),
    CONSTRAINT `fk_sw_affiliate` FOREIGN KEY (`affiliate_id`) REFERENCES `refer_managers` (`refer_mgt_id`),
    CONSTRAINT `fk_sw_cbank` FOREIGN KEY (`customer_bank_id`) REFERENCES `customer_banks` (`cust_bank_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 3. Initial Seed Data (DML)

Save this as `database/seeds.sql`:

```sql
-- Companies
INSERT INTO `companies` (`company_id`, `company_name`, `registration_number`, `is_active`) VALUES
(1, 'BGL Capital Corporation (Pvt) Ltd', 'PV-00293841', 1);

-- Trade Partners (XM Global)
INSERT INTO `trade_partners` (`tpart_id`, `tpart_name`, `trade_partner_name`, `is_deposit`, `is_withdrawal`, `depo_min_limit`, `depo_max_limit`, `with_min_limit`, `with_max_limit`, `is_active`) VALUES
(1, 'XM', 'XM Global Trading', 1, 1, 1500.00, 5000000.00, 1500.00, 5000000.00, 1);

-- Payment Methods
INSERT INTO `payment_methods` (`payment_method_id`, `payment_method_name`, `exchange_type`, `bgl_partner_code`, `is_active`) VALUES
(100, 'Bank Transfer (LKR)', 1, 'BGL-LKR-DEP', 1),
(101, 'USDT TRC20', 1, 'BGL-USDT-DEP', 1),
(200, 'Bank Transfer (LKR)', 2, 'BGL-LKR-WITH', 1),
(201, 'USDT TRC20', 2, 'BGL-USDT-WITH', 1);

-- Currencies
INSERT INTO `currencies` (`currency_id`, `currency_name`, `payment_method_id`, `is_active`) VALUES
(10, 'LKR', 100, 1),
(20, 'USD', 100, 1),
(30, 'USDT', 101, 1);

-- Exchange Rates (1 USD = ~310 LKR Deposit / ~300 LKR Withdrawal)
INSERT INTO `exchange_rates` (`exchange_rate_id`, `typeof_exchange`, `trading_platform_id`, `payment_method_id`, `currency_id`, `rate`, `valid_date`, `valid_time`, `is_active`) VALUES
(1, 1, 1, 100, 10, 310.0000, CURDATE(), CURTIME(), 1),
(2, 2, 1, 100, 10, 300.0000, CURDATE(), CURTIME(), 1);

-- Star Withdrawal Exchange Tiers
INSERT INTO `star_withdrawal_exchanges` (`star_with_exchange_id`, `star_exchange_amount`, `withdrawal_amount_dollar`) VALUES
(1, 5000, 20.00),
(2, 10000, 40.00);

-- Company Receiving Bank Accounts
INSERT INTO `company_banks` (`com_bank_id`, `com_bank_name`, `com_bank_branch`, `com_bank_account_no`, `daily_limit`, `is_active`, `company_id`, `account_name`, `bank_color`) VALUES
(1, 'Commercial Bank of Ceylon', 'Kollupitiya', '8001928374', 5000000.00, 1, 1, 'BGL Capital Corp Ltd', '#003366'),
(2, 'Sampath Bank', 'City Office', '003910029384', 5000000.00, 1, 1, 'BGL Capital Corp Ltd', '#F26522');
```

---

## 4. State Machines & Business Algorithms

### Customer Onboarding & Verification Pipeline

```mermaid
stateDiagram-v2
    [*] --> Stage1: User Registers Form
    Stage1 --> Stage2: Submits 6-digit Email OTP
    Stage2 --> Stage3: Submits KYC Personal Info
    Stage3 --> Stage4: Uploads NIC Front & Back
    Stage4 --> Approved: Admin approves (customerPosition = 2)
    Stage4 --> Pending: While awaiting Admin review
    Pending --> Approved: Admin approval
    Approved --> [*]: Full Portal Access (Deposit, Withdraw, Star)
```

1. **Stage 1 (Basic Registration & Email Pending)**:
   - User inputs First Name, Last Name, Email, Password, Terms agreement.
   - reCAPTCHA v2 is verified with Google Siteverify API.
   - If referral query param `?r={id}` was captured in session, assign `refer_manager_id`.
   - Generate random 6-digit integer: `$otp = strval(random_int(100000, 999999));`
   - Store in `reg_customers.email_verification_code`.
   - Dispatch `email_verification.html` email template via SMTP.
   - Set session: `$_SESSION['customer_id'] = $id; $_SESSION['email'] = $email;`
   - Direct user to `/auth/email-confirmation`.

2. **Stage 2 (Email Confirmed, KYC Pending)**:
   - User inputs OTP code.
   - Query: `SELECT customer_id FROM reg_customers WHERE customer_id = ? AND email_verification_code = ?`
   - If valid:
     ```sql
     UPDATE reg_customers 
     SET email_verification_status = 1, 
         email_verify_date = NOW(), 
         registration_stage = 2 
     WHERE customer_id = ?;
     ```
   - Redirect to `/auth/kyc-process`.

3. **Stage 3 (KYC Completed, Document Upload Pending)**:
   - User submits NIC, Mobile, DOB, Address, City, Zipcode.
   - Update `reg_customers` with personal info and advance `registration_stage = 3`.
   - Redirect to `/auth/upload-documents`.

4. **Stage 4 (Documents Uploaded, Approval Pending)**:
   - User uploads NIC/Passport Front (`customFile1`) and Back (`customFile2`).
   - Validate extensions: `jpg`, `jpeg`, `png`, `pdf`.
   - Generate secure filenames: `date('YmdHisv') . '_front.' . $ext`.
   - Move to `/public/uploads/identity/`.
   - Insert records into `verification_data`.
   - Update `reg_customers.registration_stage = 4`.
   - If `customer_position != 2`, redirect to `/home/pending`.
   - The pending screen polls `GET /auth/check-approval` every 5 seconds. Once approved (`customer_position == 2`), redirects user to Dashboard (`/home/dashboard`).

---

### Deposit & Withdrawal Lifecycle

```mermaid
sequenceDiagram
    autonumber
    actor Customer
    participant Portal as PHP Portal
    participant DB as MySQL DB
    participant Admin as Back-Office Admin

    Customer->>Portal: Fills Deposit Form + Uploads Slip Screenshot
    Portal->>DB: INSERT INTO deposit_orders (current_status = '1')
    Portal-->>Customer: Redirect to /track-order (Order Placed)
    Admin->>DB: Admin inspects slip & changes current_status to '2' (Processing)
    Customer->>Portal: Polls /track-order/ongoing
    Portal-->>Customer: Status badge: "BGL agent processing your Order"
    Admin->>DB: Admin confirms bank credit & changes current_status to '3' (Completed)
    Admin->>DB: INSERT INTO deposit_monitors (bonus = 25.00)
    Customer->>Portal: Status badge: "Completed" + Star Points incremented
```

#### Status Enum Codes:
- `1`: **Pending Order** - Received in system; awaiting back-office queue assignment.
- `2`: **BGL agent processing your Order** - Agent verified slip; performing platform transfer.
- `3`: **Completed** - Funds verified & platform credited; triggers Star loyalty reward bonuses.
- `4`: **Failed** - Mismatched slip / rejected; comment recorded for customer feedback.

---

### Star Loyalty Points Engine

The Star rewards system awards points on completed transactions and permits redemption for cash or trading credits.

#### User Total Points Calculation:
$$\text{Total Available Stars} = \sum (\text{Deposit Bonuses}) + \sum (\text{Withdrawal Bonuses}) - \sum (\text{Star Withdrawals})$$

```sql
-- SQL Equivalent for Customer Points Balance:
SELECT 
    (
        COALESCE((
            SELECT SUM(dm.bonus)
            FROM deposit_monitors dm
            JOIN deposit_orders do ON dm.deposit_order_id = do.deposit_id
            WHERE do.customer_id = :cust_id AND do.current_status = '3'
        ), 0)
        +
        COALESCE((
            SELECT SUM(wm.vbonus)
            FROM withdraw_monitors wm
            JOIN withdraw_orders wo ON wm.withdraw_order_id = wo.withdrawal_id
            WHERE wo.customer_id = :cust_id AND wo.order_status = 3
        ), 0)
        -
        COALESCE((
            SELECT SUM(sw.with_amount)
            FROM star_withdrawals sw
            WHERE sw.customer_id = :cust_id AND sw.is_approved != 2
        ), 0)
    ) AS available_stars;
```

#### Milestone Redemption Thresholds:
- If `available_stars >= 10000`, user can redeem **10,000 points** ($40.00 value).
- Else if `available_stars >= 5000`, user can redeem **5,000 points** ($20.00 value).
- Redemption Options:
  1. **To XM Account**: Directly transfers USD value to customer XM Account (`star_withdrawals.xm_account`).
  2. **To Bank Account**: Calculates $\text{Payout LKR} = \text{Dollar Value} \times \text{Live USD Rate}$, transfers LKR to `customer_banks`.

---

### Affiliate Network & Commission Tracking

1. **Enrolling as an Affiliate**:
   - Customer joins affiliate program via `/affiliate/join`.
   - Creates a record in `refer_managers`.
   - Dedicated referral link: `https://portal.bglcapitalc.com/auth/rf?r=` + `refer_mgt_id`.
2. **Link Tracking**:
   - When any visitor navigates to `/auth/rf?r=1039`:
     ```sql
     INSERT INTO link_clicks (link_url, click_count, refer_mgt_id, click_date, click_month, click_year)
     VALUES (:url, 1, :ref_id, CURDATE(), MONTH(CURDATE()), YEAR(CURDATE()));
     ```
   - Sets `$_SESSION['affiliater'] = $ref_id;`
   - When visitor completes registration, their `reg_customers.refer_manager_id` is set to `1039`.
3. **Affiliate Earnings Calculation**:
   - Affiliates earn bonuses whenever their referred downline completes deposits or withdrawals:
     ```sql
     SELECT 
         (
             COALESCE((
                 SELECT SUM(dm.bonus)
                 FROM reg_customers rc
                 JOIN deposit_orders do ON rc.customer_id = do.customer_id
                 JOIN deposit_monitors dm ON do.deposit_id = dm.deposit_order_id
                 WHERE rc.refer_manager_id = :affiliate_id AND rc.registration_stage = 4
             ), 0)
             +
             COALESCE((
                 SELECT SUM(wm.vbonus)
                 FROM reg_customers rc
                 JOIN withdraw_orders wo ON rc.customer_id = wo.customer_id
                 JOIN withdraw_monitors wm ON wo.withdrawal_id = wm.withdraw_order_id
                 WHERE rc.refer_manager_id = :affiliate_id AND rc.registration_stage = 4
             ), 0)
             -
             COALESCE((
                 SELECT SUM(sw.with_amount)
                 FROM star_withdrawals sw
                 WHERE sw.affiliate_id = :affiliate_id AND sw.is_approved != 2
             ), 0)
         ) AS affiliate_available_points;
     ```

---

## 5. Core Framework Architecture

### Database Connection Wrapper (`core/Database.php`)
```php
<?php
namespace Core;

use PDO;
use PDOException;

class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $config = require __DIR__ . '/../config/database.php';
            $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset={$config['charset']}";
            
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, $config['username'], $config['password'], $options);
            } catch (PDOException $e) {
                error_log("Database Connection Error: " . $e->getMessage());
                die(json_encode(['error' => 'Database connection failed. Please contact administrator.']));
            }
        }
        return self::$instance;
    }
}
```

---

### Front Controller Router (`core/Router.php`)
```php
<?php
namespace Core;

class Router {
    private array $routes = [];

    public function get(string $path, string $handler, array $middleware = []): void {
        $this->routes['GET'][$path] = ['handler' => $handler, 'middleware' => $middleware];
    }

    public function post(string $path, string $handler, array $middleware = []): void {
        $this->routes['POST'][$path] = ['handler' => $handler, 'middleware' => $middleware];
    }

    public function dispatch(string $uri, string $method): void {
        $parsedUri = parse_url($uri, PHP_URL_PATH);
        $parsedUri = rtrim($parsedUri, '/') ?: '/';

        if (isset($this->routes[$method][$parsedUri])) {
            $route = $this->routes[$method][$parsedUri];

            // Execute middleware (e.g. Auth, CSRF)
            foreach ($route['middleware'] as $middlewareClass) {
                $middlewareInstance = new $middlewareClass();
                $middlewareInstance->handle();
            }

            [$controllerClass, $action] = explode('@', $route['handler']);
            $controllerClass = "Controllers\\{$controllerClass}";
            
            if (class_exists($controllerClass)) {
                $controller = new $controllerClass();
                if (method_exists($controller, $action)) {
                    $controller->$action();
                    return;
                }
            }
        }

        http_response_code(404);
        echo "404 Not Found";
    }
}
```

---

### Authentication & Stage Middleware (`core/Auth.php`)
Replaces the legacy `AuthorizeUserSessionAttribute`:

```php
<?php
namespace Core;

use Core\Database;
use PDO;

class Auth {
    public static function check(): bool {
        return isset($_SESSION['customer_id']) && !empty($_SESSION['customer_id']);
    }

    public static function user(): ?array {
        if (!self::check()) return null;

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM reg_customers WHERE customer_id = ? LIMIT 1");
        $stmt->execute([$_SESSION['customer_id']]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Middleware handler guarding protected pages and enforcing the 4-stage pipeline
     */
    public function handle(): void {
        if (!self::check()) {
            header('Location: /auth/login');
            exit;
        }

        $user = self::user();

        if (!$user || $user['is_block']) {
            session_destroy();
            header('Location: /auth/login?error=blocked');
            exit;
        }

        // Onboarding Stage Enforcement
        switch ((int)$user['registration_stage']) {
            case 1:
                if ($_SERVER['REQUEST_URI'] !== '/auth/email-confirmation' && $_SERVER['REQUEST_URI'] !== '/auth/resend-code') {
                    header('Location: /auth/email-confirmation');
                    exit;
                }
                break;
            case 2:
                if ($_SERVER['REQUEST_URI'] !== '/auth/kyc-process') {
                    header('Location: /auth/kyc-process');
                    exit;
                }
                break;
            case 3:
                if ($_SERVER['REQUEST_URI'] !== '/auth/upload-documents') {
                    header('Location: /auth/upload-documents');
                    exit;
                }
                break;
            case 4:
                if ((int)$user['customer_position'] !== 2) {
                    if ($_SERVER['REQUEST_URI'] !== '/home/pending' && $_SERVER['REQUEST_URI'] !== '/auth/check-approval') {
                        header('Location: /home/pending');
                        exit;
                    }
                }
                break;
        }
    }
}
```

---

### CSRF Token Protection (`core/CSRF.php`)
```php
<?php
namespace Core;

class CSRF {
    public static function token(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validate(?string $token): bool {
        if (!isset($_SESSION['csrf_token']) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public function handle(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
            if (!self::validate($token)) {
                http_response_code(403);
                die(json_encode(['error' => 'Invalid CSRF Token. Please refresh the page.']));
            }
        }
    }
}
```

---

### Email Dispatcher (`core/Mailer.php`)
```php
<?php
namespace Core;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer {
    public static function send(string $toEmail, string $subject, string $templateName, array $placeholders = []): bool {
        $config = require __DIR__ . '/../config/mail.php';
        
        $templatePath = __DIR__ . "/../email_templates/{$templateName}.html";
        if (!file_exists($templatePath)) {
            error_log("Email template not found: {$templatePath}");
            return false;
        }

        $body = file_get_contents($templatePath);
        foreach ($placeholders as $key => $val) {
            $body = str_replace("{" . $key . "}", htmlspecialchars((string)$val), $body);
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $config['host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $config['username'];
            $mail->Password   = $config['password'];
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $config['port'];

            $mail->setFrom($config['from_email'], $config['from_name']);
            $mail->addAddress($toEmail);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;

            return $mail->send();
        } catch (Exception $e) {
            error_log("Mailer Error: {$mail->ErrorInfo}");
            return false;
        }
    }
}
```

---

### Base Controller & Model Classes
```php
<?php
namespace Core;

abstract class Controller {
    protected function render(string $viewPath, array $data = [], string $layout = 'main'): void {
        extract($data);
        ob_start();
        require __DIR__ . "/../views/{$viewPath}.php";
        $content = ob_get_clean();

        require __DIR__ . "/../views/layouts/{$layout}.php";
    }

    protected function json(array $data, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    protected function redirect(string $url): void {
        header("Location: {$url}");
        exit;
    }
}
```

---

## 6. Controller Implementations & Ported Logic

### `AuthController.php`
```php
<?php
namespace Controllers;

use Core\Controller;
use Core\Database;
use Core\Mailer;
use PDO;

class AuthController extends Controller {
    public function login(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['User'] ?? '');
            $password = $_POST['password'] ?? '';

            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT * FROM reg_customers WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $customer = $stmt->fetch();

            if (!$customer || !password_verify($password, $customer['password'])) {
                $this->render('auth/login', ['error' => 'Username or Password Incorrect'], 'auth');
                return;
            }

            if ($customer['is_block']) {
                $this->render('auth/login', ['error' => 'Account is blocked. Contact support.'], 'auth');
                return;
            }

            // Check if user is an affiliate
            $affStmt = $db->prepare("SELECT COUNT(*) FROM refer_managers WHERE customer_id = ?");
            $affStmt->execute([$customer['customer_id']]);
            $isAffiliate = $affStmt->fetchColumn();

            $_SESSION['customer_id'] = $customer['customer_id'];
            $_SESSION['email'] = $customer['email'];
            $_SESSION['affiliaterauthentication'] = $isAffiliate;

            // Route dynamically based on Onboarding Stage
            switch ((int)$customer['registration_stage']) {
                case 1:
                    $this->redirect('/auth/email-confirmation');
                    break;
                case 2:
                    $this->redirect('/auth/kyc-process');
                    break;
                case 3:
                    $this->redirect('/auth/upload-documents');
                    break;
                case 4:
                    if ((int)$customer['customer_position'] === 2) {
                        $this->redirect('/home/dashboard');
                    } else {
                        $this->redirect('/home/pending');
                    }
                    break;
            }
            return;
        }

        $this->render('auth/login', [], 'auth');
    }

    public function register(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // 1. Verify Google reCAPTCHA v2
            $recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';
            $secretKey = require __DIR__ . '/../config/security.php';
            $verifyUrl = "https://www.google.com/recaptcha/api/siteverify?secret=" . urlencode($secretKey['recaptcha_secret']) . "&response=" . urlencode($recaptchaResponse);
            
            $verifyResult = json_decode(file_get_contents($verifyUrl), true);
            if (!$verifyResult || empty($verifyResult['success'])) {
                $this->render('auth/register', ['error' => 'reCAPTCHA verification failed.'], 'auth');
                return;
            }

            $db = Database::getConnection();
            $email = trim($_POST['email'] ?? '');
            
            // Duplicate email check
            $checkStmt = $db->prepare("SELECT COUNT(*) FROM reg_customers WHERE email = ?");
            $checkStmt->execute([$email]);
            if ($checkStmt->fetchColumn() > 0) {
                $this->render('auth/register', ['error' => 'An account with this email already exists.'], 'auth');
                return;
            }

            $otp = (string)random_int(100000, 999999);
            $hashedPassword = password_hash($_POST['Password'], PASSWORD_ARGON2ID);
            $referralId = $_SESSION['affiliater'] ?? null;

            $insertStmt = $db->prepare("
                INSERT INTO reg_customers 
                (fname, lname, email, password, customer_position, date_of_join, registration_stage, email_verification_code, refer_manager_id)
                VALUES (?, ?, ?, ?, 1, NOW(), 1, ?, ?)
            ");
            $insertStmt->execute([
                $_POST['FName'],
                $_POST['LName'],
                $email,
                $hashedPassword,
                $otp,
                $referralId
            ]);

            $newCustomerId = $db->lastInsertId();
            $_SESSION['customer_id'] = $newCustomerId;
            $_SESSION['email'] = $email;

            // Dispatch OTP Email
            Mailer::send($email, 'Email Verification - BGL CAPITAL', 'email_verification', ['verificationcode' => $otp]);

            $this->redirect('/auth/email-confirmation');
            return;
        }

        $this->render('auth/register', [], 'auth');
    }

    public function emailConfirmation(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $otp = trim($_POST['otpcode'] ?? '');
            $customerId = $_SESSION['customer_id'] ?? 0;

            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT customer_id FROM reg_customers WHERE customer_id = ? AND email_verification_code = ? LIMIT 1");
            $stmt->execute([$customerId, $otp]);

            if ($stmt->fetch()) {
                $updateStmt = $db->prepare("
                    UPDATE reg_customers 
                    SET email_verification_status = 1, email_verify_date = NOW(), registration_stage = 2 
                    WHERE customer_id = ?
                ");
                $updateStmt->execute([$customerId]);

                $this->redirect('/auth/kyc-process');
                return;
            }

            $this->render('auth/email_verify', ['error' => 'Invalid verification code. Please try again.'], 'auth');
            return;
        }

        $this->render('auth/email_verify', [], 'auth');
    }

    public function uploadDocuments(): void {
        $customerId = $_SESSION['customer_id'] ?? 0;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!empty($_FILES['customFile1']['tmp_name']) && !empty($_FILES['customFile2']['tmp_name'])) {
                $targetDir = __DIR__ . '/../public/uploads/identity/';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }

                $frontExt = pathinfo($_FILES['customFile1']['name'], PATHINFO_EXTENSION);
                $backExt = pathinfo($_FILES['customFile2']['name'], PATHINFO_EXTENSION);

                $frontName = date('YmdHisv') . 'Front.' . $frontExt;
                $backName  = date('YmdHisv') . 'Back.' . $backExt;

                $frontPath = $targetDir . $frontName;
                $backPath  = $targetDir . $backName;

                move_uploaded_file($_FILES['customFile1']['tmp_name'], $frontPath);
                move_uploaded_file($_FILES['customFile2']['tmp_name'], $backPath);

                $db = Database::getConnection();
                $stmt = $db->prepare("
                    INSERT INTO verification_data (customer_id, verification_data_type, file_name, file_path, file_size)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$customerId, mime_content_type($frontPath), $frontName, '/uploads/identity/' . $frontName, $_FILES['customFile1']['size']]);
                $stmt->execute([$customerId, mime_content_type($backPath), $backName, '/uploads/identity/' . $backName, $_FILES['customFile2']['size']]);

                // Update registration stage to 4
                $db->prepare("UPDATE reg_customers SET registration_stage = 4 WHERE customer_id = ?")->execute([$customerId]);

                $this->redirect('/home/dashboard');
                return;
            }
        }

        $this->render('auth/upload_docs', [], 'auth');
    }

    public function checkApproval(): void {
        $customerId = $_SESSION['customer_id'] ?? 0;
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT customer_position, registration_stage FROM reg_customers WHERE customer_id = ?");
        $stmt->execute([$customerId]);
        $row = $stmt->fetch();

        $approved = ($row && (int)$row['registration_stage'] === 4 && (int)$row['customer_position'] === 2);
        $this->json(['result' => $approved]);
    }

    public function referralRedirect(): void {
        $refId = (int)($_GET['r'] ?? 0);
        if ($refId > 0) {
            $_SESSION['affiliater'] = $refId;
            $db = Database::getConnection();
            $stmt = $db->prepare("
                INSERT INTO link_clicks (link_url, click_count, refer_mgt_id, click_date, click_month, click_year)
                VALUES (?, 0, ?, CURDATE(), MONTH(CURDATE()), YEAR(CURDATE()))
            ");
            $stmt->execute(["https://portal.bglcapitalc.com/auth/rf?r=" . $refId, $refId]);
        }
        $this->redirect('/auth/register');
    }

    public function logout(): void {
        session_destroy();
        $this->redirect('/auth/login');
    }
}
```

---

### `DepositController.php`
```php
<?php
namespace Controllers;

use Core\Controller;
use Core\Database;
use PDO;

class DepositController extends Controller {
    public function index(): void {
        $db = Database::getConnection();
        $partners = $db->query("SELECT * FROM trade_partners WHERE is_active = 1 AND is_deposit = 1")->fetchAll();
        $companyBanks = $db->query("SELECT * FROM company_banks WHERE is_active = 1")->fetchAll();

        $this->render('deposit/index', [
            'partners'     => $partners,
            'companyBanks' => $companyBanks
        ]);
    }

    public function create(): void {
        $customerId = $_SESSION['customer_id'];

        if (empty($_FILES['customFile2']['tmp_name'])) {
            $this->redirect('/deposit?error=missing_file');
            return;
        }

        $targetDir = __DIR__ . '/../public/uploads/deposits/';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $ext = pathinfo($_FILES['customFile2']['name'], PATHINFO_EXTENSION);
        $fileName = date('YmdHisv') . '.' . $ext;
        $destPath = $targetDir . $fileName;
        move_uploaded_file($_FILES['customFile2']['tmp_name'], $destPath);

        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO deposit_orders 
            (customer_id, depo_trade_partner_id, deposit_payment_option, deposit_currency, deposit_amount_currency,
             xm_account_number, deposit_amount_lkr, deposit_bank_id, deposit_file, deposit_currency_rate,
             current_status, exchanger_rate_id, order_date, order_time, withdrawal_exchange_id, outside_withdrawal_platform_id, withdrawal_rate)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '1', ?, CURDATE(), CURTIME(), ?, ?, ?)
        ");

        $stmt->execute([
            $customerId,
            $_POST['depotradepatnerID'],
            $_POST['depositPaymentOption'],
            $_POST['depositCurrency'],
            $_POST['depositAmountcurrency'],
            $_POST['xmAccountNumber'],
            $_POST['depositAmountLKR'],
            !empty($_POST['depositBankID']) ? $_POST['depositBankID'] : null,
            '/uploads/deposits/' . $fileName,
            $_POST['depositCurrencyRate'] ?? 1.0,
            $_POST['exchangerRateID'] ?? null,
            $_POST['withdrawalExchangeID'] ?? null,
            $_POST['outsidewithdrawplatform'] ?? null,
            $_POST['withexchangeRates'] ?? null
        ]);

        $this->redirect('/track-order');
    }

    public function getPaymentMethods(): void {
        $platformId = (int)($_GET['tradingPlatformId'] ?? 0);
        $type = (int)($_GET['typeOfExchange'] ?? 1);

        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT er.payment_method_id, pm.payment_method_name, er.currency_id, c.currency_name, pm.bgl_partner_code
            FROM exchange_rates er
            JOIN payment_methods pm ON er.payment_method_id = pm.payment_method_id
            JOIN currencies c ON er.currency_id = c.currency_id
            WHERE er.trading_platform_id = ? AND er.typeof_exchange = ? AND er.is_active = 1
        ");
        $stmt->execute([$platformId, $type]);
        $this->json($stmt->fetchAll());
    }

    public function getExchangeRates(): void {
        $platformId = (int)($_GET['tradingPlatformId'] ?? 0);
        $type       = (int)($_GET['typeOfExchange'] ?? 1);
        $payOption  = (int)($_GET['getpayOption'] ?? 0);
        $currencyId = (int)($_GET['currencyId'] ?? 0);

        $db = Database::getConnection();

        // Default base deposit rate
        $depoStmt = $db->prepare("
            SELECT rate, exchange_rate_id 
            FROM exchange_rates 
            WHERE trading_platform_id = ? AND typeof_exchange = ? AND payment_method_id = 100 AND currency_id = 10 AND is_active = 1
            LIMIT 1
        ");
        $depoStmt->execute([$platformId, $type]);
        $depo = $depoStmt->fetch();

        $withRate = "1";
        $wexId = 1;

        if ($payOption != 100 || $currencyId != 10) {
            $withStmt = $db->prepare("
                SELECT rate, exchange_rate_id 
                FROM exchange_rates 
                WHERE trading_platform_id = ? AND typeof_exchange = 2 AND payment_method_id = ? AND currency_id = ? AND is_active = 1
                LIMIT 1
            ");
            $withStmt->execute([$platformId, $payOption, $currencyId]);
            $with = $withStmt->fetch();
            if ($with) {
                $withRate = (string)$with['rate'];
                $wexId = $with['exchange_rate_id'];
            }
        }

        $this->json([
            'DepositExchangeRates'    => $depo ? (string)$depo['rate'] : "0",
            'WithdrawalExchangeRates' => $withRate,
            'exchangeRateIDDD'        => $depo ? $depo['exchange_rate_id'] : 1,
            'withexchangeRateIDDD'    => $wexId
        ]);
    }
}
```

---

### `TrackOrderController.php`
```php
<?php
namespace Controllers;

use Core\Controller;
use Core\Database;
use PDO;

class TrackOrderController extends Controller {
    public function index(): void {
        $customerId = $_SESSION['customer_id'];
        $db = Database::getConnection();

        // Top 5 recent deposits
        $depStmt = $db->prepare("
            SELECT do.*, tp.tpart_name, pm.payment_method_name, cb.com_bank_name, cb.com_bank_account_no, dm.comment AS admin_comment
            FROM deposit_orders do
            LEFT JOIN trade_partners tp ON do.depo_trade_partner_id = tp.tpart_id
            LEFT JOIN payment_methods pm ON do.deposit_payment_option = pm.payment_method_id
            LEFT JOIN company_banks cb ON do.deposit_bank_id = cb.com_bank_id
            LEFT JOIN deposit_monitors dm ON do.deposit_id = dm.deposit_order_id
            WHERE do.customer_id = ?
            ORDER BY do.deposit_id DESC LIMIT 5
        ");
        $depStmt->execute([$customerId]);
        $deposits = $depStmt->fetchAll();

        // Top 5 recent withdrawals
        $withStmt = $db->prepare("
            SELECT wo.*, tp.tpart_name, cb.bank_name, cb.account_number, wm.vcomment AS admin_comment
            FROM withdraw_orders wo
            LEFT JOIN trade_partners tp ON wo.with_trade_partner_id = tp.tpart_id
            LEFT JOIN customer_banks cb ON wo.bank_id = cb.cust_bank_id
            LEFT JOIN withdraw_monitors wm ON wo.withdrawal_id = wm.withdraw_order_id
            WHERE wo.customer_id = ?
            ORDER BY wo.withdrawal_id DESC LIMIT 5
        ");
        $withStmt->execute([$customerId]);
        $withdrawals = $withStmt->fetchAll();

        $this->render('track/index', [
            'deposits'    => $deposits,
            'withdrawals' => $withdrawals
        ]);
    }

    public function getOngoingOrders(): void {
        $customerId = $_SESSION['customer_id'];
        $db = Database::getConnection();

        // Today's deposits
        $depStmt = $db->prepare("
            SELECT do.*, tp.tpart_name, dm.comment AS admin_comment
            FROM deposit_orders do
            LEFT JOIN trade_partners tp ON do.depo_trade_partner_id = tp.tpart_id
            LEFT JOIN deposit_monitors dm ON do.deposit_id = dm.deposit_order_id
            WHERE do.customer_id = ? AND do.order_date = CURDATE()
        ");
        $depStmt->execute([$customerId]);
        $deposits = $depStmt->fetchAll();

        // Today's withdrawals
        $withStmt = $db->prepare("
            SELECT wo.*, tp.tpart_name, wm.vcomment AS admin_comment
            FROM withdraw_orders wo
            LEFT JOIN trade_partners tp ON wo.with_trade_partner_id = tp.tpart_id
            LEFT JOIN withdraw_monitors wm ON wo.withdrawal_id = wm.withdraw_order_id
            WHERE wo.customer_id = ? AND wo.with_order_date = CURDATE()
        ");
        $withStmt->execute([$customerId]);
        $withdrawals = $withStmt->fetchAll();

        $this->render('track/_ongoing_partial', [
            'deposits'    => $deposits,
            'withdrawals' => $withdrawals
        ], 'none'); // partial rendering without layout wrapper
    }
}
```

---

## 7. API & AJAX Endpoint Contracts

### 1. Verification Polling: `GET /auth/check-approval`
- **Request Headers**: `X-Requested-With: XMLHttpRequest`
- **Response**:
```json
{
  "result": true
}
```

### 2. Platform Limit Query: `GET /deposit/get-limits?tradingID=1`
- **Response**:
```json
{
  "minLimit": 1500.00,
  "maxLimit": 5000000.00
}
```

### 3. Cascading Exchange Rate: `GET /deposit/get-rates?tradingPlatformId=1&typeOfExchange=1&getpayOption=100&currencyId=10`
- **Response**:
```json
{
  "DepositExchangeRates": "310.0000",
  "WithdrawalExchangeRates": "1",
  "exchangeRateIDDD": 1,
  "withexchangeRateIDDD": 1
}
```

### 4. Bank Account Addition: `POST /home/save-bank`
- **Payload**:
```json
{
  "bankHolderName": "A. B. Perera",
  "bankName": "Commercial Bank",
  "branchName": "Kollupitiya",
  "bankAccountNumber": "8001234567",
  "customerId": 102
}
```
- **Response**:
```json
{
  "success": true,
  "message": "Bank account saved successfully."
}
```

---

## 8. Testing & Verification Checklist

- [ ] **Email OTP Delivery**: Test email delivery via SMTP on port 587 with SSL/TLS.
- [ ] **reCAPTCHA Validation**: Confirm failed captcha rejects form submission without saving customer.
- [ ] **Onboarding Stage Trap**: Verify that directly navigating to `/home/dashboard` redirects to the appropriate incomplete stage (`/auth/email-confirmation`, `/auth/kyc-process`, `/auth/upload-documents`, `/home/pending`).
- [ ] **File Upload Sanitization**: Ensure files with malicious extensions (e.g., `.php`, `.exe`) are rejected and cannot be executed from `/public/uploads/`.
- [ ] **Live Polling**: Confirm `checkApproval` and `getOngoingOrders` execute cleanly via asynchronous JavaScript polling without memory leaks.
- [ ] **Star Point Accrual**: Verify that when an admin completes an order (`current_status = 3`), the calculated points correctly update in `StarController`.
- [ ] **Affiliate Commission Attribution**: Ensure referral link clicks register in `link_clicks` and downline orders reflect correctly in `AffiliateController::dashboard`.

---

## 9. Mobile App Readiness & RESTful API Architecture
### (Prepared for Flutter, React Native, Native iOS & Android)

### A. Is the Current ASP.NET MVC Architecture Good for Mobile Apps?
**No, the legacy ASP.NET MVC application is NOT suitable for mobile applications.**
- **Cookie & Session Coupled**: It relies on server-side session cookies (`ASP.NET_SessionId`) and browser state (`Session["customerID"]`). Mobile apps (iOS/Android) require stateless token-based authorization (`Bearer <token>`).
- **HTML Server-Rendered**: Actions return HTML Razor Views (`return View(...)`) and redirects (`RedirectToAction(...)`) instead of pure, structured JSON payloads.
- **Form Post Dependencies**: Image uploads and form posts expect `application/x-www-form-urlencoded` and ASP.NET AntiForgery cookies, which do not conform to mobile HTTP clients.

---

### B. The API-First Core PHP Solution (Single Backend for Web & Mobile)
By adopting an **API-First REST Architecture** in our Core PHP redesign, the same MySQL database and business logic service layer will power **both** the Web Portal and future Mobile Apps:

```
                      ┌───────────────────────────────┐
                      │    Mobile App (Flutter / RN)  │
                      └──────────────┬────────────────┘
                                     │ (Bearer JWT / JSON)
                                     ▼
┌───────────────────────┐     ┌──────────────────────────────────────────────┐
│  Desktop Web Portal   │────►│   Core PHP RESTful API Service (/api/v1/...)  │
└───────────────────────┘     └──────────────────────┬───────────────────────┘
  (Web Frontend / AJAX)                              │
                                                     ▼
                                     ┌───────────────────────────────┐
                                     │      MySQL 8.0+ Database      │
                                     └───────────────────────────────┘
```

---

### C. Mobile Authentication: Bearer Token / JWT Architecture

Instead of PHP session cookies, mobile requests pass an `Authorization: Bearer <token>` header on every request.

#### Database Table for Mobile Tokens & Push Devices:
Add these two tables to your database schema:

```sql
-- API Personal Access Tokens (Bearer Token Storage)
CREATE TABLE `personal_access_tokens` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `tokenable_id` INT NOT NULL COMMENT 'customer_id',
    `name` VARCHAR(100) NOT NULL COMMENT 'e.g. Flutter-Android, iPhone-15',
    `token` VARCHAR(64) NOT NULL UNIQUE COMMENT 'SHA-256 hash of plaintext token',
    `abilities` TEXT NULL,
    `last_used_at` DATETIME NULL,
    `expires_at` DATETIME NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pat_cust` FOREIGN KEY (`tokenable_id`) REFERENCES `reg_customers` (`customer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mobile Devices for Push Notifications (FCM)
CREATE TABLE `user_devices` (
    `device_id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT NOT NULL,
    `device_token` VARCHAR(255) NOT NULL UNIQUE COMMENT 'Firebase Cloud Messaging (FCM) device token',
    `device_type` ENUM('android', 'ios') NOT NULL,
    `app_version` VARCHAR(20) NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ud_cust` FOREIGN KEY (`customer_id`) REFERENCES `reg_customers` (`customer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### D. Standardized JSON Response Envelope
Every mobile endpoint must return a uniform JSON format:

```json
{
  "success": true,
  "status_code": 200,
  "message": "Operation completed successfully.",
  "data": { ... },
  "errors": null
}
```

If validation fails (HTTP 422):
```json
{
  "success": false,
  "status_code": 422,
  "message": "Validation failed.",
  "data": null,
  "errors": {
    "depositAmountcurrency": ["Amount must be at least 1500.00."],
    "customFile2": ["Payment slip screenshot is required."]
  }
}
```

---

### E. Mobile App Endpoints Specification (`/api/v1`)

#### 1. Authentication & Onboarding
- `POST /api/v1/auth/login`: Accepts `email` & `password`. Returns user object, `registration_stage`, `customer_position`, and `access_token`.
- `POST /api/v1/auth/register`: Submits registration info. Returns user ID & triggers 6-digit OTP email.
- `POST /api/v1/auth/verify-otp`: Submits 6-digit OTP code. Updates stage to `2`.
- `POST /api/v1/auth/resend-otp`: Re-sends 6-digit OTP.
- `POST /api/v1/auth/kyc-update`: Submits NIC, Address, Phone, DOB. Updates stage to `3`.
- `POST /api/v1/auth/upload-identity`: Uploads front & back images (`multipart/form-data`). Updates stage to `4`.
- `GET /api/v1/auth/status`: Mobile app polls or checks live `customer_position` (Approval status: `1 = Pending`, `2 = Approved`).
- `POST /api/v1/auth/logout`: Revokes current bearer token.

#### 2. Dashboard & Trading Accounts
- `GET /api/v1/user/dashboard`: Returns total approved deposit count, total approved withdrawal count, and active banners.
- `GET /api/v1/user/platforms`: Lists linked trading accounts (e.g. XM accounts).
- `POST /api/v1/user/platforms`: Links/updates a trading account number.
- `GET /api/v1/user/banks`: Lists customer bank accounts.
- `POST /api/v1/user/banks`: Adds a bank account.
- `DELETE /api/v1/user/banks/{id}`: Soft-deletes a bank account.

#### 3. Deposits & Live Rates
- `GET /api/v1/deposits/meta`: Returns active trade partners, company receiving banks, and payment options.
- `GET /api/v1/exchange-rates?platform_id=1&type=1&payment_method=100&currency=10`: Returns live calculated conversion rates.
- `POST /api/v1/deposits`: Creates a deposit order (`multipart/form-data` with slip image). Returns created order object.

#### 4. Withdrawals
- `GET /api/v1/withdrawals/meta`: Returns available withdrawal partners and user's verified bank accounts.
- `POST /api/v1/withdrawals`: Creates withdrawal request (`multipart/form-data` with account balance screenshot).

#### 5. Order Tracking & Real-Time Monitoring
- `GET /api/v1/orders/ongoing`: Returns today's active pending/processing orders with status badge and agent remarks.
- `GET /api/v1/orders/history?page=1&limit=20`: Paginated transaction history of all deposits and withdrawals.

#### 6. Star Loyalty Rewards
- `GET /api/v1/star/balance`: Returns available Star points, deposit bonus sum, withdrawal bonus sum, and redeemable thresholds.
- `POST /api/v1/star/redeem`: Submits redemption request to XM account or personal bank account.

#### 7. Affiliate / Referral Program
- `GET /api/v1/affiliate/overview`: Returns personal referral link, click count, referred member count, and affiliate points.
- `GET /api/v1/affiliate/members`: Returns downline members and their onboarding stages.
- `POST /api/v1/affiliate/redeem`: Submits affiliate commission redemption request.

---

### F. Push Notification System (Firebase Cloud Messaging - FCM)
When back-office agents update order statuses or approve KYC accounts, the Core PHP backend dispatches instant push notifications to the user's mobile device:
- **KYC Approved**: "Your account has been verified! You can now deposit and trade."
- **Deposit Completed**: "Your deposit of \$500 to XM account #123456 has been approved."
- **Withdrawal Processed**: "Your withdrawal of LKR 150,000 has been transferred to your bank."

