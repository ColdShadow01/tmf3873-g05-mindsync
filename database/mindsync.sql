/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.19-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: mindsync_db
-- ------------------------------------------------------
-- Server version	10.11.19-MariaDB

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
-- Current Database: `mindsync_db`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `mindsync_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `mindsync_db`;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_items` (
  `order_item_id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`order_item_id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `shipping_fee` decimal(10,2) DEFAULT 0.00,
  `payment_method` enum('FPX','E-Wallet','Card','Bank Transfer') NOT NULL DEFAULT 'FPX',
  `payment_status` enum('Pending','Paid','Failed') NOT NULL DEFAULT 'Paid',
  `shipping_address` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`order_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `product_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `category` enum('Monthly Plan','Single Pack','Bulk Plan') NOT NULL,
  `form_level` enum('Form 4','Form 5','Form 4 & 5') NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image_url` varchar(255) DEFAULT 'assets/img/default-pack.png',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`product_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES
(1,'MindSync Monthly Subscription','Monthly Plan','Form 4 & 5','1 printed pocket pack every month + full KSSM web app access. Delivery included.',29.00,'assets/img/default-pack.png',1,'2026-12-10 06:56:34'),
(2,'Physics KSSM Pocket Pack','Single Pack','Form 4','Concise Form 4 Physics KSSM notes, formulas, common mistakes & quick checks.',14.90,'assets/img/default-pack.png',1,'2026-12-10 06:56:34'),
(3,'Chemistry KSSM Pocket Pack','Single Pack','Form 4','Concise Form 4 Chemistry KSSM notes vetted by teachers & top SPM scorers.',14.90,'assets/img/default-pack.png',1,'2026-12-10 06:56:34'),
(4,'Additional Mathematics Pocket Pack','Single Pack','Form 5','Exam-focused Form 5 Add Maths formulas and step-by-step concepts.',14.90,'assets/img/default-pack.png',1,'2026-12-10 06:56:34'),
(5,'Sejarah SPM Pocket Pack','Single Pack','Form 5','High-yield Form 5 Sejarah KSSM timeline and essay key points.',14.90,'assets/img/default-pack.png',1,'2026-12-10 06:56:34'),
(6,'School & Tuition Bulk Plan (Per Student)','Bulk Plan','Form 4 & 5','Bulk printed packs + web app accounts for groups of 30+ students.',22.00,'assets/img/default-pack.png',1,'2026-12-10 06:56:34');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('member','admin') NOT NULL DEFAULT 'member',
  `form_level` enum('Form 4','Form 5','Parent','Coordinator','Admin') DEFAULT 'Form 5',
  `phone_no` varchar(20) DEFAULT NULL,
  `shipping_address` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;
--
-- Seeded Users (1 Admin + 3 Members)
--
INSERT INTO `users` (`user_id`, `full_name`, `email`, `password_hash`, `role`, `form_level`, `phone_no`, `shipping_address`) VALUES
(1, 'Admin MindSync', 'admin@mindsync.my', '$2y$12$uax1ciFFx3/jX5ICkyuGHep8Ni7.NNrlTRL1OkgTWkPWl3xqIpiE.', 'admin', 'Admin', '012-3456789', 'Lot 12, Jalan Song, 93350 Kuching, Sarawak'),
(2, 'Aina Sofea', 'aina@student.my', '$2y$12$BTR0LxFdVTx7X6uXtYWQGOv8f6uY.Gey3lOQXGfzDVjREfi8VJbay', 'member', 'Form 5', '013-8812345', 'No. 45, Taman Desa Ilmu, 94300 Kota Samarahan, Sarawak'),
(3, 'Daniel Hakim', 'daniel@student.my', '$2y$12$BTR0LxFdVTx7X6uXtYWQGOv8f6uY.Gey3lOQXGfzDVjREfi8VJbay', 'member', 'Form 4', '014-6629876', '18 Lorong Tabuan Jaya, 93350 Kuching, Sarawak'),
(4, 'Puan Faridah', 'faridah@parent.my', '$2y$12$BTR0LxFdVTx7X6uXtYWQGOv8f6uY.Gey3lOQXGfzDVjREfi8VJbay', 'member', 'Parent', '019-8175432', 'No. 8, Jalan Batu Kawa, 93250 Kuching, Sarawak');

--
-- Seeded Orders (12 orders across Oct, Nov, and Dec 2026)
--
INSERT INTO `orders` (`order_id`, `user_id`, `total_amount`, `shipping_fee`, `payment_method`, `payment_status`, `shipping_address`, `created_at`) VALUES
(1, 2, 34.80, 5.00, 'FPX', 'Paid', 'No. 45, Taman Desa Ilmu, 94300 Kota Samarahan, Sarawak', '2026-10-04 10:15:00'),
(2, 3, 29.00, 0.00, 'E-Wallet', 'Paid', '18 Lorong Tabuan Jaya, 93350 Kuching, Sarawak', '2026-10-15 14:30:00'),
(3, 4, 49.70, 5.00, 'Card', 'Paid', 'No. 8, Jalan Batu Kawa, 93250 Kuching, Sarawak', '2026-10-28 09:45:00'),
(4, 2, 29.00, 0.00, 'FPX', 'Paid', 'No. 45, Taman Desa Ilmu, 94300 Kota Samarahan, Sarawak', '2026-11-10 16:20:00'),
(5, 4, 44.00, 0.00, 'Bank Transfer', 'Paid', 'No. 8, Jalan Batu Kawa, 93250 Kuching, Sarawak', '2026-11-18 11:10:00'),
(6, 3, 34.80, 5.00, 'E-Wallet', 'Paid', '18 Lorong Tabuan Jaya, 93350 Kuching, Sarawak', '2026-11-25 19:05:00'),
(7, 2, 19.90, 5.00, 'FPX', 'Paid', 'No. 45, Taman Desa Ilmu, 94300 Kota Samarahan, Sarawak', '2026-12-01 08:50:00'),
(8, 4, 43.90, 0.00, 'Card', 'Paid', 'No. 8, Jalan Batu Kawa, 93250 Kuching, Sarawak', '2026-12-05 13:40:00'),
(9, 3, 34.80, 5.00, 'E-Wallet', 'Paid', '18 Lorong Tabuan Jaya, 93350 Kuching, Sarawak', '2026-12-08 17:15:00'),
(10, 2, 34.80, 5.00, 'FPX', 'Paid', 'No. 45, Taman Desa Ilmu, 94300 Kota Samarahan, Sarawak', '2026-12-10 12:00:00'),
(11, 4, 29.00, 0.00, 'FPX', 'Paid', 'No. 8, Jalan Batu Kawa, 93250 Kuching, Sarawak', '2026-12-12 15:30:00'),
(12, 2, 34.80, 5.00, 'E-Wallet', 'Pending', 'No. 45, Taman Desa Ilmu, 94300 Kota Samarahan, Sarawak', '2026-12-13 10:45:00');

--
-- Seeded Order Items (18 rows matching orders 1–12 and products 1–6)
--
INSERT INTO `order_items` (`order_item_id`, `order_id`, `product_id`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 2, 1, 14.90, 14.90),
(2, 1, 3, 1, 14.90, 14.90),
(3, 2, 1, 1, 29.00, 29.00),
(4, 3, 4, 2, 14.90, 29.80),
(5, 3, 5, 1, 14.90, 14.90),
(6, 4, 1, 1, 29.00, 29.00),
(7, 5, 6, 2, 22.00, 44.00),
(8, 6, 2, 1, 14.90, 14.90),
(9, 6, 5, 1, 14.90, 14.90),
(10, 7, 4, 1, 14.90, 14.90),
(11, 8, 1, 1, 29.00, 29.00),
(12, 8, 3, 1, 14.90, 14.90),
(13, 9, 3, 2, 14.90, 29.80),
(14, 10, 5, 1, 14.90, 14.90),
(15, 10, 2, 1, 14.90, 14.90),
(16, 11, 1, 1, 29.00, 29.00),
(17, 12, 4, 1, 14.90, 14.90),
(18, 12, 3, 1, 14.90, 14.90);

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-10 14:56:51

ALTER TABLE orders
  MODIFY payment_status ENUM('Pending','Paid','Failed','Cancelled') NOT NULL DEFAULT 'Paid';

ALTER TABLE users
  ADD COLUMN subscription_status ENUM('None','Active','Paused','Cancelled') NOT NULL DEFAULT 'None' AFTER role,
  ADD COLUMN account_status ENUM('Active','Deleted') NOT NULL DEFAULT 'Active' AFTER subscription_status;

-- Mark seeded members who already bought the Monthly Plan as Active
UPDATE users SET subscription_status = 'Active' WHERE user_id IN (2, 3, 4);
