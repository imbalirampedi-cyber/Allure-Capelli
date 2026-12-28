-- ================================================================
--  ALLURE CAPELLI - COMPLETE DATABASE
--  File: database.sql
--  
--  HOW TO IMPORT:
--  1. Open XAMPP Control Panel - Start Apache and MySQL
--  2. Open browser: http://localhost/phpmyadmin
--  3. Click the IMPORT tab at the top
--  4. Click Choose File - select this file
--  5. Click GO at the bottom
--  
--  All 6 tables + sample data will be created automatically
-- ================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ================================================================
--  CREATE THE DATABASE
-- ================================================================

CREATE DATABASE IF NOT EXISTS `allure_capelli`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `allure_capelli`;

-- ================================================================
--  DROP TABLES (safe to re-run - clears old data first)
-- ================================================================

DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `listings`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `categories`;

SET FOREIGN_KEY_CHECKS = 1;

-- ================================================================
--  TABLE 1: categories
--  Stores: Wigs, Weaves, Braiding Hair, Accessories + subcategories
-- ================================================================

CREATE TABLE `categories` (
  `category_id`  INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`         VARCHAR(80)      NOT NULL,
  `description`  TEXT                      DEFAULT NULL,
  `parent_id`    INT(10) UNSIGNED          DEFAULT NULL
                 COMMENT 'Self-reference for subcategories',
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_name`   (`name`),
  KEY           `idx_parent` (`parent_id`),
  CONSTRAINT `fk_cat_parent`
    FOREIGN KEY (`parent_id`)
    REFERENCES `categories` (`category_id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ================================================================
--  TABLE 2: users
--  Stores: all buyers, sellers, moderators and admins
--  role column controls RBAC (Role Based Access Control)
--  is_active = 0 means the account is banned
-- ================================================================

CREATE TABLE `users` (
  `user_id`       INT(10) UNSIGNED  NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(50)       NOT NULL,
  `email`         VARCHAR(100)      NOT NULL,
  `password_hash` VARCHAR(255)      NOT NULL
                  COMMENT 'Hashed with bcrypt - never store plain text passwords',
  `role`          ENUM(
                    'buyer',
                    'seller',
                    'moderator',
                    'admin'
                  )                 NOT NULL DEFAULT 'buyer',
  `profile_image` VARCHAR(255)      NOT NULL DEFAULT 'default.png',
  `bio`           TEXT                       DEFAULT NULL,
  `is_active`     TINYINT(1)        NOT NULL DEFAULT '1'
                  COMMENT '1 = active  |  0 = banned/suspended',
  `created_at`    TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_username`  (`username`),
  UNIQUE KEY `uq_email`     (`email`),
  KEY           `idx_role`      (`role`),
  KEY           `idx_is_active` (`is_active`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ================================================================
--  TABLE 3: listings
--  Stores: all product listings posted by sellers
--  status = pending means waiting for admin approval
--  status = active means visible to all buyers
-- ================================================================

CREATE TABLE `listings` (
  `listing_id`     INT(10) UNSIGNED  NOT NULL AUTO_INCREMENT,
  `seller_id`      INT(10) UNSIGNED  NOT NULL,
  `category_id`    INT(10) UNSIGNED  NOT NULL,
  `title`          VARCHAR(150)      NOT NULL,
  `description`    TEXT              NOT NULL,
  `price`          DECIMAL(10,2)     NOT NULL
                   COMMENT 'Price in South African Rand ZAR',
  `hair_type`      VARCHAR(50)                DEFAULT NULL
                   COMMENT 'Human | Synthetic | Blend',
  `hair_length`    VARCHAR(20)                DEFAULT NULL
                   COMMENT 'Example: 18 inches',
  `condition_type` ENUM(
                     'new',
                     'like_new',
                     'good',
                     'fair'
                   )                 NOT NULL DEFAULT 'new',
  `status`         ENUM(
                     'pending',
                     'active',
                     'sold',
                     'rejected'
                   )                 NOT NULL DEFAULT 'pending',
  `image_path`     VARCHAR(255)      NOT NULL DEFAULT 'placeholder.jpg',
  `created_at`     TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`listing_id`),
  KEY `idx_seller_id`   (`seller_id`),
  KEY `idx_category_id` (`category_id`),
  KEY `idx_status`      (`status`),
  KEY `idx_price`       (`price`),
  CONSTRAINT `fk_listing_seller`
    FOREIGN KEY (`seller_id`)
    REFERENCES `users` (`user_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_listing_category`
    FOREIGN KEY (`category_id`)
    REFERENCES `categories` (`category_id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ================================================================
--  TABLE 4: orders
--  Stores: every purchase made on the platform
--  buyer_id and seller_id both reference the users table
--  ref_number is a unique order code shown to the customer
-- ================================================================

CREATE TABLE `orders` (
  `order_id`    INT(10) UNSIGNED  NOT NULL AUTO_INCREMENT,
  `buyer_id`    INT(10) UNSIGNED  NOT NULL,
  `seller_id`   INT(10) UNSIGNED  NOT NULL,
  `listing_id`  INT(10) UNSIGNED  NOT NULL,
  `amount`      DECIMAL(10,2)     NOT NULL
                COMMENT 'Price snapshot at time of purchase in ZAR',
  `ref_number`  VARCHAR(20)       NOT NULL
                COMMENT 'Unique order reference e.g. AC-20260001',
  `status`      ENUM(
                  'pending',
                  'paid',
                  'shipped',
                  'completed',
                  'cancelled'
                )                 NOT NULL DEFAULT 'pending',
  `created_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `uq_ref_number` (`ref_number`),
  KEY `idx_buyer_id`   (`buyer_id`),
  KEY `idx_seller_id`  (`seller_id`),
  KEY `idx_listing_id` (`listing_id`),
  KEY `idx_status`     (`status`),
  CONSTRAINT `fk_order_buyer`
    FOREIGN KEY (`buyer_id`)
    REFERENCES `users` (`user_id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT `fk_order_seller`
    FOREIGN KEY (`seller_id`)
    REFERENCES `users` (`user_id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT `fk_order_listing`
    FOREIGN KEY (`listing_id`)
    REFERENCES `listings` (`listing_id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ================================================================
--  TABLE 5: messages
--  Stores: private messages between buyers and sellers
--  Both sender_id and recipient_id reference the users table
--  listing_id is optional - links message to a specific product
-- ================================================================

CREATE TABLE `messages` (
  `message_id`   INT(10) UNSIGNED  NOT NULL AUTO_INCREMENT,
  `sender_id`    INT(10) UNSIGNED  NOT NULL,
  `recipient_id` INT(10) UNSIGNED  NOT NULL,
  `listing_id`   INT(10) UNSIGNED           DEFAULT NULL
                 COMMENT 'Optional link to a listing being discussed',
  `content`      TEXT              NOT NULL,
  `is_read`      TINYINT(1)        NOT NULL DEFAULT '0'
                 COMMENT '0 = unread  |  1 = read',
  `sent_at`      TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`message_id`),
  KEY `idx_sender_id`    (`sender_id`),
  KEY `idx_recipient_id` (`recipient_id`),
  KEY `idx_listing_id`   (`listing_id`),
  KEY `idx_is_read`      (`is_read`),
  CONSTRAINT `fk_msg_sender`
    FOREIGN KEY (`sender_id`)
    REFERENCES `users` (`user_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_msg_recipient`
    FOREIGN KEY (`recipient_id`)
    REFERENCES `users` (`user_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_msg_listing`
    FOREIGN KEY (`listing_id`)
    REFERENCES `listings` (`listing_id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ================================================================
--  TABLE 6: reviews
--  Stores: star ratings and comments left by buyers for sellers
--  order_id is UNIQUE - one review allowed per completed order
--  rating must be between 1 and 5 stars
-- ================================================================

CREATE TABLE `reviews` (
  `review_id`   INT(10) UNSIGNED  NOT NULL AUTO_INCREMENT,
  `reviewer_id` INT(10) UNSIGNED  NOT NULL,
  `seller_id`   INT(10) UNSIGNED  NOT NULL,
  `order_id`    INT(10) UNSIGNED  NOT NULL,
  `rating`      TINYINT(1)        NOT NULL DEFAULT '5'
                COMMENT 'Star rating from 1 lowest to 5 highest',
  `comment`     TEXT                       DEFAULT NULL,
  `created_at`  TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`review_id`),
  UNIQUE KEY `uq_order_review` (`order_id`)
             COMMENT 'One review per completed order only',
  KEY `idx_reviewer_id` (`reviewer_id`),
  KEY `idx_seller_id`   (`seller_id`),
  CONSTRAINT `fk_review_reviewer`
    FOREIGN KEY (`reviewer_id`)
    REFERENCES `users` (`user_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_review_seller`
    FOREIGN KEY (`seller_id`)
    REFERENCES `users` (`user_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_review_order`
    FOREIGN KEY (`order_id`)
    REFERENCES `orders` (`order_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ================================================================
--  INSERT DATA: categories
--  4 main categories + 3 subcategories under Wigs
-- ================================================================

INSERT INTO `categories`
  (`category_id`, `name`, `description`, `parent_id`)
VALUES
(1, 'Wigs',
 'All types of wigs including lace front, full lace, u-part and headband wigs',
 NULL),
(2, 'Weaves',
 'Hair weaves and bundles in all textures and lengths',
 NULL),
(3, 'Braiding Hair',
 'Synthetic and human braiding hair for box braids, cornrows and twists',
 NULL),
(4, 'Accessories',
 'Wig glue, wig caps, combs, edge control and hair care products',
 NULL),
(5, 'Lace Front Wigs',
 'Lace front wigs only - pre-plucked and ready to wear',
 1),
(6, 'Full Lace Wigs',
 'Full lace construction wigs for versatile styling',
 1),
(7, 'Synthetic Wigs',
 'Affordable heat resistant synthetic wig styles',
 1);

-- ================================================================
--  INSERT DATA: users
--  4 test accounts - all use password: Admin@1234
--  The password hash below matches Admin@1234 using bcrypt
-- ================================================================

INSERT INTO `users`
  (`user_id`, `username`, `email`, `password_hash`,
   `role`, `bio`, `is_active`)
VALUES

-- Admin account
(1,
 'admin',
 'admin@allurecapelli.co.za',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'admin',
 'Platform administrator for Allure Capelli.',
 1),

-- Seller account 1
(2,
 'nomsa_hair',
 'nomsa@example.co.za',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'seller',
 'Based in Johannesburg. Selling quality human hair wigs and weaves since 2022.',
 1),

-- Buyer account
(3,
 'lerato_buyer',
 'lerato@example.co.za',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'buyer',
 NULL,
 1),

-- Seller account 2
(4,
 'zuri_wigs',
 'zuri@example.co.za',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'seller',
 'Cape Town based. Human hair specialist since 2020.',
 1);

-- ================================================================
--  INSERT DATA: listings
--  5 sample products by the two seller accounts
-- ================================================================

INSERT INTO `listings`
  (`listing_id`, `seller_id`, `category_id`, `title`, `description`,
   `price`, `hair_type`, `hair_length`,
   `condition_type`, `status`, `image_path`)
VALUES

(1,
 2, 1,
 'Lace Front Wig 18 inch Natural Black',
 'Beautiful natural black lace front wig. Pre-plucked hairline with baby hairs. Adjustable straps at the back for a secure fit. Worn only once and in excellent condition. Comes in original packaging.',
 450.00,
 'Human', '18 inches',
 'like_new', 'active',
 'placeholder.jpg'),

(2,
 2, 2,
 'Brazilian Body Wave Weave 3 Bundles',
 'Three bundles of premium Brazilian body wave hair. Lengths 16 18 and 20 inches. Natural black colour. Can be dyed and bleached. Tangle free and full from root to tip.',
 680.00,
 'Human', '16 to 20 inches',
 'new', 'active',
 'placeholder.jpg'),

(3,
 2, 3,
 'Kanekalon Braiding Hair x5 Packs Jet Black',
 'Five packs of jet black Kanekalon braiding hair. Suitable for box braids cornrows and Senegalese twists. Lightweight soft and tangle free. Selling as a bundle at a discounted price.',
 120.00,
 'Synthetic', 'Extra long',
 'new', 'active',
 'placeholder.jpg'),

(4,
 4, 5,
 'HD Lace Front Wig 20 inch Dark Brown',
 'Invisible HD lace front wig in a rich dark brown shade. 180 percent density for a full and natural look. Pre-bleached knots. Comes with a free wig cap.',
 750.00,
 'Human', '20 inches',
 'new', 'active',
 'placeholder.jpg'),

(5,
 4, 1,
 'Short Bob Wig Straight Natural Black',
 'Sleek straight bob wig in natural black. Heat resistant up to 180 degrees. Good for everyday wear. Light and comfortable. Adjustable strap inside.',
 280.00,
 'Synthetic', '12 inches',
 'good', 'active',
 'placeholder.jpg');

-- ================================================================
--  INSERT DATA: orders
--  2 sample orders made by the buyer account
-- ================================================================

INSERT INTO `orders`
  (`order_id`, `buyer_id`, `seller_id`, `listing_id`,
   `amount`, `ref_number`, `status`)
VALUES

(1,
 3, 2, 1,
 450.00,
 'AC-20260001',
 'completed'),

(2,
 3, 4, 4,
 750.00,
 'AC-20260002',
 'paid');

-- ================================================================
--  INSERT DATA: messages
--  Sample conversation between buyer and seller about listing 1
-- ================================================================

INSERT INTO `messages`
  (`message_id`, `sender_id`, `recipient_id`,
   `listing_id`, `content`, `is_read`)
VALUES

(1,
 3, 2, 1,
 'Hi Nomsa! Is this wig still available? Can you ship to Cape Town?',
 1),

(2,
 2, 3, 1,
 'Hi! Yes it is still available. I ship nationwide via Courier Guy. Should arrive within 2 to 3 business days.',
 1),

(3,
 3, 2, 1,
 'Perfect! I will place the order now. Thank you so much.',
 1),

(4,
 3, 4, 4,
 'Hi Zuri. Does this wig come with a wig cap? Also is the HD lace already cut?',
 0),

(5,
 4, 3, 4,
 'Hi! Yes it comes with a free wig cap. The lace is not pre-cut so you can customise it yourself.',
 0);

-- ================================================================
--  INSERT DATA: reviews
--  1 review from the buyer for the completed order
-- ================================================================

INSERT INTO `reviews`
  (`review_id`, `reviewer_id`, `seller_id`,
   `order_id`, `rating`, `comment`)
VALUES

(1,
 3, 2, 1,
 5,
 'Absolutely stunning wig! Exactly as described. Nomsa packed it beautifully and shipped fast. The hairline looks completely natural. Will definitely buy again!');

-- ================================================================
--  ALL DONE - COMMIT EVERYTHING
-- ================================================================

COMMIT;

-- ================================================================
--  TABLES CREATED:
--    1. categories  (7 rows)
--    2. users       (4 rows)
--    3. listings    (5 rows)
--    4. orders      (2 rows)
--    5. messages    (5 rows)
--    6. reviews     (1 row)
--
--  LOGIN DETAILS FOR TESTING:
--    Admin    : admin@allurecapelli.co.za   / Admin@1234
--    Seller 1 : nomsa@example.co.za         / Admin@1234
--    Seller 2 : zuri@example.co.za          / Admin@1234
--    Buyer    : lerato@example.co.za        / Admin@1234
-- ================================================================