-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.4.3 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for desnet_ecommerce
CREATE DATABASE IF NOT EXISTS `desnet_ecommerce` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `desnet_ecommerce`;

-- Dumping structure for table desnet_ecommerce.cache
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table desnet_ecommerce.cache: ~2 rows (approximately)
INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
	('desnet-cache-5c785c036466adea360111aa28563bfd556b5fba', 'i:1;', 1797780380),
	('desnet-cache-5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1797780380;', 1797780380);

-- Dumping structure for table desnet_ecommerce.cache_locks
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table desnet_ecommerce.cache_locks: ~0 rows (approximately)

-- Dumping structure for table desnet_ecommerce.carts
CREATE TABLE IF NOT EXISTS `carts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `carts_user_id_unique` (`user_id`),
  CONSTRAINT `carts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table desnet_ecommerce.carts: ~0 rows (approximately)
INSERT INTO `carts` (`id`, `user_id`, `created_at`, `updated_at`) VALUES
	(1, 1, '2026-11-14 12:09:20', '2026-11-14 12:09:20'),
	(2, 6, '2026-11-16 11:32:47', '2026-11-16 11:32:47'),
	(3, 3, '2026-11-19 06:27:12', '2026-11-19 06:27:12');

-- Dumping structure for table desnet_ecommerce.cart_items
CREATE TABLE IF NOT EXISTS `cart_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cart_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cart_items_cart_id_product_id_unique` (`cart_id`,`product_id`),
  KEY `cart_items_product_id_foreign` (`product_id`),
  CONSTRAINT `cart_items_cart_id_foreign` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cart_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table desnet_ecommerce.cart_items: ~2 rows (approximately)
INSERT INTO `cart_items` (`id`, `cart_id`, `product_id`, `quantity`, `created_at`, `updated_at`) VALUES
	(4, 2, 7, 3, '2026-11-16 11:37:54', '2026-11-16 11:37:54'),
	(6, 3, 7, 2, '2026-12-09 03:51:33', '2026-12-09 03:52:58');

-- Dumping structure for table desnet_ecommerce.categories
CREATE TABLE IF NOT EXISTS `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table desnet_ecommerce.categories: ~4 rows (approximately)
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 'Networking', 'networking', 'Perangkat jaringan komputer.', NULL, 1, '2026-11-14 10:15:23', '2026-11-14 10:15:23'),
	(2, 'Server', 'server', 'Perangkat server dan pendukungnya.', NULL, 1, '2026-11-14 10:15:23', '2026-11-14 10:15:23'),
	(3, 'Accessories', 'accessories', 'Aksesoris jaringan dan komputer.', NULL, 1, '2026-11-14 10:15:23', '2026-11-14 10:15:23'),
	(4, 'Storage', 'storage', 'Perangkat penyimpanan data.', NULL, 1, '2026-11-14 10:15:23', '2026-11-14 10:15:23');

-- Dumping structure for table desnet_ecommerce.failed_jobs
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table desnet_ecommerce.failed_jobs: ~0 rows (approximately)

-- Dumping structure for table desnet_ecommerce.jobs
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table desnet_ecommerce.jobs: ~0 rows (approximately)

-- Dumping structure for table desnet_ecommerce.job_batches
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table desnet_ecommerce.job_batches: ~0 rows (approximately)

-- Dumping structure for table desnet_ecommerce.migrations
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table desnet_ecommerce.migrations: ~14 rows (approximately)
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
	(1, '0001_01_01_000000_create_users_table', 1),
	(2, '0001_01_01_000001_create_cache_table', 1),
	(3, '0001_01_01_000002_create_jobs_table', 1),
	(4, '2026_11_10_174309_create_personal_access_tokens_table', 1),
	(5, '2026_11_10_180705_create_categories_table', 2),
	(6, '2026_11_10_180716_create_products_table', 2),
	(7, '2026_11_10_181938_create_carts_table', 3),
	(8, '2026_11_10_181949_create_cart_items_table', 3),
	(9, '2026_11_10_181958_create_orders_table', 3),
	(10, '2026_11_10_182006_create_order_items_table', 3),
	(11, '2026_11_14_194326_add_total_to_orders_table', 4),
	(12, '2026_11_15_162241_add_payment_verification_columns_to_orders_table', 5),
	(13, '2026_11_15_162451_add_role_to_users_table', 6),
	(14, '2026_11_15_170206_add_shipping_columns_to_orders_table', 7);

-- Dumping structure for table desnet_ecommerce.orders
CREATE TABLE IF NOT EXISTS `orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `order_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `recipient_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `recipient_phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `shipping_address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `shipping_city` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `shipping_province` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `shipping_postal_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subtotal` decimal(15,2) NOT NULL,
  `shipping_cost` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(15,2) NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `payment_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid',
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `ordered_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `total` decimal(15,2) NOT NULL DEFAULT '0.00',
  `payment_proof` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_submitted_at` timestamp NULL DEFAULT NULL,
  `payment_verified_at` timestamp NULL DEFAULT NULL,
  `verified_by` bigint unsigned DEFAULT NULL,
  `shipping_courier` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tracking_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `shipped_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_order_number_unique` (`order_number`),
  KEY `orders_user_id_status_index` (`user_id`,`status`),
  KEY `orders_payment_status_index` (`payment_status`),
  KEY `orders_verified_by_foreign` (`verified_by`),
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `orders_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table desnet_ecommerce.orders: ~1 rows (approximately)
INSERT INTO `orders` (`id`, `user_id`, `order_number`, `recipient_name`, `recipient_phone`, `shipping_address`, `shipping_city`, `shipping_province`, `shipping_postal_code`, `subtotal`, `shipping_cost`, `total_amount`, `status`, `payment_status`, `payment_method`, `notes`, `ordered_at`, `created_at`, `updated_at`, `total`, `payment_proof`, `payment_submitted_at`, `payment_verified_at`, `verified_by`, `shipping_courier`, `tracking_number`, `shipped_at`, `delivered_at`) VALUES
	(1, 1, 'ORD-20261115-FSFUSB', 'Reysa Arjuna', '081234567890', 'Jl. Contoh No. 10', 'Semarang', 'Jawa Tengah', '50123', 1700000.00, 0.00, 1700000.00, 'delivered', 'paid', 'bank_transfer', 'Mohon produk dikemas dengan baik.', '2026-11-15 09:12:13', '2026-11-15 09:12:13', '2026-11-15 10:08:35', 1700000.00, 'payment-proofs/vJoW5EXbMB2JFKH8TrkTKX8wDD84Ad2oLPgSTVam.png', '2026-11-15 09:47:30', '2026-11-15 09:58:16', 2, 'JNE', 'JNE123456789', '2026-11-15 10:07:38', '2026-11-15 10:08:35');

-- Dumping structure for table desnet_ecommerce.order_items
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned DEFAULT NULL,
  `product_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sku` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price` decimal(15,2) NOT NULL,
  `quantity` int unsigned NOT NULL,
  `subtotal` decimal(15,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_product_id_foreign` (`product_id`),
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table desnet_ecommerce.order_items: ~0 rows (approximately)
INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `sku`, `price`, `quantity`, `subtotal`, `created_at`, `updated_at`) VALUES
	(1, 1, 1, 'MikroTik hEX RB750Gr3', 'MKT-RB750GR3', 850000.00, 2, 1700000.00, '2026-11-15 09:12:13', '2026-11-15 09:12:13');

-- Dumping structure for table desnet_ecommerce.password_reset_tokens
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table desnet_ecommerce.password_reset_tokens: ~0 rows (approximately)

-- Dumping structure for table desnet_ecommerce.personal_access_tokens
CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table desnet_ecommerce.personal_access_tokens: ~12 rows (approximately)
INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
	(1, 'App\\Models\\User', 1, 'Postman Desktop', '1b0d7bab502d741cedd8d6302944c6443f7dd3332c97112dbb5035eab68aee77', '["*"]', NULL, NULL, '2026-11-14 11:28:30', '2026-11-14 11:28:30'),
	(3, 'App\\Models\\User', 1, 'Postman Desktop', 'b3965aca417f9493bce96d6f2cb5b27917116e440fbb23daa15b4c7f61d96b03', '["*"]', NULL, NULL, '2026-11-14 11:54:12', '2026-11-14 11:54:12'),
	(4, 'App\\Models\\User', 1, 'Postman Desktop', '5bd687aecf040878ea8442a3b903067a59c783b77f9e32e69f2c84894fc067a1', '["*"]', '2026-11-15 10:17:45', NULL, '2026-11-14 12:08:59', '2026-11-15 10:17:45'),
	(5, 'App\\Models\\User', 2, 'Postman Admin', 'f310a46a6365164ec0d6a40fce69bc551cb37217f88b82b50d4295027c044560', '["*"]', '2026-11-15 10:49:26', NULL, '2026-11-15 09:56:29', '2026-11-15 10:49:26'),
	(6, 'App\\Models\\User', 3, 'DESNET Web Browser', '205ac85f316f0866146da142848333f214b75cc63c8c313fc188e8d6d376282b', '["*"]', NULL, NULL, '2026-11-16 10:41:29', '2026-11-16 10:41:29'),
	(7, 'App\\Models\\User', 4, 'DESNET Web Browser', '09c8137ced1bc708aa83f8b8da6079903b423008317632b19f8986e27c641a94', '["*"]', NULL, NULL, '2026-11-16 10:46:20', '2026-11-16 10:46:20'),
	(8, 'App\\Models\\User', 5, 'DESNET Web Browser', 'bbe9b14712247af9bef867fc10b89158fb10612b4015180365a1aefaa070eee1', '["*"]', NULL, NULL, '2026-11-16 10:56:10', '2026-11-16 10:56:10'),
	(10, 'App\\Models\\User', 6, 'DESNET Web Browser', '8bb81c287daa10463a94429f7a612d80a4eb5732529d15ab86f90568e891641a', '["*"]', '2026-11-16 11:37:55', NULL, '2026-11-16 11:16:56', '2026-11-16 11:37:55'),
	(11, 'App\\Models\\User', 3, 'DESNET Web Browser', '430ebb83fd7bd9783f4330af1f72b48695b513e3e92e53d1deb43965bf9c71c5', '["*"]', '2026-11-19 06:51:57', NULL, '2026-11-19 06:26:54', '2026-11-19 06:51:57'),
	(13, 'App\\Models\\User', 3, 'DESNET Web Browser', 'de7fe6058d770bcf7b86ec0a1b8a7f8db4c35505964b6789f3851cf283d36e94', '["*"]', '2026-12-18 03:05:57', NULL, '2026-12-18 03:02:35', '2026-12-18 03:05:57'),
	(14, 'App\\Models\\User', 3, 'DESNET Web Browser', 'e7da0193e98fd7aa7f54bfd0a06c059cdbac7deae531d3d55f4ca1ef3096fc5a', '["*"]', '2026-12-19 05:11:25', NULL, '2026-12-19 02:16:17', '2026-12-19 05:11:25'),
	(15, 'App\\Models\\User', 3, 'DESNET Web Browser', '51339c93693fcc7f90a761c7722edfad3feb08385e7c991527f3cf89f6cf376a', '["*"]', '2026-12-20 08:44:18', NULL, '2026-12-20 08:25:20', '2026-12-20 08:44:18');

-- Dumping structure for table desnet_ecommerce.products
CREATE TABLE IF NOT EXISTS `products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sku` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `brand` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `price` decimal(15,2) NOT NULL,
  `stock` int unsigned NOT NULL DEFAULT '0',
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `weight` decimal(10,2) DEFAULT NULL,
  `warranty` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `products_slug_unique` (`slug`),
  UNIQUE KEY `products_sku_unique` (`sku`),
  KEY `products_category_id_index` (`category_id`),
  KEY `products_is_active_index` (`is_active`),
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table desnet_ecommerce.products: ~7 rows (approximately)
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `sku`, `brand`, `description`, `price`, `stock`, `image`, `weight`, `warranty`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 1, 'MikroTik Router Test V2', 'mikrotik-router-test-v2-mkt-rb750gr3', 'MKT-RB750GR3', 'MikroTik', 'Router jaringan MikroTik untuk kebutuhan jaringan skala kecil dan menengah.', 1350000.00, 20, NULL, NULL, 'Garansi sesuai ketentuan supplier', 1, '2026-11-14 10:15:23', '2026-11-15 10:18:14'),
	(2, 1, 'TP-Link TL-SG1016D', 'tp-link-tl-sg1016d', 'TPL-SG1016D', 'TP-Link', 'Switch Ethernet 16 port untuk kebutuhan jaringan lokal.', 1200000.00, 15, NULL, NULL, 'Garansi sesuai ketentuan supplier', 1, '2026-11-14 10:15:23', '2026-11-14 10:15:23'),
	(3, 1, 'Ubiquiti UniFi U6+', 'ubiquiti-unifi-u6-plus', 'UBQ-U6PLUS', 'Ubiquiti', 'Wireless access point untuk jaringan Wi-Fi.', 2100000.00, 10, NULL, NULL, 'Garansi sesuai ketentuan supplier', 1, '2026-11-14 10:15:23', '2026-11-14 10:15:23'),
	(4, 2, 'Dell PowerEdge Server', 'dell-poweredge-server', 'DLL-PWR-001', 'Dell', 'Perangkat server untuk kebutuhan infrastruktur IT.', 25000000.00, 5, NULL, NULL, 'Garansi sesuai ketentuan supplier', 1, '2026-11-14 10:15:23', '2026-11-14 10:15:23'),
	(5, 3, 'TP-Link USB to Ethernet Adapter', 'tp-link-usb-ethernet-adapter', 'TPL-USBETH-001', 'TP-Link', 'Adaptor USB untuk konektivitas Ethernet.', 150000.00, 30, NULL, NULL, 'Garansi sesuai ketentuan supplier', 1, '2026-11-14 10:15:23', '2026-11-14 10:15:23'),
	(6, 4, 'Samsung 870 EVO 500GB', 'samsung-870-evo-500gb', 'SAM-870EVO500', 'Samsung', 'SSD SATA untuk penyimpanan data komputer.', 950000.00, 12, NULL, NULL, 'Garansi sesuai ketentuan supplier', 1, '2026-11-14 10:15:23', '2026-11-14 10:15:23'),
	(7, 1, 'MikroTik Router Test', 'mikrotik-router-test-test-mikrotik-001', 'TEST-MIKROTIK-001', 'MikroTik', 'Produk percobaan untuk pengujian API admin.', 1250000.00, 15, NULL, 500.00, '1 Tahun', 1, '2026-11-15 10:16:37', '2026-11-15 10:16:37');

-- Dumping structure for table desnet_ecommerce.sessions
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table desnet_ecommerce.sessions: ~2 rows (approximately)
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
	('iLI9lo2kBqoDAAoOEe1ciTnoqzf5C2cUKgYcjfFG', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJwYUJFb0wyQTdvRE9TVm9YU29ST3NnNVRGRGdIc2NNYWdXTHpXTmQ5IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9jaGVja291dCIsInJvdXRlIjoic3RvcmUuY2hlY2tvdXQifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJhdXRoX3Rva2VuIjoiMTV8NUFpUUUzMmpWS2F1ZElTOXpKYUZNbzJnZjFvUlYyTW9URnhpQ3AxaDllMjk4OGNlIiwiYXV0aF91c2VyIjp7ImlkIjozLCJuYW1lIjoiUmV5c2EiLCJlbWFpbCI6InJleXNhYXJqdW5hMDZAZ21haWwuY29tIiwiZW1haWxfdmVyaWZpZWRfYXQiOm51bGwsImNyZWF0ZWRfYXQiOiIyMDI2LTExLTE2VDE3OjQxOjI5LjAwMDAwMFoiLCJ1cGRhdGVkX2F0IjoiMjAyNi0xMS0xNlQxNzo0MToyOS4wMDAwMDBaIiwicm9sZSI6ImN1c3RvbWVyIn19', 1797781458),
	('k4daNmLBnHPQDN193PkAofQnTdzrd6COpHUMtDWE', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJQOHdNMFA0NFc3aTJPRktXaGhnckhLSlk4VzFhQk54Z29ZVFl1Qkc5IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9sb2dpbiIsInJvdXRlIjoic3RvcmUubG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1797780313);

-- Dumping structure for table desnet_ecommerce.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `role` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'customer',
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table desnet_ecommerce.users: ~5 rows (approximately)
INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`, `role`) VALUES
	(1, 'Reysa', 'reysa@example.com', NULL, '$2y$12$MY1P.3fQ82/DlDXyqlB4GuLx1vNIFeV4i.LTo5yxgixyGxYoEKjKW', NULL, '2026-11-14 11:28:30', '2026-11-14 11:28:30', 'customer'),
	(2, 'Admin DESNET', 'admin@desnet.com', NULL, '$2y$12$IwcRWB9plrzHd6YEVSjf4en/VCgVINZiexPjvn8fPLTcHG6jcOLqK', NULL, '2026-11-15 09:33:15', '2026-11-15 09:36:28', 'admin'),
	(3, 'Reysa', 'reysaarjuna06@gmail.com', NULL, '$2y$12$pYL9fsfXWQrWjziIp.31r.3ZZO1BHkZvE1Ob1biq4fTRzRxLA2DPe', NULL, '2026-11-16 10:41:29', '2026-11-16 10:41:29', 'customer'),
	(4, 'Tes Koneksi', 'teskoneksi@example.com', NULL, '$2y$12$br2v1ei4hlVIaHQv2PY4Ger1nDZqBKCCITr5f6nQBuMSKoEJsRhsi', NULL, '2026-11-16 10:46:20', '2026-11-16 10:46:20', 'customer'),
	(5, 'Desnet', 'Desnet@example.com', NULL, '$2y$12$L9NRxf9tpu0OFMrRna4f8OzcFkjMJIW6svwsAX8nF4jeLXtQEUh8C', NULL, '2026-11-16 10:56:10', '2026-11-16 10:56:10', 'customer'),
	(6, 'Desnet', 'desnet3@example.com', NULL, '$2y$12$wZ1j8BLEJr2vYsXKWPOczeGT3oJHjZigcf1XXnYq46mdRiO5IYy7m', NULL, '2026-11-16 11:11:06', '2026-11-16 11:11:06', 'customer');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
