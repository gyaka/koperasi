-- MySQL dump 10.13  Distrib 8.0.40, for Win64 (x86_64)
--
-- Host: localhost    Database: koperasi_sekolah
-- ------------------------------------------------------
-- Server version	8.0.40

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_logs_user` (`user_id`),
  KEY `idx_activity_logs_date` (`created_at`),
  CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (1,2,'register','New user registered: user','::1','2025-07-14 00:36:14'),(2,2,'logout','User logged out','::1','2025-07-14 00:44:39'),(3,1,'logout','User logged out','::1','2025-07-14 01:01:33'),(4,1,'complete_sale','Completed sale: TRX20250714031215758','::1','2025-07-14 01:12:15'),(5,1,'logout','User logged out','::1','2025-07-14 01:24:27'),(6,2,'logout','User logged out','::1','2025-07-14 01:26:02'),(7,1,'add_user','Added user: users','::1','2025-07-14 01:27:57'),(8,1,'logout','User logged out','::1','2025-07-14 01:28:00'),(9,3,'logout','User logged out','::1','2025-07-14 01:28:43'),(10,1,'logout','User logged out','::1','2025-07-14 01:39:47'),(11,2,'logout','User logged out','::1','2025-07-14 01:47:41'),(12,1,'logout','User logged out','::1','2025-07-14 01:48:01'),(13,2,'logout','User logged out','::1','2025-07-14 01:51:54'),(14,1,'logout','User logged out','::1','2025-07-14 01:52:27'),(15,3,'logout','User logged out','::1','2025-07-14 01:53:19'),(16,2,'logout','User logged out','::1','2025-07-14 01:54:34'),(17,3,'logout','User logged out','::1','2025-07-14 02:01:56'),(18,2,'logout','User logged out','::1','2025-07-14 02:04:41'),(19,1,'logout','User logged out','::1','2025-07-14 02:06:38'),(20,3,'logout','User logged out','::1','2025-07-14 02:13:45'),(21,1,'logout','User logged out','::1','2025-09-17 01:00:31'),(22,3,'logout','User logged out','::1','2025-09-17 01:01:13'),(23,2,'logout','User logged out','::1','2025-09-17 01:04:38'),(24,3,'logout','User logged out','::1','2025-09-17 01:05:49');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text,
  `barcode` varchar(20) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock_quantity` int NOT NULL DEFAULT '0',
  `min_stock` int DEFAULT '10',
  `category` varchar(50) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `barcode` (`barcode`),
  KEY `idx_products_barcode` (`barcode`),
  KEY `idx_products_category` (`category`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'Buku Tulis A4','Buku tulis ukuran A4 60 lembar','KP000001',5000.00,100,10,'Stationery','active','2025-07-14 00:30:45','2025-07-14 00:30:45'),(2,'Pulpen Biru','Pulpen biru standar','KP000002',3000.00,150,10,'Stationery','active','2025-07-14 00:30:45','2025-07-14 00:30:45'),(3,'Pensil 2B','Pensil 2B untuk ujian','KP000003',2000.00,200,10,'Stationery','active','2025-07-14 00:30:45','2025-07-14 00:30:45'),(4,'Penghapus','Penghapus putih','KP000004',1500.00,100,10,'Stationery','active','2025-07-14 00:30:45','2025-07-14 00:30:45'),(5,'Rautan Pensil','Rautan pensil manual','KP000005',2500.00,80,10,'Stationery','active','2025-07-14 00:30:45','2025-07-14 00:30:45'),(6,'Snack Ringan','Snack ringan berbagai rasa','KP000006',2000.00,50,10,'Food','active','2025-07-14 00:30:45','2025-07-14 00:30:45'),(7,'Minuman Botol','Minuman botol 500ml','KP000007',3000.00,75,10,'Beverage','active','2025-07-14 00:30:45','2025-07-14 00:30:45'),(8,'Tissue','Tissue wajah 1 pack','KP000008',5000.00,-70,10,'Hygiene','active','2025-07-14 00:30:45','2025-07-14 01:12:15'),(9,'Masker','Masker sekali pakai','KP000009',1000.00,200,10,'Hygiene','active','2025-07-14 00:30:45','2025-07-14 00:30:45'),(10,'Hand Sanitizer','Hand sanitizer 100ml','KP000010',8000.00,40,10,'Hygiene','active','2025-07-14 00:30:45','2025-07-14 00:30:45');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_items`
--

DROP TABLE IF EXISTS `sales_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `sales_record_id` int NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `sales_record_id` (`sales_record_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `sales_items_ibfk_1` FOREIGN KEY (`sales_record_id`) REFERENCES `sales_records` (`id`),
  CONSTRAINT `sales_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_items`
--

LOCK TABLES `sales_items` WRITE;
/*!40000 ALTER TABLE `sales_items` DISABLE KEYS */;
INSERT INTO `sales_items` VALUES (1,1,8,130,5000.00,650000.00,'2025-07-14 01:12:15');
/*!40000 ALTER TABLE `sales_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_records`
--

DROP TABLE IF EXISTS `sales_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_records` (
  `id` int NOT NULL AUTO_INCREMENT,
  `transaction_number` varchar(20) NOT NULL,
  `cashier_id` int NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','card','transfer') DEFAULT 'cash',
  `payment_amount` decimal(10,2) NOT NULL,
  `change_amount` decimal(10,2) DEFAULT '0.00',
  `status` enum('completed','cancelled') DEFAULT 'completed',
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transaction_number` (`transaction_number`),
  KEY `idx_sales_records_date` (`created_at`),
  KEY `idx_sales_records_cashier` (`cashier_id`),
  CONSTRAINT `sales_records_ibfk_1` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_records`
--

LOCK TABLES `sales_records` WRITE;
/*!40000 ALTER TABLE `sales_records` DISABLE KEYS */;
INSERT INTO `sales_records` VALUES (1,'TRX20250714031215758',1,650000.00,'card',650000.00,0.00,'completed','123','2025-07-14 01:12:15');
/*!40000 ALTER TABLE `sales_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_movements` (
  `id` int NOT NULL AUTO_INCREMENT,
  `product_id` int NOT NULL,
  `movement_type` enum('in','out','adjustment') NOT NULL,
  `quantity` int NOT NULL,
  `previous_stock` int NOT NULL,
  `new_stock` int NOT NULL,
  `reference_number` varchar(50) DEFAULT NULL,
  `notes` text,
  `created_by` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  KEY `idx_stock_movements_product` (`product_id`),
  KEY `idx_stock_movements_date` (`created_at`),
  CONSTRAINT `stock_movements_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `stock_movements_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_movements`
--

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
INSERT INTO `stock_movements` VALUES (1,8,'out',130,60,-70,'TRX20250714031215758','Sale transaction',1,'2025-07-14 01:12:15');
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `role` enum('administrator','teacher','student') NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','$2y$10$xAasyF9Hqq8QrFYnsCdJoeqaJKVaLWSzCOOO.DBKRTsSIhq.NHB66','System Administrator','admin@koperasi.com','administrator','active','2025-07-14 00:30:45','2025-09-17 00:56:42'),(2,'user','$2y$10$xAasyF9Hqq8QrFYnsCdJoeqaJKVaLWSzCOOO.DBKRTsSIhq.NHB66','users','user@gmail.com','student','active','2025-07-14 00:36:14','2025-09-17 00:56:42'),(3,'users','$2y$10$xAasyF9Hqq8QrFYnsCdJoeqaJKVaLWSzCOOO.DBKRTsSIhq.NHB66','users','user@gmail.com','teacher','active','2025-07-14 01:27:57','2025-09-17 00:56:42');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-01-14 15:55:06
