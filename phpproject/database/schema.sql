-- =============================================================================
-- BGL Capital User Portal - MySQL 8.0+ Database Schema
-- Character Set: utf8mb4, Collation: utf8mb4_unicode_ci, Engine: InnoDB
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `bgl_userside` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bgl_userside`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `user_devices`;
DROP TABLE IF EXISTS `personal_access_tokens`;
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
    `mobile_number` VARCHAR(25) NULL,
    `alt_mobile_number` VARCHAR(25) NULL,
    `nic` VARCHAR(50) NULL,
    `agree_to_terms` TINYINT(1) NOT NULL DEFAULT 1,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `country` VARCHAR(100) DEFAULT 'Sri Lanka',
    `language` VARCHAR(50) DEFAULT 'English',
    `dob` DATE NULL,
    `address_no` VARCHAR(100) NULL,
    `street` VARCHAR(150) NULL,
    `street_address_2` VARCHAR(150) NULL,
    `city_town` VARCHAR(100) NULL,
    `zipcode` VARCHAR(20) NULL,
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
    `profile_image` VARCHAR(255) NULL,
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
    `doc_side` ENUM('front', 'back') NOT NULL DEFAULT 'front',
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

-- 5. Trading Partners / Platforms (e.g., XM, Exness, Skrill, Deriv)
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

-- 11. Customer Trading Platform Accounts (e.g. Linking XM ID, Skrill, Deriv, USDT)
CREATE TABLE `customer_platform_data` (
    `cust_trade_id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT NOT NULL,
    `trading_platform_id` INT NOT NULL,
    `platform_name` VARCHAR(150) NOT NULL COMMENT 'Customer account number/address on that platform',
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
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
    `customer_id` INT NOT NULL UNIQUE,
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
    `click_count` INT DEFAULT 1,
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

-- 20. API Personal Access Tokens (Bearer Token Storage for Mobile Apps)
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

-- 21. Mobile Devices for Push Notifications (FCM)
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
