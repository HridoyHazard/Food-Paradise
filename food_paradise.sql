-- phpMyAdmin-style dump for a FRESH install of Food Paradise (2024 overhaul)
--
-- Import this file, then open http://your-host/upgrade.php once:
-- it seeds the recipes and gallery from the site's original content,
-- adds any tables missing from older dumps (services, service_bookings)
-- and sets up the administrator account.
--
-- For an EXISTING installation do NOT re-import this file — just open
-- upgrade.php; it migrates your current database without losing data.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;


-- --------------------------------------------------------

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(200) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('user','admin') NOT NULL DEFAULT 'user',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- No demo accounts are seeded. Create the first administrator securely by
-- running upgrade.php from localhost or the command line after import.

-- --------------------------------------------------------

-- Hashed sign-in throttle (identity + IP are stored as SHA-256 digests only).
CREATE TABLE `login_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `identity_hash` CHAR(64) NOT NULL,
  `ip_hash` CHAR(64) NOT NULL,
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_identity_time` (`identity_hash`, `attempted_at`),
  KEY `idx_ip_time` (`ip_hash`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

CREATE TABLE `recipes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `category` VARCHAR(50) NOT NULL,
  `description` TEXT NULL,
  `ingredients` TEXT NULL,
  `steps` TEXT NULL,
  `video_url` VARCHAR(500) NOT NULL DEFAULT '',
  `article_url` VARCHAR(500) NOT NULL DEFAULT '',
  `image` VARCHAR(255) NOT NULL DEFAULT 'img/p1.jpg',
  `prep_time` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `cook_time` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `servings` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `difficulty` ENUM('Easy','Medium','Hard') NOT NULL DEFAULT 'Easy',
  `views` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

CREATE TABLE `recipe_likes` (
  `user_id` INT UNSIGNED NOT NULL,
  `recipe_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `recipe_id`),
  KEY `idx_recipe` (`recipe_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

CREATE TABLE `gallery_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `category` VARCHAR(50) NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

CREATE TABLE `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(200) NOT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_read` (`is_read`),
  KEY `idx_read_created` (`is_read`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

CREATE TABLE `services` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `provider` VARCHAR(200) NOT NULL DEFAULT '',
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `duration` VARCHAR(100) NOT NULL DEFAULT '',
  `payment_method` VARCHAR(100) NOT NULL DEFAULT '',
  `icon` VARCHAR(60) NOT NULL DEFAULT 'fa-bell-concierge',
  `image` VARCHAR(255) NOT NULL DEFAULT '',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initial services carried over from the original services list.
INSERT INTO `services` (`id`, `title`, `description`, `provider`, `price`, `duration`, `payment_method`, `icon`, `image`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Food Photography', 'Professional food photography for restaurants and home cooks — your featured dishes highlighted in our gallery.', 'Star Pacific', 0.00, '', 'Bank', 'fa-camera', 'img/service-food-photography.jpg', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
(2, 'Recipe Development', 'Custom recipes and cooking advice for everyone — helping you cook delicious meals with less stress and more joy.', 'Star Pacific', 0.00, '', 'Bank', 'fa-bowl-food', 'img/service-recipes.jpg', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
(3, 'Article Writing', 'Deep-dive food articles behind every recipe. Learn the basic skills of cooking and level up your kitchen game.', 'Star Pacific', 0.00, '', 'Bank', 'fa-pen-nib', 'img/service-article-writing.jpg', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
(4, 'Cooking Course', 'Live cooking courses with our premium membership. Learn to cook step-by-step with a chef in real time.', 'Star Pacific', 0.00, '', 'Paypal', 'fa-graduation-cap', 'img/service-cooking-course.jpg', 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

-- --------------------------------------------------------

CREATE TABLE `service_bookings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `service_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `booking_date` DATE NOT NULL,
  `time_slot` VARCHAR(40) NOT NULL DEFAULT '',
  `notes` TEXT NULL,
  `status` ENUM('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `rescheduled_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_service` (`service_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_date` (`booking_date`),
  KEY `idx_booking_lookup` (`service_id`, `user_id`, `booking_date`, `time_slot`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Original services table, kept unchanged for reference (legacy data).
CREATE TABLE `members` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `servicename` VARCHAR(200) NOT NULL,
  `orgname` VARCHAR(200) NOT NULL,
  `payment` TEXT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO `members` (`id`, `servicename`, `orgname`, `payment`) VALUES
(1, 'Food Photography', 'Star Pacific', 'Bank'),
(2, 'Recipe', 'Star Pacific', 'Bank'),
(3, 'Article Writing', 'Star Pacific', 'Bank'),
(4, 'Cooking Course', 'Star Pacific', 'Paypal');
