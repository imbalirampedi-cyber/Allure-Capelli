-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: allure_capelli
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
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `category_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `description` text DEFAULT NULL,
  `parent_id` int(10) unsigned DEFAULT NULL COMMENT 'Self-reference for subcategories',
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_name` (`name`),
  KEY `idx_parent` (`parent_id`),
  CONSTRAINT `fk_cat_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`category_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Wigs','All types of wigs including lace front, full lace, u-part and headband wigs',NULL),(2,'Weaves','Hair weaves and bundles in all textures and lengths',NULL),(3,'Braiding Hair','Synthetic and human braiding hair for box braids, cornrows and twists',NULL),(4,'Accessories','Wig glue, wig caps, combs, edge control and hair care products',NULL),(5,'Lace Front Wigs','Lace front wigs only - pre-plucked and ready to wear',1),(6,'Full Lace Wigs','Full lace construction wigs for versatile styling',1),(7,'Synthetic Wigs','Affordable heat resistant synthetic wig styles',1),(9,'Hair Extensions',NULL,NULL),(10,'Hair Care',NULL,NULL),(11,'Styling Tools',NULL,NULL),(14,'Weaves & Bundles',NULL,NULL),(15,'Frontals & Closures',NULL,NULL),(16,'Hair Accessories',NULL,NULL),(17,'Beauty Products',NULL,NULL);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `listings`
--

DROP TABLE IF EXISTS `listings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `listings` (
  `listing_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `seller_id` int(10) unsigned NOT NULL,
  `category_id` int(10) unsigned NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(10,2) NOT NULL COMMENT 'Price in South African Rand ZAR',
  `hair_type` varchar(50) DEFAULT NULL COMMENT 'Human | Synthetic | Blend',
  `hair_length` varchar(20) DEFAULT NULL COMMENT 'Example: 18 inches',
  `condition_type` enum('new','like_new','good','fair') NOT NULL DEFAULT 'new',
  `status` enum('pending','active','sold','rejected') NOT NULL DEFAULT 'pending',
  `image_path` varchar(255) NOT NULL DEFAULT 'placeholder.jpg',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `condition` varchar(30) DEFAULT NULL,
  `whatsapp` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`listing_id`),
  KEY `idx_seller_id` (`seller_id`),
  KEY `idx_category_id` (`category_id`),
  KEY `idx_status` (`status`),
  KEY `idx_price` (`price`),
  CONSTRAINT `fk_listing_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_listing_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `listings`
--

LOCK TABLES `listings` WRITE;
/*!40000 ALTER TABLE `listings` DISABLE KEYS */;
INSERT INTO `listings` VALUES (1,2,1,'Lace Front Wig 18 inch Natural Black','Beautiful natural black lace front wig. Pre-plucked hairline with baby hairs. Adjustable straps at the back for a secure fit. Worn only once and in excellent condition. Comes in original packaging.',2500.00,'Human','18 inches','like_new','sold','wig1.jpg','2026-05-20 09:49:32',NULL,NULL),(2,2,2,'Brazilian Body Wave Weave 3 Bundles','Three bundles of premium Brazilian body wave hair. Lengths 16 18 and 20 inches. Natural black colour. Can be dyed and bleached. Tangle free and full from root to tip.',1800.00,'Human','16 to 20 inches','new','active','bundles1.jpg','2026-05-20 09:49:32',NULL,NULL),(3,2,3,'Kanekalon Braiding Hair x5 Packs Jet Black','Five packs of jet black Kanekalon braiding hair. Suitable for box braids cornrows and Senegalese twists. Lightweight soft and tangle free. Selling as a bundle at a discounted price.',520.00,'Synthetic','Extra long','new','active','bundles2.jpg','2026-05-20 09:49:32',NULL,NULL),(4,4,5,'HD Lace Front Wig 20 inch Dark Brown','Invisible HD lace front wig in a rich dark brown shade. 180 percent density for a full and natural look. Pre-bleached knots. Comes with a free wig cap.',2000.00,'Human','20 inches','new','active','wig2.jpg','2026-05-20 09:49:32',NULL,NULL),(5,4,1,'Short Bob Wig Straight Natural Blonde','Sleek straight bob wig in natural blonde. Heat resistant up to 180 degrees. Good for everyday wear. Light and comfortable. Adjustable strap inside.',280.00,'Synthetic','12 inches','good','active','wig3.jpg','2026-05-20 09:49:32',NULL,NULL),(6,13,2,'Deep Wave Lace Front Wig Human Hair','Model: 13x4 half lace\r\nApplicable people: Ladies\r\nProcessing technology: full hand weaving\r\nCan it be dyed: can be dyed\r\nHair material: real hair\r\nApplicable skin tone: any skin tone\r\nApplicable face shape: any face shape\r\nType of bangs: can be straight or oblique\r\nEfficacy: Hairdressing',1500.00,NULL,NULL,'new','active','listing_6a20641d7468c.png','2026-06-03 17:27:57','Like New','0742212919'),(7,14,9,'Deep Wave Women\'s Hair Extension Hair Bulk','Treatment Process: hand woven\r\nEfficacy: changing hair style\r\nColor:#1B,#4/27,#613,#BUG,#pink,#blue,#RED,#4,#27,#350,#30,#33,#99J,#2,#1 Jet black\r\nApplicable face type: any face type\r\nApplicable people: Ladies\r\nHair material: Human hair\r\nApplicable skin color: any skin color\r\nWig length: 12inch/30cm,14inch/35cm,16inch/40cm,18inch/45cm,20inch/50cm,22inch/55cm,24inch/60cm,26inch/65cm\r\nStyle: Exotic\r\nImport or not: no\r\nHair dye and Perm or not: can be hot dyed',200.00,NULL,NULL,'new','active','listing_6a2093a5331f2.png','2026-06-03 20:50:45','Like New','0676117195'),(8,14,9,'African Wig 22 Inch Deep Twist Water Wave Pattern','Treatment Process: winding tube setting heat treatment\r\nEfficacy: wig\r\nColor: 22inch #1B 83g,22inch 4# 83g,22inch 27# 83g,22inch 30# 83g,22inch 613# 83g,22inch GREY# 83g,22inch PINK# 83g,22inch T27# 83g,22inch T30# 83g,22inch T530# 83g,22inch T27/613# 83g,22inch T4/PINK# 83g\r\nApplicable face type: any face type\r\nWig style: long curly hair can be flat but side bangs\r\nApplicable people: Ladies\r\nHair material: low temperature wire\r\nSpecification: 22 inches 83 grams',180.00,NULL,NULL,'new','active','listing_6a209436b17ac.png','2026-06-03 20:53:10','New','0676117195'),(9,14,9,'10A Ombre loose deep wave Peruvian human virgin hair','Processing Method: Machine-made\r\nBenefits: Extends hair length\r\nSuitable Face Shapes: All face shapes\r\nTarget Audience: Universal\r\nHair Type: Human hair\r\nSuitable Skin Tones: All skin tones\r\nColor and Length Options: 10 inches, 12 inches, 14 inches, 16 inches, 18 inches, 20 inches, 22 inches, 24 inches, 26 inches\r\nDyeability and Heat Styling: YesÔÇöcan be dyed and styled with heat tools.',150.00,NULL,NULL,'new','active','listing_6a2094b303a92.png','2026-06-03 20:55:15','Good','0676117195');
/*!40000 ALTER TABLE `listings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messages` (
  `message_id` int(11) NOT NULL AUTO_INCREMENT,
  `conversation_id` varchar(36) NOT NULL DEFAULT '',
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `listing_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`message_id`),
  KEY `idx_conversation_id` (`conversation_id`),
  KEY `idx_sender_id` (`sender_id`),
  KEY `idx_receiver_id` (`receiver_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
INSERT INTO `messages` VALUES (1,'conv_6a1fc5d3888269.17162037',10,2,3,'hi im interested in the extensions',0,'2026-06-03 08:12:35'),(2,'conv_6a1fc5d3888269.17162037',10,2,3,'when do you want it',0,'2026-06-03 08:14:35'),(3,'conv_6a209614c64582.73110519',8,14,8,'hey love, i hope you are well. i really love this hair and was wondering if its still available',1,'2026-06-03 23:01:08'),(5,'conv_6a209614c64582.73110519',14,8,8,'yes, it is still available',1,'2026-06-03 23:07:01');
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orders` (
  `order_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `buyer_id` int(10) unsigned NOT NULL,
  `seller_id` int(10) unsigned NOT NULL,
  `listing_id` int(10) unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL COMMENT 'Price snapshot at time of purchase in ZAR',
  `ref_number` varchar(20) NOT NULL COMMENT 'Unique order reference e.g. AC-20260001',
  `status` enum('pending','paid','shipped','completed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `shipping_name` varchar(100) DEFAULT NULL,
  `shipping_phone` varchar(20) DEFAULT NULL,
  `shipping_address` text DEFAULT NULL,
  `shipping_zip` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `uq_ref_number` (`ref_number`),
  KEY `idx_buyer_id` (`buyer_id`),
  KEY `idx_seller_id` (`seller_id`),
  KEY `idx_listing_id` (`listing_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_order_buyer` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_order_listing` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`listing_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_order_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (1,3,2,1,450.00,'AC-20260001','completed','2026-05-20 09:49:32',NULL,NULL,NULL,NULL),(2,3,4,4,750.00,'AC-20260002','paid','2026-05-20 09:49:32',NULL,NULL,NULL,NULL),(3,8,14,8,180.00,'AC-D35F3CE0','completed','2026-06-03 21:12:05',NULL,NULL,NULL,NULL),(4,8,13,6,1500.00,'AC-1EFB5EFE','completed','2026-06-03 21:13:42',NULL,NULL,NULL,NULL),(5,8,4,5,280.00,'AC-718CFC1E','completed','2026-06-03 21:15:03',NULL,NULL,NULL,NULL),(6,9,2,1,2500.00,'AC-9B0EEC33','completed','2026-06-04 07:26:48','santee','0747488770','2009 LEROTHODI STREET\r\nPALMRIDGE','1401'),(7,9,4,5,280.00,'AC-5B76064D','completed','2026-06-04 07:26:48','santee','0747488770','2009 LEROTHODI STREET\r\nPALMRIDGE','1401');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL AUTO_INCREMENT,
  `listing_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payfast_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`payfast_data`)),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`payment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reviews`
--

DROP TABLE IF EXISTS `reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reviews` (
  `review_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reviewer_id` int(10) unsigned NOT NULL,
  `listing_id` int(11) NOT NULL,
  `seller_id` int(10) unsigned NOT NULL,
  `order_id` int(10) unsigned NOT NULL,
  `rating` tinyint(1) NOT NULL DEFAULT 5 COMMENT 'Star rating from 1 lowest to 5 highest',
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `review_image` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`review_id`),
  UNIQUE KEY `uq_order_review` (`order_id`) COMMENT 'One review per completed order only',
  KEY `idx_reviewer_id` (`reviewer_id`),
  KEY `idx_seller_id` (`seller_id`),
  CONSTRAINT `fk_review_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_review_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_review_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reviews`
--

LOCK TABLES `reviews` WRITE;
/*!40000 ALTER TABLE `reviews` DISABLE KEYS */;
INSERT INTO `reviews` VALUES (1,3,0,2,1,5,'Absolutely stunning wig! Exactly as described. Nomsa packed it beautifully and shipped fast. The hairline looks completely natural. Will definitely buy again!','2026-05-20 09:49:32',NULL),(4,8,5,4,5,4,'i love the hair i think the hair is thin in the front','2026-06-04 06:44:28',NULL),(5,9,1,2,6,5,'Bought this for my girlfriend and to say she loved it is an understatement.','2026-06-04 07:29:52',NULL),(6,9,5,4,7,5,'LOVED IT!!','2026-06-04 07:30:18',NULL);
/*!40000 ALTER TABLE `reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `user_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('buyer','seller','moderator','admin') NOT NULL DEFAULT 'buyer',
  `profile_image` varchar(255) NOT NULL DEFAULT 'default.png',
  `bio` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = active  |  0 = banned/suspended',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `whatsapp` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_username` (`username`),
  UNIQUE KEY `uq_email` (`email`),
  KEY `idx_role` (`role`),
  KEY `idx_is_active` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','admin@allurecapelli.co.za','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin','default.png','Platform administrator for Allure Capelli.',1,'2026-05-20 09:49:32',NULL),(2,'nomsa_hair','nomsa@gmail.com','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','seller','seller1.png','Based in Johannesburg. Selling quality human hair wigs and weaves since 2022.',1,'2026-05-20 09:49:32',NULL),(3,'lerato_buyer','lerato@gmail.com','1234567890@','buyer','default.png',NULL,1,'2026-05-20 09:49:32',NULL),(4,'ronella_wigs','ronella@gmail.com','ronella22','seller','default.png','Cape Town based. Human hair specialist since 2020.',1,'2026-05-20 09:49:32',NULL),(5,'Mbalenhle','imbali.rampedi@gmail.com','$2y$10$omHbSDAQo6lz/yblNrKUxeXtLrW2lOihBKzzc.nAPxL/A8EEP/MgS','admin','default.png',NULL,1,'2026-05-21 10:11:39',NULL),(7,'Palesa','palesa22@gmail.com','$2y$10$8GyjN4ht1ND4uyndQT8bWeZbcwDFyf9InGyxP9WUeyoppGmO33fB2','seller','default.png',NULL,1,'2026-05-29 09:02:40',NULL),(8,'Enhle','enhle15@gmail.com','$2y$10$QoYOhBR08NUYht0glRmkNe.l0tBFzXf/z3cxou38xzI1xIsRLC1TG','admin','avatar_6a211f3aa8d4e.jpg','love me hair, cant live without it',1,'2026-05-29 09:16:18',''),(9,'Santee','ndabaphillimon19@gmail.com','$2y$10$xk0c3njd/JAz75oy0NzBr.Uux2KhRxjmtth1Ne5fji1z0OmQx.cUS','buyer','default.png',NULL,1,'2026-05-29 14:46:04',NULL),(10,'Nella','ronellanzama@gmail.com','1234567890','buyer','default.png',NULL,1,'2026-05-31 20:22:48',NULL),(12,'Nadia','nadiakhoza2004@gmail.com','$2y$10$CXPKMb1De0sJjUnZ6O5f7elvDDttsx3HbtCCxgbtriV81BmvsqD0y','buyer','default.png',NULL,1,'2026-06-03 16:33:59',NULL),(13,'Tshepi','matsheporampedi@gmail.com','$2y$10$ibwrxI./2otYxCf2oAz4q.MlqzrBUEK5FZg37zPymBO4Sv/5PMbXy','buyer','default.png',NULL,1,'2026-06-03 17:20:39',NULL),(14,'Rampedi_extension','rampedi@gmail.com','$2y$10$OxzJrcIAjbTZQAf9E9fAfuGWL43Om.mykmH44ExtgRuWaAhngzVdm','admin','default.png',NULL,1,'2026-06-03 20:47:36',NULL);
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

-- Dump completed on 2026-06-04 10:19:35
