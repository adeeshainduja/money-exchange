-- =============================================================================
-- BGL Capital User Portal - Initial Seed Data (DML)
-- =============================================================================

USE `bgl_userside`;

-- 1. Companies
INSERT INTO `companies` (`company_id`, `company_name`, `registration_number`, `is_active`) VALUES
(1, 'BGL Capital Corporation (Pvt) Ltd', 'PV-00293841', 1)
ON DUPLICATE KEY UPDATE `company_name` = VALUES(`company_name`);

-- 2. Trade Partners (XM Global, Skrill, USDT, Deriv)
INSERT INTO `trade_partners` (`tpart_id`, `tpart_name`, `tpart_image`, `trade_partner_name`, `is_deposit`, `is_withdrawal`, `depo_min_limit`, `depo_max_limit`, `with_min_limit`, `with_max_limit`, `is_active`) VALUES
(1, 'XM', 'assets/logo_xm.png', 'XM Global Trading', 1, 1, 1500.00, 5000000.00, 1500.00, 5000000.00, 1),
(2, 'Skrill', 'assets/logo_skrill.png', 'Skrill Digital Wallet', 1, 1, 3000.00, 2000000.00, 3000.00, 2000000.00, 1),
(3, 'USDT', 'assets/logo_usdt.png', 'Tether USD (TRC20)', 1, 1, 5000.00, 10000000.00, 5000.00, 10000000.00, 1),
(4, 'Deriv', 'assets/logo_deriv.png', 'Deriv Financial Trading', 1, 1, 1500.00, 5000000.00, 1500.00, 5000000.00, 1)
ON DUPLICATE KEY UPDATE `tpart_name` = VALUES(`tpart_name`);

-- 3. Payment Methods
INSERT INTO `payment_methods` (`payment_method_id`, `payment_method_name`, `exchange_type`, `bgl_partner_code`, `is_active`) VALUES
(100, 'Bank Transfer (LKR)', 1, 'BGL-LKR-DEP', 1),
(101, 'USDT TRC20', 1, 'BGL-USDT-DEP', 1),
(102, 'Skrill Transfer', 1, 'BGL-SKRILL-DEP', 1),
(103, 'Deriv P2P', 1, 'BGL-DERIV-DEP', 1),
(200, 'Bank Transfer (LKR)', 2, 'BGL-LKR-WITH', 1),
(201, 'USDT TRC20', 2, 'BGL-USDT-WITH', 1),
(202, 'Skrill Transfer', 2, 'BGL-SKRILL-WITH', 1),
(203, 'Deriv P2P', 2, 'BGL-DERIV-WITH', 1)
ON DUPLICATE KEY UPDATE `payment_method_name` = VALUES(`payment_method_name`);

-- 4. Currencies
INSERT INTO `currencies` (`currency_id`, `currency_name`, `payment_method_id`, `is_active`) VALUES
(10, 'LKR', 100, 1),
(20, 'USD', 100, 1),
(30, 'USDT', 101, 1)
ON DUPLICATE KEY UPDATE `currency_name` = VALUES(`currency_name`);

-- 5. Exchange Rates (1 USD = ~310 LKR Deposit / ~300 LKR Withdrawal)
INSERT INTO `exchange_rates` (`exchange_rate_id`, `typeof_exchange`, `trading_platform_id`, `payment_method_id`, `currency_id`, `rate`, `valid_date`, `valid_time`, `is_active`) VALUES
(1, 1, 1, 100, 10, 310.0000, CURDATE(), CURTIME(), 1),
(2, 2, 1, 100, 10, 300.0000, CURDATE(), CURTIME(), 1),
(3, 1, 2, 102, 20, 320.0000, CURDATE(), CURTIME(), 1),
(4, 2, 2, 202, 20, 305.0000, CURDATE(), CURTIME(), 1),
(5, 1, 3, 101, 30, 315.0000, CURDATE(), CURTIME(), 1),
(6, 2, 3, 201, 30, 308.0000, CURDATE(), CURTIME(), 1),
(7, 1, 4, 103, 10, 310.0000, CURDATE(), CURTIME(), 1),
(8, 2, 4, 203, 10, 300.0000, CURDATE(), CURTIME(), 1)
ON DUPLICATE KEY UPDATE `rate` = VALUES(`rate`);

-- 6. Star Withdrawal Exchange Tiers
INSERT INTO `star_withdrawal_exchanges` (`star_with_exchange_id`, `star_exchange_amount`, `withdrawal_amount_dollar`) VALUES
(1, 5000, 20.00),
(2, 10000, 40.00)
ON DUPLICATE KEY UPDATE `withdrawal_amount_dollar` = VALUES(`withdrawal_amount_dollar`);

-- 7. Company Receiving Bank Accounts
INSERT INTO `company_banks` (`com_bank_id`, `com_bank_name`, `com_bank_branch`, `com_bank_account_no`, `daily_limit`, `is_active`, `company_id`, `account_name`, `bank_color`) VALUES
(1, 'Commercial Bank of Ceylon', 'Kollupitiya', '8001928374', 5000000.00, 1, 1, 'BGL Capital Corp Ltd', '#003366'),
(2, 'Sampath Bank', 'City Office', '003910029384', 5000000.00, 1, 1, 'BGL Capital Corp Ltd', '#F26522'),
(3, 'DFCC Bank', 'Horana', '101001189823', 5000000.00, 1, 1, 'BGL Capital Corp Ltd', '#990000')
ON DUPLICATE KEY UPDATE `account_name` = VALUES(`account_name`);

-- 8. Default Administrator (For administrative / test approvals)
-- Password is: Admin@123
INSERT INTO `user_data` (`user_id`, `username`, `password`, `full_name`, `role`, `is_active`) VALUES
(1, 'admin', '$2y$12$R9h/cIPz0gi.URNNWB3.bO0I3u0gS7ZgAEvr0d4h3gHovYmGy4j0W', 'BGL Super Administrator', 'Admin', 1)
ON DUPLICATE KEY UPDATE `full_name` = VALUES(`full_name`);

-- 9. Demo / Seed Verified Customer (Lahiru Sandeepa from the UI prototype)
-- Password is: Password@123
INSERT INTO `reg_customers` (
    `customer_id`, `fname`, `lname`, `mobile_number`, `alt_mobile_number`, `nic`,
    `agree_to_terms`, `email`, `country`, `language`, `dob`, `address_no`,
    `street`, `street_address_2`, `city_town`, `zipcode`, `password`,
    `email_verification_status`, `email_verify_date`, `customer_position`,
    `registration_stage`, `date_of_join`
) VALUES (
    1, 'Lahiru', 'Sandeepa', '0771234567', '0719876543', '199512345678',
    1, 'demo@bglcapital.com', 'Sri Lanka', 'English', '1995-05-15', 'No 45',
    'Main Street', 'Horana Road', 'Horana', '12400',
    '$2y$12$W2rCkWKzL3t42c/w0PkWnO7yN1J5m7X2O1rL1e3w4p5q6r7s8t9u',
    1, NOW(), 2, 4, NOW()
) ON DUPLICATE KEY UPDATE `customer_position` = 2, `registration_stage` = 4;

-- 10. Seed Customer Bank Accounts for Demo Customer
INSERT INTO `customer_banks` (`cust_bank_id`, `customer_id`, `bank_username`, `bank_name`, `branch_name`, `account_number`, `is_visible`) VALUES
(1, 1, 'Lahiru Sandeepa', 'DFCC Bank', 'Horana 034', '101001189823', 1),
(2, 1, 'Lahiru Sandeepa', 'Sampath Bank', 'Horana 014', '1991001189823', 1)
ON DUPLICATE KEY UPDATE `bank_username` = VALUES(`bank_username`);

-- 11. Seed Customer Trading Platform Accounts for Demo Customer
INSERT INTO `customer_platform_data` (`cust_trade_id`, `customer_id`, `trading_platform_id`, `platform_name`) VALUES
(1, 1, 1, '00123123232'),
(2, 1, 2, 'skrill_lahiru@example.com'),
(3, 1, 3, 'TRC20_WALLET_LAHRU_SAMPLE_89234'),
(4, 1, 4, 'CR1029384')
ON DUPLICATE KEY UPDATE `platform_name` = VALUES(`platform_name`);

-- 12. Seed Demo Affiliate Manager for Demo Customer
INSERT INTO `refer_managers` (`refer_mgt_id`, `customer_id`, `name`, `get_email`, `add_date`) VALUES
(1001, 1, 'Lahiru Sandeepa', 'demo@bglcapital.com', CURDATE())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);
