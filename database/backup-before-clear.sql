-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: zestflow_db
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `appointments`
--

DROP TABLE IF EXISTS `appointments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `appointments` (
  `appointment_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `device_type` varchar(100) NOT NULL,
  `device_model` varchar(150) NOT NULL,
  `issue_description` text NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `status` enum('Pending','Confirmed','Cancelled','Completed') NOT NULL DEFAULT 'Pending',
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`appointment_id`),
  KEY `idx_appointments_customer` (`customer_id`),
  KEY `idx_appointments_date_status` (`appointment_date`,`status`),
  CONSTRAINT `fk_appointments_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appointments`
--

LOCK TABLES `appointments` WRITE;
/*!40000 ALTER TABLE `appointments` DISABLE KEYS */;
INSERT INTO `appointments` VALUES (1,4,'Laptop','Dell XPS 15 9500','Laptop overheats under light load and turns off abruptly after 15 minutes.','2026-09-02','10:00:00','Confirmed','Intake scheduled with Technician Alex.','2026-09-14 05:10:56','2026-09-14 05:10:56'),(2,5,'Desktop Gaming PC','Custom Rig (Ryzen 7, RTX 3080)','Artifacts appearing on screen during boot; system crashes to blue screen on gaming.','2026-09-02','11:30:00','Confirmed','Bring GPU and power cord.','2026-09-14 05:10:56','2026-09-14 05:10:56'),(3,6,'Laptop','MacBook Air M1 2020','Display glass cracked at corner, no backlight after drop.','2026-09-03','14:00:00','Pending',NULL,'2026-09-14 05:10:56','2026-09-14 05:10:56');
/*!40000 ALTER TABLE `appointments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory`
--

DROP TABLE IF EXISTS `inventory`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory` (
  `item_id` int(11) NOT NULL AUTO_INCREMENT,
  `part_sku` varchar(50) NOT NULL,
  `part_name` varchar(150) NOT NULL,
  `category` varchar(100) NOT NULL,
  `cost_price` decimal(10,2) NOT NULL,
  `selling_price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `min_threshold` int(11) NOT NULL DEFAULT 5,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`item_id`),
  UNIQUE KEY `part_sku` (`part_sku`),
  KEY `idx_inventory_sku` (`part_sku`),
  KEY `idx_inventory_category` (`category`),
  KEY `idx_inventory_quantity` (`quantity`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory`
--

LOCK TABLES `inventory` WRITE;
/*!40000 ALTER TABLE `inventory` DISABLE KEYS */;
INSERT INTO `inventory` VALUES (1,'NVME-1TB-980','Samsung 980 Pro 1TB NVMe PCIe 4.0 SSD','Storage',65.00,95.00,25,5,'2026-09-14 05:10:56','2026-09-14 05:10:56'),(2,'SATA-500GB-MX','Crucial MX500 500GB 2.5 Inch SATA SSD','Storage',28.00,45.00,30,8,'2026-09-14 05:10:56','2026-09-14 05:10:56'),(3,'RAM-DDR4-16G','Kingston Fury Beast 16GB DDR4 3200MHz','RAM',30.00,52.00,39,10,'2026-09-14 05:10:56','2026-09-14 06:25:10'),(4,'RAM-DDR5-16G','Corsair Vengeance 16GB DDR5 5600MHz','RAM',45.00,75.00,20,5,'2026-09-14 05:10:56','2026-09-14 05:10:56'),(5,'DISP-156-FHD','15.6 Inch IPS 144Hz FHD Laptop Display Panel','Display',55.00,110.00,12,3,'2026-09-14 05:10:56','2026-09-14 05:10:56'),(6,'DISP-140-FHD','14.0 Inch Slim LED FHD Laptop Display Panel','Display',48.00,95.00,14,4,'2026-09-14 05:10:56','2026-10-05 11:12:27'),(7,'BAT-DELL-56W','Dell XPS 13/15 56Wh OEM Replacement Battery','Battery',35.00,68.00,18,5,'2026-09-14 05:10:56','2026-09-14 05:10:56'),(8,'FAN-GPU-90MM','Dual 90mm Hydro-Bearing GPU Cooler Fan Set','Cooling',12.00,28.00,35,8,'2026-09-14 05:10:56','2026-09-14 05:10:56'),(9,'PSU-750W-GLD','Seasonic Focus 750W 80+ Gold Modular PSU','Power Supply',70.00,120.00,14,4,'2026-09-14 05:10:56','2026-09-14 05:10:56'),(10,'TP-MX4-4G','Arctic MX-4 High-Performance Thermal Paste (4g)','Thermal Paste',4.00,12.00,50,15,'2026-09-14 05:10:56','2026-09-14 05:10:56');
/*!40000 ALTER TABLE `inventory` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoices` (
  `invoice_id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(30) NOT NULL,
  `job_id` varchar(30) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `labor_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `parts_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('Unpaid','Paid','Partial','Cancelled') NOT NULL DEFAULT 'Unpaid',
  `payment_method` enum('Cash','Credit Card','Debit Card','Bank Transfer','Online') DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`invoice_id`),
  UNIQUE KEY `invoice_number` (`invoice_number`),
  UNIQUE KEY `job_id` (`job_id`),
  KEY `idx_invoices_customer` (`customer_id`),
  KEY `idx_invoices_status` (`payment_status`),
  KEY `idx_invoices_date` (`created_at`),
  CONSTRAINT `fk_invoices_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_invoices_job` FOREIGN KEY (`job_id`) REFERENCES `job_cards` (`job_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (1,'INV-20260901-0001','JOB-20260901-0001',4,45.00,12.00,0.00,0.00,57.00,'Paid','Credit Card','2026-09-01 07:30:00','Thermal overhaul service completed with 90-day warranty.','2026-09-14 05:10:57','2026-09-14 05:10:57'),(2,'INV-20260913-3517','JOB-20260913-B4A0',4,45.00,52.00,0.00,0.00,97.00,'Paid','Cash','2026-09-14 06:58:21',NULL,'2026-09-14 06:25:12','2026-09-14 06:58:21');
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_cards`
--

DROP TABLE IF EXISTS `job_cards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_cards` (
  `job_id` varchar(30) NOT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `customer_id` int(11) NOT NULL,
  `technician_id` int(11) DEFAULT NULL,
  `device_type` varchar(100) NOT NULL,
  `device_brand` varchar(100) NOT NULL,
  `device_model` varchar(150) NOT NULL,
  `serial_number` varchar(100) NOT NULL,
  `physical_condition` text NOT NULL,
  `reported_issue` text NOT NULL,
  `diagnostic_notes` text DEFAULT NULL,
  `labor_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `estimated_cost` decimal(10,2) DEFAULT NULL,
  `status` enum('Received','Diagnostic','Awaiting Approval','In-Repair','Ready for Pickup','Completed','Cancelled') NOT NULL DEFAULT 'Received',
  `customer_approved` tinyint(1) NOT NULL DEFAULT 0,
  `technician_commission` decimal(10,2) DEFAULT NULL,
  `received_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`job_id`),
  KEY `fk_job_cards_appointment` (`appointment_id`),
  KEY `idx_job_cards_customer` (`customer_id`),
  KEY `idx_job_cards_technician` (`technician_id`),
  KEY `idx_job_cards_status` (`status`),
  KEY `idx_job_cards_serial` (`serial_number`),
  KEY `idx_job_cards_date` (`received_at`),
  CONSTRAINT `fk_job_cards_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_job_cards_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_job_cards_technician` FOREIGN KEY (`technician_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_cards`
--

LOCK TABLES `job_cards` WRITE;
/*!40000 ALTER TABLE `job_cards` DISABLE KEYS */;
INSERT INTO `job_cards` VALUES ('JOB-20260901-0001',1,4,2,'Laptop','Dell','XPS 15 9500','SN-DELL-8849201','Minor scratches on aluminum top cover, rubber feet worn.','System throttles and abruptly shuts down under CPU load.','Dried thermal paste, heavy dust blocking exhaust heatsinks. Replaced thermal compound with Arctic MX-4 and performed full ultrasonic heatsink clean.',45.00,57.00,'Ready for Pickup',1,NULL,'2026-09-01 03:45:00','2026-09-01 07:15:00','2026-09-14 05:10:56'),('JOB-20260901-0002',2,5,3,'Desktop Gaming PC','Custom PC','Ryzen 7 / RTX 3080','SN-CUST-7731904','Tempered glass side panel intact. Dust accumulation in front radiator.','Display artifacts and random BSOD during GPU heavy load.','Primary GPU fan bearing failed, causing VRAM thermal throttling at 105C. Replacing dual GPU fan assembly and re-pasting GPU core.',55.00,95.00,'In-Repair',1,NULL,'2026-09-01 05:00:00',NULL,'2026-09-14 05:10:56'),('JOB-20260901-0003',NULL,6,2,'Laptop','Lenovo','ThinkPad T14 Gen 2','SN-LEN-4491023','Clean condition, company asset tag removed.','Windows fails to boot, displays \"2100: Detection error on Storage Device\".','NVMe SSD failing SMART health check. Controller intermittent.',45.00,140.00,'Awaiting Approval',0,NULL,'2026-09-01 06:15:00',NULL,'2026-10-05 11:12:36'),('JOB-20260913-B4A0',NULL,4,3,'Laptop','HP','Pavilion 15','SN-TEST-0001','Minor scuffs','Keyboard some keys not working','Keyboard ribbon cable faulty, replaced RAM as preventive upgrade.',45.00,97.00,'Completed',1,5.63,'2026-09-14 06:23:22','2026-09-14 06:25:12','2026-09-14 06:25:12'),('JOB-20260914-3524',NULL,4,2,'Laptop','Acer','Swift 3','SN-TEST-0002','Fine','Battery drains fast',NULL,45.00,45.00,'Awaiting Approval',0,NULL,'2026-09-14 07:05:35',NULL,'2026-09-14 07:05:36');
/*!40000 ALTER TABLE `job_cards` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_parts`
--

DROP TABLE IF EXISTS `job_parts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_parts` (
  `job_part_id` int(11) NOT NULL AUTO_INCREMENT,
  `job_id` varchar(30) NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) GENERATED ALWAYS AS (`quantity` * `unit_price`) STORED,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`job_part_id`),
  KEY `idx_job_parts_job` (`job_id`),
  KEY `idx_job_parts_item` (`item_id`),
  CONSTRAINT `fk_job_parts_item` FOREIGN KEY (`item_id`) REFERENCES `inventory` (`item_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_job_parts_job` FOREIGN KEY (`job_id`) REFERENCES `job_cards` (`job_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_parts`
--

LOCK TABLES `job_parts` WRITE;
/*!40000 ALTER TABLE `job_parts` DISABLE KEYS */;
INSERT INTO `job_parts` VALUES (1,'JOB-20260901-0001',10,1,12.00,12.00,'2026-09-14 05:10:57'),(2,'JOB-20260901-0002',8,1,28.00,28.00,'2026-09-14 05:10:57'),(3,'JOB-20260901-0002',10,1,12.00,12.00,'2026-09-14 05:10:57'),(4,'JOB-20260913-B4A0',3,1,52.00,52.00,'2026-09-14 06:25:10'),(5,'JOB-20260901-0003',6,1,95.00,95.00,'2026-10-05 11:12:27');
/*!40000 ALTER TABLE `job_parts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_items` (
  `order_item_id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` varchar(30) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) GENERATED ALWAYS AS (`quantity` * `unit_price`) STORED,
  PRIMARY KEY (`order_item_id`),
  KEY `idx_order_items_order` (`order_id`),
  KEY `idx_order_items_product` (`product_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
INSERT INTO `order_items` VALUES (1,'ORD-20260905-0001',7,1,149.00,149.00),(2,'ORD-20260905-0001',8,1,89.00,89.00),(3,'ORD-20260908-0001',3,1,1499.00,1499.00),(4,'ORD-20260909-0001',9,1,59.00,59.00),(5,'ORD-20260909-0001',10,1,45.00,45.00),(6,'ORD-20260913-23FC',7,2,149.00,298.00),(7,'ORD-20260913-2B61',9,1,59.00,59.00),(8,'ORD-20261005-5CD5',24,1,1599.00,1599.00);
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orders` (
  `order_id` varchar(30) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `channel` enum('Online','POS') NOT NULL DEFAULT 'Online',
  `fulfillment_type` enum('Pickup','Delivery') NOT NULL DEFAULT 'Pickup',
  `shipping_address` text DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('Pending','Processing','Ready for Pickup','Shipped','Delivered','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `payment_status` enum('Unpaid','Paid') NOT NULL DEFAULT 'Unpaid',
  `payment_method` enum('Cash','Cash on Delivery') DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`order_id`),
  KEY `idx_orders_customer` (`customer_id`),
  KEY `idx_orders_status` (`status`),
  KEY `idx_orders_channel` (`channel`),
  KEY `idx_orders_date` (`created_at`),
  CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES ('ORD-20260905-0001',4,'Online','Delivery','450 West End Ave, Apt 4B, Cityville',238.00,0.00,0.00,238.00,'Delivered','Paid','Cash on Delivery','2026-09-06 09:50:00',NULL,'2026-09-14 05:10:57','2026-09-14 05:10:57'),('ORD-20260908-0001',5,'Online','Pickup',NULL,1499.00,0.00,0.00,1499.00,'Pending','Unpaid',NULL,NULL,NULL,'2026-09-14 05:10:57','2026-09-14 05:10:57'),('ORD-20260909-0001',NULL,'POS','Pickup',NULL,104.00,0.00,0.00,104.00,'Completed','Paid','Cash','2026-09-09 06:35:00','Walk-in counter sale.','2026-09-14 05:10:57','2026-09-14 05:10:57'),('ORD-20260913-23FC',4,'Online','Pickup',NULL,298.00,0.00,0.00,298.00,'Pending','Unpaid','Cash on Delivery',NULL,NULL,'2026-09-14 06:21:20','2026-09-14 06:21:20'),('ORD-20260913-2B61',NULL,'POS','Pickup',NULL,59.00,0.00,0.00,59.00,'Completed','Paid','Cash','2026-09-14 06:26:10',NULL,'2026-09-14 06:26:10','2026-09-14 06:26:10'),('ORD-20261005-5CD5',NULL,'POS','Pickup',NULL,1599.00,0.00,0.00,1599.00,'Completed','Paid','Cash','2026-10-05 11:17:33',NULL,'2026-10-05 11:17:33','2026-10-05 11:17:33');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payout_requests`
--

DROP TABLE IF EXISTS `payout_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payout_requests` (
  `payout_id` int(11) NOT NULL AUTO_INCREMENT,
  `technician_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('Pending','Approved','Paid','Rejected') NOT NULL DEFAULT 'Pending',
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_at` timestamp NULL DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  PRIMARY KEY (`payout_id`),
  KEY `idx_payout_requests_technician` (`technician_id`),
  KEY `idx_payout_requests_status` (`status`),
  CONSTRAINT `fk_payout_requests_technician` FOREIGN KEY (`technician_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payout_requests`
--

LOCK TABLES `payout_requests` WRITE;
/*!40000 ALTER TABLE `payout_requests` DISABLE KEYS */;
INSERT INTO `payout_requests` VALUES (1,3,5.63,'Paid','2026-09-14 06:25:53','2026-09-14 06:25:53','Paid via bank transfer');
/*!40000 ALTER TABLE `payout_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `product_id` int(11) NOT NULL AUTO_INCREMENT,
  `sku` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `category` varchar(100) NOT NULL,
  `brand` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `image_path` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`product_id`),
  UNIQUE KEY `sku` (`sku`),
  KEY `idx_products_sku` (`sku`),
  KEY `idx_products_category` (`category`),
  KEY `idx_products_active` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'LAP-ZF-PRO14','ZestBook Pro 14\" (Core i7, 16GB RAM, 512GB SSD)','Laptop','ZestFlow','A slim 14-inch aluminum-body laptop built for everyday productivity, with a crisp FHD IPS display and all-day battery life.',1099.00,12,'products/zestbook-pro-14-core-i7-16gb-ram-512gb-ssd.webp',1,'2026-09-14 05:10:57','2026-10-03 13:51:47'),(2,'LAP-DELL-XPS13','Dell XPS 13 Plus (Core i5, 16GB RAM, 512GB SSD)','Laptop','Dell','Compact premium ultrabook with a InfinityEdge display and a seamless glass haptic trackpad.',1299.00,8,'products/dell-xps-13-plus-core-i5-16gb-ram-512gb-ssd.webp',1,'2026-09-14 05:10:57','2026-10-03 13:51:46'),(3,'LAP-ASUS-ROG16','ASUS ROG Strix G16 Gaming Laptop (RTX 4060)','Laptop','ASUS','16-inch 165Hz gaming laptop with RTX 4060 graphics and advanced cooling for competitive frame rates.',1499.00,6,'products/asus-rog-strix-g16-gaming-laptop-rtx-4060.webp',1,'2026-09-14 05:10:57','2026-10-03 13:51:45'),(4,'DSK-ZF-BUILD01','ZestFlow Builder Desktop (Ryzen 5, RTX 3060, 16GB)','Desktop','ZestFlow','Pre-built gaming & creator desktop tower, upgrade-ready with tool-free side panel access.',999.00,5,'products/zestflow-builder-desktop-ryzen-5-rtx-3060-16gb.webp',1,'2026-09-14 05:10:57','2026-10-03 13:51:48'),(5,'DSK-CUSTOM-WS01','Custom Workstation Tower (Core i9, 32GB, RTX 4070)','Desktop','Custom Build','High-performance workstation tower for 3D rendering, video editing, and heavy multitasking.',2199.00,3,'products/custom-workstation-tower-core-i9-32gb-rtx-4070.webp',1,'2026-09-14 05:10:57','2026-10-03 13:51:45'),(6,'MON-LG-27QHD','27\" QHD 165Hz Gaming Monitor','Monitor','LG','IPS panel with 1ms response time, HDR10 support, and adjustable ergonomic stand.',249.00,20,'products/27-qhd-165hz-gaming-monitor.webp',1,'2026-09-14 05:10:57','2026-10-03 13:51:44'),(7,'STO-SSNG-980P2T','Samsung 980 Pro 2TB NVMe PCIe 4.0 SSD','Storage','Samsung','Blazing-fast NVMe storage upgrade for laptops and desktops, up to 7000MB/s read speeds.',149.00,28,'products/samsung-980-pro-2tb-nvme-pcie-4-0-ssd.webp',1,'2026-09-14 05:10:57','2026-10-03 13:51:47'),(8,'RAM-CORS-32DDR5','Corsair Vengeance 32GB (2x16GB) DDR5 5600MHz Kit','RAM','Corsair','High-speed DDR5 memory kit for modern desktop platforms, plug-and-play with XMP profiles.',89.00,25,'products/corsair-vengeance-32gb-2x16gb-ddr5-5600mhz-kit.webp',1,'2026-09-14 05:10:57','2026-10-03 13:51:45'),(9,'ACC-LOGI-COMBO','Mechanical RGB Keyboard & Mouse Combo','Accessory','Logitech','Hot-swappable mechanical keyboard paired with a lightweight 16000 DPI RGB gaming mouse.',59.00,39,'products/mechanical-rgb-keyboard-mouse-combo.webp',1,'2026-09-14 05:10:57','2026-10-03 14:05:49'),(10,'ACC-ANKER-DOCK','USB-C 10-in-1 Docking Station','Accessory','Anker','Expand any laptop with HDMI, Ethernet, SD card reader, and 100W Power Delivery pass-through.',45.00,35,'products/usb-c-10-in-1-docking-station.webp',1,'2026-09-14 05:10:57','2026-10-03 14:09:13'),(11,'LAP-LEN-IDEA5','Lenovo IdeaPad 5 (Ryzen 7, 16GB RAM, 1TB SSD)','Laptop','Lenovo','Versatile 15-inch laptop with a bright IPS display, fast Ryzen processing, and generous storage for work and study.',899.00,9,'products/lenovo-ideapad-5-ryzen-7-16gb-ram-1tb-ssd.webp',1,'2026-09-25 11:14:12','2026-10-03 13:51:46'),(12,'LAP-HP-ENVY14','HP Envy 14 (Core Ultra 7, 16GB RAM, 1TB SSD)','Laptop','HP','Premium productivity laptop with a color-accurate display, fingerprint reader, and long-lasting battery.',1249.00,7,'products/hp-envy-14-core-ultra-7-16gb-ram-1tb-ssd.webp',1,'2026-09-25 11:14:12','2026-10-03 13:51:46'),(13,'DSK-DELL-OPT01','Dell OptiPlex Business Desktop (Core i5, 16GB, 512GB SSD)','Desktop','Dell','Reliable compact desktop for office applications, remote work, and everyday business workloads.',749.00,8,'products/dell-optiplex-business-desktop-core-i5-16gb-512gb-ssd.webp',1,'2026-09-25 11:14:12','2026-10-03 13:51:46'),(14,'MON-DELL-27FHD','Dell 27\" FHD ComfortView Monitor','Monitor','Dell','Slim-bezel Full HD monitor with eye-comfort technology and adjustable tilt for home or office setups.',179.00,15,'products/dell-27-fhd-comfortview-monitor.webp',1,'2026-09-25 11:14:12','2026-10-03 14:05:48'),(15,'MON-SAM-32UHD','Samsung 32\" 4K UHD Smart Monitor','Monitor','Samsung','Large 4K display with vivid colors, built-in streaming features, and USB-C connectivity.',399.00,10,'products/samsung-32-4k-uhd-smart-monitor.webp',1,'2026-09-25 11:14:12','2026-10-03 13:51:47'),(16,'STO-WD-BLUE1T','WD Blue 1TB SATA SSD','Storage','Western Digital','Dependable SATA solid-state storage for faster boot times and responsive everyday computing.',69.00,24,'products/wd-blue-1tb-sata-ssd.webp',1,'2026-09-25 11:14:12','2026-10-03 13:46:53'),(17,'STO-CRUC-P3P1T','Crucial P3 Plus 1TB NVMe SSD','Storage','Crucial','PCIe 4.0 NVMe drive offering quick game loads and efficient storage upgrades for compatible systems.',79.00,22,'products/crucial-p3-plus-1tb-nvme-ssd.webp',1,'2026-09-25 11:14:12','2026-10-03 13:46:52'),(18,'RAM-KING-16DDR4','Kingston Fury Beast 16GB DDR4 3200MHz Module','RAM','Kingston','Reliable DDR4 memory module for affordable desktop upgrades and smoother multitasking.',42.00,35,'products/kingston-fury-beast-16gb-ddr4-3200mhz-module.webp',1,'2026-09-25 11:14:12','2026-10-03 13:51:46'),(19,'RAM-GSKL-32DDR5','G.Skill Ripjaws 32GB (2x16GB) DDR5 6000MHz Kit','RAM','G.Skill','Low-latency DDR5 kit tuned for gaming, content creation, and high-performance desktop builds.',119.00,18,'products/g-skill-ripjaws-32gb-2x16gb-ddr5-6000mhz-kit.webp',1,'2026-09-25 11:14:12','2026-10-03 14:09:11'),(20,'ACC-LOGI-WEBCAM','Logitech Full HD USB Webcam','Accessory','Logitech','1080p webcam with automatic light correction and an integrated microphone for clear video calls.',49.00,28,'products/logitech-full-hd-usb-webcam.webp',1,'2026-09-25 11:14:12','2026-10-03 13:46:52'),(21,'LAP-ACER-SWIFT3','Acer Swift 3 (Core i5, 16GB RAM, 512GB SSD)','Laptop','Acer','Lightweight everyday laptop with a bright 14-inch display, fast solid-state storage, and dependable battery life.',799.00,10,'products/acer-swift-3-core-i5-16gb-ram-512gb-ssd.webp',1,'2026-09-25 11:14:12','2026-10-03 13:51:45'),(22,'LAP-MSI-KATANA15','MSI Katana 15 Gaming Laptop (Core i7, RTX 4060)','Laptop','MSI','Performance gaming laptop with a high-refresh display, RTX graphics, and advanced thermal cooling.',1399.00,5,'products/msi-katana-15-gaming-laptop-core-i7-rtx-4060.webp',1,'2026-09-25 11:14:12','2026-10-03 13:51:47'),(23,'DSK-HP-PAVILION','HP Pavilion Desktop (Core i7, 16GB, 1TB SSD)','Desktop','HP','Expandable home and office desktop with fast storage, integrated connectivity, and room for future upgrades.',849.00,7,'products/hp-pavilion-desktop-core-i7-16gb-1tb-ssd.webp',1,'2026-09-25 11:14:12','2026-10-03 13:51:46'),(24,'DSK-ASUS-ROG15','ASUS ROG Gaming Desktop (Ryzen 7, RTX 4060)','Desktop','ASUS','Ready-to-play gaming tower with powerful Ryzen performance, dedicated RTX graphics, and customizable lighting.',1599.00,3,'products/asus-rog-gaming-desktop-ryzen-7-rtx-4060.webp',1,'2026-09-25 11:14:12','2026-10-05 11:17:33'),(25,'MON-AOC-24G2','AOC 24\" Full HD 144Hz Gaming Monitor','Monitor','AOC','Fast 144Hz gaming monitor with adaptive sync, a responsive IPS panel, and an adjustable stand.',159.00,18,'products/aoc-24-full-hd-144hz-gaming-monitor.webp',1,'2026-09-25 11:14:12','2026-10-03 13:51:45'),(26,'MON-LG-34ULTRA','LG 34\" UltraWide QHD Monitor','Monitor','LG','Immersive ultrawide monitor with QHD resolution for multitasking, editing, and productivity.',449.00,8,'products/lg-34-ultrawide-qhd-monitor.webp',1,'2026-09-25 11:14:12','2026-10-03 13:46:52'),(27,'STO-SAND-SATA2T','SanDisk 2TB Portable SSD','Storage','SanDisk','Compact portable SSD with fast USB-C transfers for backups, media libraries, and travel.',139.00,16,'products/sandisk-2tb-portable-ssd.webp',1,'2026-09-25 11:14:12','2026-10-03 13:46:52'),(28,'STO-WD-BLACK2T','WD Black SN850X 2TB NVMe SSD','Storage','Western Digital','High-performance PCIe 4.0 NVMe drive built for demanding games, applications, and creative workloads.',169.00,14,'products/wd-black-sn850x-2tb-nvme-ssd.webp',1,'2026-09-25 11:14:12','2026-10-03 13:46:52'),(29,'RAM-CORS-16DDR4','Corsair Vengeance LPX 16GB DDR4 3200MHz Module','RAM','Corsair','Low-profile DDR4 memory module that delivers a simple and reliable upgrade for compatible desktops.',39.00,32,'products/corsair-vengeance-lpx-16gb-ddr4-3200mhz-module.webp',1,'2026-09-25 11:14:12','2026-10-03 13:51:45'),(30,'RAM-KING-64DDR5','Kingston Fury Beast 64GB (2x32GB) DDR5 5600MHz Kit','RAM','Kingston','Large-capacity DDR5 kit for demanding creative applications, virtual machines, and enthusiast builds.',159.00,12,'products/kingston-fury-beast-16gb-ddr4-3200mhz-module.webp',1,'2026-09-25 11:14:12','2026-10-03 14:09:13'),(31,'ACC-RAZER-BASILISK','Razer Basilisk V3 Gaming Mouse','Accessory','Razer','Ergonomic gaming mouse with customizable controls, precise tracking, and programmable RGB lighting.',69.00,26,'products/razer-basilisk-v3-gaming-mouse.webp',1,'2026-09-25 11:14:12','2026-10-03 13:46:52'),(32,'ACC-TP-LINK-WIFI6','TP-Link Wi-Fi 6 USB Adapter','Accessory','TP-Link','Dual-band Wi-Fi 6 adapter that adds fast, stable wireless connectivity to desktops and laptops.',35.00,30,'products/tp-link-wi-fi-6-usb-adapter.webp',1,'2026-09-25 11:14:12','2026-10-03 13:46:52');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `role_id` int(11) NOT NULL AUTO_INCREMENT,
  `role_name` varchar(50) NOT NULL,
  `role_description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `role_name` (`role_name`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Super Admin','Store Owner with complete administrative and financial reporting access','2026-09-14 05:10:56'),(2,'Technician','Service staff handling intake, diagnosis, repair, and parts management','2026-09-14 05:10:56'),(3,'Customer','Client with booking, tracking, and personal billing history access','2026-09-14 05:10:56');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_settings`
--

LOCK TABLES `system_settings` WRITE;
/*!40000 ALTER TABLE `system_settings` DISABLE KEYS */;
INSERT INTO `system_settings` VALUES ('base_labor_fee','45.00','Default baseline diagnostic & labor fee (USD)','2026-09-14 05:10:56'),('daily_appointment_limit','12','Maximum allowed booking slots per calendar day','2026-09-14 05:10:56'),('store_address','104 Silicon Valley Ave, Tech District, CA 94025','Physical repair shop address','2026-09-14 05:10:56'),('store_email','support@zestflow.com','Official support email address','2026-09-14 05:10:56'),('store_name','ZestFlow Hardware Care & Solutions','Store business name','2026-09-14 05:10:56'),('store_phone','+1 (555) 789-2345','Customer support hotline','2026-09-14 05:10:56'),('tax_rate','0','Sales tax percentage applied to shop orders (0 = no tax)','2026-09-14 05:10:56');
/*!40000 ALTER TABLE `system_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `role_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text DEFAULT NULL,
  `commission_rate` decimal(5,2) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_users_email` (`email`),
  KEY `idx_users_phone` (`phone`),
  KEY `idx_users_role` (`role_id`),
  CONSTRAINT `fk_users_roles` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,1,'Arthur Pendelton','admin@zestflow.com','$2y$10$6LZoDUI7f9k9Kptl2AprG.lqftL.Gvx1LOkbNezyAVuP6ehWsYNNW','+1 (555) 100-0001','742 Evergreen Terrace, Suite 10, Tech District',NULL,1,'2026-09-14 05:10:56','2026-09-14 05:10:56'),(2,2,'Alex Rivera','tech.alex@zestflow.com','$2y$10$6LZoDUI7f9k9Kptl2AprG.lqftL.Gvx1LOkbNezyAVuP6ehWsYNNW','+1 (555) 200-0002','1204 Pine Hill Rd, Tech District',15.00,1,'2026-09-14 05:10:56','2026-09-14 05:10:56'),(3,2,'Sarah Jenkins','tech.sarah@zestflow.com','$2y$10$6LZoDUI7f9k9Kptl2AprG.lqftL.Gvx1LOkbNezyAVuP6ehWsYNNW','+1 (555) 200-0003','88 Maple Grove Lane, Tech District',18.00,1,'2026-09-14 05:10:56','2026-09-14 07:03:11'),(4,3,'John Doe','john.doe@gmail.com','$2y$10$6LZoDUI7f9k9Kptl2AprG.lqftL.Gvx1LOkbNezyAVuP6ehWsYNNW','+1 (555) 300-0004','450 West End Ave, Apt 4B, Cityville',NULL,1,'2026-09-14 05:10:56','2026-09-14 05:10:56'),(5,3,'Jane Smith','jane.smith@yahoo.com','$2y$10$6LZoDUI7f9k9Kptl2AprG.lqftL.Gvx1LOkbNezyAVuP6ehWsYNNW','+1 (555) 300-0005','78 Oak Ridge Court, Cityville',NULL,1,'2026-09-14 05:10:56','2026-09-14 05:10:56'),(6,3,'Michael Brown','michael.brown@outlook.com','$2y$10$6LZoDUI7f9k9Kptl2AprG.lqftL.Gvx1LOkbNezyAVuP6ehWsYNNW','+1 (555) 300-0006','312 Elm Street, Metropolis',NULL,1,'2026-09-14 05:10:56','2026-09-14 05:10:56');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'zestflow_db'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-10-05 16:50:06
