-- phpMyAdmin-style dump for a FRESH install of Food Paradise (2024 overhaul)
--
-- Import this file, then open http://your-host/upgrade.php once:
-- it seeds the recipes and gallery from the site's original content and
-- promotes the first user to administrator.
--
-- For an EXISTING installation do NOT re-import this file — just open
-- upgrade.php; it migrates your current database without losing data.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `food_paradise` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `food_paradise`;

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

-- Original seed accounts (legacy MD5 hashes; they are transparently
-- upgraded to modern hashing the first time their owners sign in).
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `created_at`) VALUES
(19, 'Ranit', 'ranitdev@gmail.com', '202cb962ac59075b964b07152d234b70', 'user', CURRENT_TIMESTAMP),
(20, 'Shahadat', 'Shahadat@gmail.com', '202cb962ac59075b964b07152d234b70', 'user', CURRENT_TIMESTAMP);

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
  KEY `idx_read` (`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Original services/bookings table, unchanged.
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
