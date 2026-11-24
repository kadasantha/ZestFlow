-- ====================================================================
-- Project: ZestFlow - Online Sales Management & Repair Tracking System
-- Database Schema: Third Normal Form (3NF)
-- Target DBMS: MySQL 8.0 / MariaDB (XAMPP Environment)
-- ====================================================================

CREATE DATABASE IF NOT EXISTS `zestflow_db` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `zestflow_db`;

-- --------------------------------------------------------------------
-- Disable foreign key checks for clean teardown during migrations
-- --------------------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `payout_requests`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `invoices`;
DROP TABLE IF EXISTS `job_parts`;
DROP TABLE IF EXISTS `inventory`;
DROP TABLE IF EXISTS `job_cards`;
DROP TABLE IF EXISTS `appointments`;
DROP TABLE IF EXISTS `system_settings`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;

SET FOREIGN_KEY_CHECKS = 1;

-- ====================================================================
-- 1. Table: roles
-- Defines user authorization tiers (Super Admin, Technician, Customer)
-- ====================================================================
CREATE TABLE `roles` (
    `role_id` INT AUTO_INCREMENT PRIMARY KEY,
    `role_name` VARCHAR(50) NOT NULL UNIQUE,
    `role_description` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- 2. Table: users
-- Core entity storing authentication credentials and contact details
-- ====================================================================
CREATE TABLE `users` (
    `user_id` INT AUTO_INCREMENT PRIMARY KEY,
    `role_id` INT NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `address` TEXT NULL,
    `commission_rate` DECIMAL(5, 2) NULL, -- Percentage of labor fee paid to technicians on completed jobs
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_users_roles` 
        FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) 
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_users_email` (`email`),
    INDEX `idx_users_phone` (`phone`),
    INDEX `idx_users_role` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- 3. Table: system_settings
-- Configurable store settings: baseline labor fee, daily appointment limit
-- ====================================================================
CREATE TABLE `system_settings` (
    `setting_key` VARCHAR(50) PRIMARY KEY,
    `setting_value` TEXT NOT NULL,
    `description` VARCHAR(255) NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- 4. Table: appointments
-- Online booking for hardware drop-offs and consultations
-- ====================================================================
CREATE TABLE `appointments` (
    `appointment_id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT NOT NULL,
    `technician_id` INT NULL,
    `device_type` VARCHAR(100) NOT NULL,
    `device_model` VARCHAR(150) NOT NULL,
    `issue_description` TEXT NOT NULL,
    `appointment_date` DATE NOT NULL,
    `appointment_time` TIME NOT NULL,
    `status` ENUM('Pending', 'Confirmed', 'Cancelled', 'Completed') NOT NULL DEFAULT 'Pending',
    `admin_notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_appointments_customer` 
        FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_appointments_technician`
        FOREIGN KEY (`technician_id`) REFERENCES `users` (`user_id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_appointments_customer` (`customer_id`),
    INDEX `idx_appointments_technician` (`technician_id`),
    INDEX `idx_appointments_date_status` (`appointment_date`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- 5. Table: job_cards
-- Central entity tracking physical repair lifecycle through 5 stages
-- ====================================================================
CREATE TABLE `job_cards` (
    `job_id` VARCHAR(30) PRIMARY KEY, -- Format: JOB-YYYYMMDD-XXXX
    `appointment_id` INT NULL,
    `customer_id` INT NOT NULL,
    `technician_id` INT NULL,
    `device_type` VARCHAR(100) NOT NULL,
    `device_brand` VARCHAR(100) NOT NULL,
    `device_model` VARCHAR(150) NOT NULL,
    `serial_number` VARCHAR(100) NOT NULL,
    `physical_condition` TEXT NOT NULL, -- e.g. Scratches on bezel, missing bottom screws
    `reported_issue` TEXT NOT NULL,
    `diagnostic_notes` TEXT NULL,
    `labor_fee` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `estimated_cost` DECIMAL(10, 2) NULL,
    `status` ENUM(
        'Received', 
        'Diagnostic', 
        'Awaiting Approval', 
        'In-Repair', 
        'Ready for Pickup',
        'Completed',
        'Cancelled'
    ) NOT NULL DEFAULT 'Received',
    `customer_approved` TINYINT(1) NOT NULL DEFAULT 0,
    `technician_commission` DECIMAL(10, 2) NULL, -- Snapshot of technician's earned commission, computed on completion
    `received_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `completed_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_job_cards_appointment` 
        FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`) 
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_job_cards_customer` 
        FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_job_cards_technician` 
        FOREIGN KEY (`technician_id`) REFERENCES `users` (`user_id`) 
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_job_cards_customer` (`customer_id`),
    INDEX `idx_job_cards_technician` (`technician_id`),
    INDEX `idx_job_cards_status` (`status`),
    INDEX `idx_job_cards_serial` (`serial_number`),
    INDEX `idx_job_cards_date` (`received_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- 6. Table: inventory
-- Hardware replacement components and stock management
-- ====================================================================
CREATE TABLE `inventory` (
    `item_id` INT AUTO_INCREMENT PRIMARY KEY,
    `part_sku` VARCHAR(50) NOT NULL UNIQUE,
    `part_name` VARCHAR(150) NOT NULL,
    `category` VARCHAR(100) NOT NULL,
    `cost_price` DECIMAL(10, 2) NOT NULL,
    `selling_price` DECIMAL(10, 2) NOT NULL,
    `quantity` INT NOT NULL DEFAULT 0,
    `min_threshold` INT NOT NULL DEFAULT 5,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_inventory_sku` (`part_sku`),
    INDEX `idx_inventory_category` (`category`),
    INDEX `idx_inventory_quantity` (`quantity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- 7. Table: job_parts
-- Junction table mapping replacement parts assigned to a repair job
-- ====================================================================
CREATE TABLE `job_parts` (
    `job_part_id` INT AUTO_INCREMENT PRIMARY KEY,
    `job_id` VARCHAR(30) NOT NULL,
    `item_id` INT NOT NULL,
    `quantity` INT NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(10, 2) NOT NULL, -- Captured at time of assignment
    `subtotal` DECIMAL(10, 2) GENERATED ALWAYS AS (`quantity` * `unit_price`) STORED,
    `added_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_job_parts_job` 
        FOREIGN KEY (`job_id`) REFERENCES `job_cards` (`job_id`) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_job_parts_item` 
        FOREIGN KEY (`item_id`) REFERENCES `inventory` (`item_id`) 
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_job_parts_job` (`job_id`),
    INDEX `idx_job_parts_item` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- 8. Table: invoices
-- Final billing records detailing labor fee + sum of consumed parts
-- ====================================================================
CREATE TABLE `invoices` (
    `invoice_id` INT AUTO_INCREMENT PRIMARY KEY,
    `invoice_number` VARCHAR(30) NOT NULL UNIQUE, -- Format: INV-YYYYMMDD-XXXX
    `job_id` VARCHAR(30) NOT NULL UNIQUE,
    `customer_id` INT NOT NULL,
    `labor_cost` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `parts_cost` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `tax_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `discount_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `total_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `payment_status` ENUM('Unpaid', 'Paid', 'Partial', 'Cancelled') NOT NULL DEFAULT 'Unpaid',
    `payment_method` ENUM('Cash', 'Credit Card', 'Debit Card', 'Bank Transfer', 'Online') NULL,
    `paid_at` TIMESTAMP NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_invoices_job` 
        FOREIGN KEY (`job_id`) REFERENCES `job_cards` (`job_id`) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_invoices_customer` 
        FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_invoices_customer` (`customer_id`),
    INDEX `idx_invoices_status` (`payment_status`),
    INDEX `idx_invoices_date` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- 9. Table: products
-- Shop catalog: sellable laptops, desktops, and accessories (separate
-- from the `inventory` table, which holds internal repair-parts stock)
-- ====================================================================
CREATE TABLE `products` (
    `product_id` INT AUTO_INCREMENT PRIMARY KEY,
    `sku` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(150) NOT NULL,
    `category` VARCHAR(100) NOT NULL, -- e.g. Laptop, Desktop, Monitor, Storage, Accessory
    `brand` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `price` DECIMAL(10, 2) NOT NULL,
    `stock_quantity` INT NOT NULL DEFAULT 0,
    `image_path` VARCHAR(255) NULL, -- relative to /assets/images/
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_products_sku` (`sku`),
    INDEX `idx_products_category` (`category`),
    INDEX `idx_products_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- 10. Table: orders
-- Shop sales, placed either online (Cash on Delivery / pay-at-pickup)
-- or in-store through the POS terminal
-- ====================================================================
CREATE TABLE `orders` (
    `order_id` VARCHAR(30) PRIMARY KEY, -- Format: ORD-YYYYMMDD-XXXX
    `customer_id` INT NULL, -- NULL allowed for anonymous POS walk-in sales
    `channel` ENUM('Online', 'POS') NOT NULL DEFAULT 'Online',
    `fulfillment_type` ENUM('Pickup', 'Delivery') NOT NULL DEFAULT 'Pickup',
    `shipping_address` TEXT NULL, -- only populated for Delivery orders
    `subtotal` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `tax_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `discount_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `total_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `status` ENUM('Pending', 'Processing', 'Ready for Pickup', 'Shipped', 'Delivered', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    `payment_status` ENUM('Unpaid', 'Paid') NOT NULL DEFAULT 'Unpaid',
    `payment_method` ENUM('Cash', 'Cash on Delivery') NULL,
    `paid_at` TIMESTAMP NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_orders_customer`
        FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_orders_customer` (`customer_id`),
    INDEX `idx_orders_status` (`status`),
    INDEX `idx_orders_channel` (`channel`),
    INDEX `idx_orders_date` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- 11. Table: order_items
-- Junction table mapping products sold within an order
-- ====================================================================
CREATE TABLE `order_items` (
    `order_item_id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` VARCHAR(30) NOT NULL,
    `product_id` INT NOT NULL,
    `quantity` INT NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(10, 2) NOT NULL, -- Captured at time of sale
    `subtotal` DECIMAL(10, 2) GENERATED ALWAYS AS (`quantity` * `unit_price`) STORED,
    CONSTRAINT `fk_order_items_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_order_items_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_order_items_order` (`order_id`),
    INDEX `idx_order_items_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- 12. Table: payout_requests
-- Technician commission payout requests, reviewed by admin
-- ====================================================================
CREATE TABLE `payout_requests` (
    `payout_id` INT AUTO_INCREMENT PRIMARY KEY,
    `technician_id` INT NOT NULL,
    `amount` DECIMAL(10, 2) NOT NULL,
    `status` ENUM('Pending', 'Approved', 'Paid', 'Rejected') NOT NULL DEFAULT 'Pending',
    `requested_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `processed_at` TIMESTAMP NULL,
    `admin_notes` TEXT NULL,
    CONSTRAINT `fk_payout_requests_technician`
        FOREIGN KEY (`technician_id`) REFERENCES `users` (`user_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_payout_requests_technician` (`technician_id`),
    INDEX `idx_payout_requests_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ====================================================================
-- SEED DATA
-- Default password for all seeded users: password123
-- Hash: $2y$10$6LZoDUI7f9k9Kptl2AprG.lqftL.Gvx1LOkbNezyAVuP6ehWsYNNW
-- ====================================================================

-- 1. Insert Roles
INSERT INTO `roles` (`role_id`, `role_name`, `role_description`) VALUES
(1, 'Super Admin', 'Store Owner with complete administrative and financial reporting access'),
(2, 'Technician', 'Service staff handling intake, diagnosis, repair, and parts management'),
(3, 'Customer', 'Client with booking, tracking, and personal billing history access');

-- 2. Insert System Settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('store_name', 'ZestFlow Hardware Care & Solutions', 'Store business name'),
('store_phone', '+1 (555) 789-2345', 'Customer support hotline'),
('store_email', 'support@zestflow.com', 'Official support email address'),
('store_address', '104 Silicon Valley Ave, Tech District, CA 94025', 'Physical repair shop address'),
('base_labor_fee', '13500.00', 'Default baseline diagnostic & labor fee (LKR)'),
('daily_appointment_limit', '12', 'Maximum allowed booking slots per calendar day'),
('tax_rate', '0', 'Sales tax percentage applied to shop orders (0 = no tax)');

-- 3. Insert Users (1 Super Admin, 2 Technicians, 3 Customers)
INSERT INTO `users` (`user_id`, `role_id`, `full_name`, `email`, `password_hash`, `phone`, `address`, `commission_rate`, `is_active`) VALUES
-- Super Admin
(1, 1, 'Arthur Pendelton', 'admin@zestflow.com', '$2y$10$6LZoDUI7f9k9Kptl2AprG.lqftL.Gvx1LOkbNezyAVuP6ehWsYNNW', '+1 (555) 100-0001', '742 Evergreen Terrace, Suite 10, Tech District', NULL, 1),

-- Technicians
(2, 2, 'Alex Rivera', 'tech.alex@zestflow.com', '$2y$10$6LZoDUI7f9k9Kptl2AprG.lqftL.Gvx1LOkbNezyAVuP6ehWsYNNW', '+1 (555) 200-0002', '1204 Pine Hill Rd, Tech District', 15.00, 1),
(3, 2, 'Sarah Jenkins', 'tech.sarah@zestflow.com', '$2y$10$6LZoDUI7f9k9Kptl2AprG.lqftL.Gvx1LOkbNezyAVuP6ehWsYNNW', '+1 (555) 200-0003', '88 Maple Grove Lane, Tech District', 12.50, 1),

-- Customers
(4, 3, 'John Doe', 'john.doe@gmail.com', '$2y$10$6LZoDUI7f9k9Kptl2AprG.lqftL.Gvx1LOkbNezyAVuP6ehWsYNNW', '+1 (555) 300-0004', '450 West End Ave, Apt 4B, Cityville', NULL, 1),
(5, 3, 'Jane Smith', 'jane.smith@yahoo.com', '$2y$10$6LZoDUI7f9k9Kptl2AprG.lqftL.Gvx1LOkbNezyAVuP6ehWsYNNW', '+1 (555) 300-0005', '78 Oak Ridge Court, Cityville', NULL, 1),
(6, 3, 'Michael Brown', 'michael.brown@outlook.com', '$2y$10$6LZoDUI7f9k9Kptl2AprG.lqftL.Gvx1LOkbNezyAVuP6ehWsYNNW', '+1 (555) 300-0006', '312 Elm Street, Metropolis', NULL, 1);

-- 4. Insert 10 Inventory Replacement Items
INSERT INTO `inventory` (`item_id`, `part_sku`, `part_name`, `category`, `cost_price`, `selling_price`, `quantity`, `min_threshold`) VALUES
(1, 'NVME-1TB-980', 'Samsung 980 Pro 1TB NVMe PCIe 4.0 SSD', 'Storage', 19500.00, 28500.00, 25, 5),
(2, 'SATA-500GB-MX', 'Crucial MX500 500GB 2.5 Inch SATA SSD', 'Storage', 8400.00, 13500.00, 30, 8),
(3, 'RAM-DDR4-16G', 'Kingston Fury Beast 16GB DDR4 3200MHz', 'RAM', 9000.00, 15600.00, 40, 10),
(4, 'RAM-DDR5-16G', 'Corsair Vengeance 16GB DDR5 5600MHz', 'RAM', 13500.00, 22500.00, 20, 5),
(5, 'DISP-156-FHD', '15.6 Inch IPS 144Hz FHD Laptop Display Panel', 'Display', 16500.00, 33000.00, 12, 3),
(6, 'DISP-140-FHD', '14.0 Inch Slim LED FHD Laptop Display Panel', 'Display', 14400.00, 28500.00, 15, 4),
(7, 'BAT-DELL-56W', 'Dell XPS 13/15 56Wh OEM Replacement Battery', 'Battery', 10500.00, 20400.00, 18, 5),
(8, 'FAN-GPU-90MM', 'Dual 90mm Hydro-Bearing GPU Cooler Fan Set', 'Cooling', 3600.00, 8400.00, 35, 8),
(9, 'PSU-750W-GLD', 'Seasonic Focus 750W 80+ Gold Modular PSU', 'Power Supply', 21000.00, 36000.00, 14, 4),
(10, 'TP-MX4-4G', 'Arctic MX-4 High-Performance Thermal Paste (4g)', 'Thermal Paste', 1200.00, 3600.00, 50, 15);

-- 5. Insert Sample Appointments
INSERT INTO `appointments` (`appointment_id`, `customer_id`, `device_type`, `device_model`, `issue_description`, `appointment_date`, `appointment_time`, `status`, `admin_notes`) VALUES
(1, 4, 'Laptop', 'Dell XPS 15 9500', 'Laptop overheats under light load and turns off abruptly after 15 minutes.', '2026-09-02', '10:00:00', 'Confirmed', 'Intake scheduled with Technician Alex.'),
(2, 5, 'Desktop Gaming PC', 'Custom Rig (Ryzen 7, RTX 3080)', 'Artifacts appearing on screen during boot; system crashes to blue screen on gaming.', '2026-09-02', '11:30:00', 'Confirmed', 'Bring GPU and power cord.'),
(3, 6, 'Laptop', 'MacBook Air M1 2020', 'Display glass cracked at corner, no backlight after drop.', '2026-09-03', '14:00:00', 'Pending', NULL);

-- 6. Insert Sample Job Cards across the 5 Stages
INSERT INTO `job_cards` (`job_id`, `appointment_id`, `customer_id`, `technician_id`, `device_type`, `device_brand`, `device_model`, `serial_number`, `physical_condition`, `reported_issue`, `diagnostic_notes`, `labor_fee`, `estimated_cost`, `status`, `customer_approved`, `received_at`, `completed_at`) VALUES
-- Job 1: Ready for Pickup
('JOB-20260901-0001', 1, 4, 2, 'Laptop', 'Dell', 'XPS 15 9500', 'SN-DELL-8849201', 'Minor scratches on aluminum top cover, rubber feet worn.', 'System throttles and abruptly shuts down under CPU load.', 'Dried thermal paste, heavy dust blocking exhaust heatsinks. Replaced thermal compound with Arctic MX-4 and performed full ultrasonic heatsink clean.', 13500.00, 17100.00, 'Ready for Pickup', 1, '2026-09-01 09:15:00', '2026-09-01 12:45:00'),

-- Job 2: In-Repair
('JOB-20260901-0002', 2, 5, 3, 'Desktop Gaming PC', 'Custom PC', 'Ryzen 7 / RTX 3080', 'SN-CUST-7731904', 'Tempered glass side panel intact. Dust accumulation in front radiator.', 'Display artifacts and random BSOD during GPU heavy load.', 'Primary GPU fan bearing failed, causing VRAM thermal throttling at 105C. Replacing dual GPU fan assembly and re-pasting GPU core.', 16500.00, 28500.00, 'In-Repair', 1, '2026-09-01 10:30:00', NULL),

-- Job 3: Diagnostic
('JOB-20260901-0003', NULL, 6, 2, 'Laptop', 'Lenovo', 'ThinkPad T14 Gen 2', 'SN-LEN-4491023', 'Clean condition, company asset tag removed.', 'Windows fails to boot, displays "2100: Detection error on Storage Device".', 'NVMe SSD failing SMART health check. Controller intermittent.', 13500.00, 42000.00, 'Diagnostic', 0, '2026-09-01 11:45:00', NULL);

-- 7. Insert Sample Job Parts Consumed
INSERT INTO `job_parts` (`job_part_id`, `job_id`, `item_id`, `quantity`, `unit_price`) VALUES
-- 1x Arctic MX-4 for JOB-20260901-0001
(1, 'JOB-20260901-0001', 10, 1, 3600.00),
-- 1x Dual 90mm GPU Fan Set & 1x Thermal Paste for JOB-20260901-0002
(2, 'JOB-20260901-0002', 8, 1, 8400.00),
(3, 'JOB-20260901-0002', 10, 1, 3600.00);

-- 8. Insert Sample Invoice for Ready for Pickup Job
INSERT INTO `invoices` (`invoice_id`, `invoice_number`, `job_id`, `customer_id`, `labor_cost`, `parts_cost`, `tax_amount`, `discount_amount`, `total_amount`, `payment_status`, `payment_method`, `paid_at`, `notes`) VALUES
(1, 'INV-20260901-0001', 'JOB-20260901-0001', 4, 13500.00, 3600.00, 0.00, 0.00, 17100.00, 'Paid', 'Credit Card', '2026-09-01 13:00:00', 'Thermal overhaul service completed with 90-day warranty.');

-- 9. Insert Shop Catalog Products
INSERT INTO `products` (`product_id`, `sku`, `name`, `category`, `brand`, `description`, `price`, `stock_quantity`, `image_path`, `is_active`) VALUES
(1, 'LAP-ZF-PRO14', 'ZestBook Pro 14" (Core i7, 16GB RAM, 512GB SSD)', 'Laptop', 'ZestFlow', 'A slim 14-inch aluminum-body laptop built for everyday productivity, with a crisp FHD IPS display and all-day battery life.', 329700.00, 12, 'products/laptop.jpg', 1),
(2, 'LAP-DELL-XPS13', 'Dell XPS 13 Plus (Core i5, 16GB RAM, 512GB SSD)', 'Laptop', 'Dell', 'Compact premium ultrabook with a InfinityEdge display and a seamless glass haptic trackpad.', 389700.00, 8, 'products/laptop.jpg', 1),
(3, 'LAP-ASUS-ROG16', 'ASUS ROG Strix G16 Gaming Laptop (RTX 4060)', 'Laptop', 'ASUS', '16-inch 165Hz gaming laptop with RTX 4060 graphics and advanced cooling for competitive frame rates.', 449700.00, 6, 'products/laptop.jpg', 1),
(4, 'DSK-ZF-BUILD01', 'ZestFlow Builder Desktop (Ryzen 5, RTX 3060, 16GB)', 'Desktop', 'ZestFlow', 'Pre-built gaming & creator desktop tower, upgrade-ready with tool-free side panel access.', 299700.00, 5, 'products/desktop.jpg', 1),
(5, 'DSK-CUSTOM-WS01', 'Custom Workstation Tower (Core i9, 32GB, RTX 4070)', 'Desktop', 'Custom Build', 'High-performance workstation tower for 3D rendering, video editing, and heavy multitasking.', 659700.00, 3, 'products/desktop.jpg', 1),
(6, 'MON-LG-27QHD', '27" QHD 165Hz Gaming Monitor', 'Monitor', 'LG', 'IPS panel with 1ms response time, HDR10 support, and adjustable ergonomic stand.', 74700.00, 20, 'products/monitor.jpg', 1),
(7, 'STO-SSNG-980P2T', 'Samsung 980 Pro 2TB NVMe PCIe 4.0 SSD', 'Storage', 'Samsung', 'Blazing-fast NVMe storage upgrade for laptops and desktops, up to 7000MB/s read speeds.', 44700.00, 30, 'products/storage.jpg', 1),
(8, 'RAM-CORS-32DDR5', 'Corsair Vengeance 32GB (2x16GB) DDR5 5600MHz Kit', 'RAM', 'Corsair', 'High-speed DDR5 memory kit for modern desktop platforms, plug-and-play with XMP profiles.', 26700.00, 25, 'products/ram.jpg', 1),
(9, 'ACC-LOGI-COMBO', 'Mechanical RGB Keyboard & Mouse Combo', 'Accessory', 'Logitech', 'Hot-swappable mechanical keyboard paired with a lightweight 16000 DPI RGB gaming mouse.', 17700.00, 40, 'products/accessory.jpg', 1),
(10, 'ACC-ANKER-DOCK', 'USB-C 10-in-1 Docking Station', 'Accessory', 'Anker', 'Expand any laptop with HDMI, Ethernet, SD card reader, and 100W Power Delivery pass-through.', 13500.00, 35, 'products/accessory.jpg', 1);

-- 10. Insert Sample Shop Orders (Online + POS channels)
INSERT INTO `orders` (`order_id`, `customer_id`, `channel`, `fulfillment_type`, `shipping_address`, `subtotal`, `tax_amount`, `discount_amount`, `total_amount`, `status`, `payment_status`, `payment_method`, `paid_at`, `notes`) VALUES
('ORD-20260905-0001', 4, 'Online', 'Delivery', '450 West End Ave, Apt 4B, Cityville', 71400.00, 0.00, 0.00, 71400.00, 'Delivered', 'Paid', 'Cash on Delivery', '2026-09-06 15:20:00', NULL),
('ORD-20260908-0001', 5, 'Online', 'Pickup', NULL, 449700.00, 0.00, 0.00, 449700.00, 'Pending', 'Unpaid', NULL, NULL, NULL),
('ORD-20260909-0001', NULL, 'POS', 'Pickup', NULL, 31200.00, 0.00, 0.00, 31200.00, 'Completed', 'Paid', 'Cash', '2026-09-09 12:05:00', 'Walk-in counter sale.');

-- 11. Insert Order Line Items
INSERT INTO `order_items` (`order_id`, `product_id`, `quantity`, `unit_price`) VALUES
('ORD-20260905-0001', 7, 1, 44700.00),
('ORD-20260905-0001', 8, 1, 26700.00),
('ORD-20260908-0001', 3, 1, 449700.00),
('ORD-20260909-0001', 9, 1, 17700.00),
('ORD-20260909-0001', 10, 1, 13500.00);
