
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `meta` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_created_at_index` (`created_at`),
  KEY `activity_logs_user_id_index` (`user_id`),
  KEY `activity_logs_action_index` (`action`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cash_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cash_movements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` bigint unsigned NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `shift_id` bigint unsigned DEFAULT NULL,
  `transaction_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cash_movements_transaction_id_foreign` (`transaction_id`),
  KEY `cash_movements_user_id_foreign` (`user_id`),
  KEY `cash_movements_type_created_at_index` (`type`,`created_at`),
  KEY `cash_movements_shift_id_index` (`shift_id`),
  CONSTRAINT `cash_movements_shift_id_foreign` FOREIGN KEY (`shift_id`) REFERENCES `shifts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cash_movements_transaction_id_foreign` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cash_movements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cash_movements` WRITE;
/*!40000 ALTER TABLE `cash_movements` DISABLE KEYS */;
/*!40000 ALTER TABLE `cash_movements` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ktp_photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `is_member` tinyint(1) NOT NULL DEFAULT '0',
  `member_tier_id` bigint unsigned DEFAULT NULL,
  `opening_spend` bigint unsigned NOT NULL DEFAULT '0',
  `lifetime_spend` bigint unsigned NOT NULL DEFAULT '0',
  `points` decimal(12,2) NOT NULL DEFAULT '0.00',
  `points_year` smallint unsigned DEFAULT NULL,
  `member_since` date DEFAULT NULL,
  `created_by` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customers_phone_unique` (`phone`),
  UNIQUE KEY `customers_public_id_unique` (`public_id`),
  KEY `customers_created_by_foreign` (`created_by`),
  KEY `customers_member_tier_id_index` (`member_tier_id`),
  KEY `customers_is_member_index` (`is_member`),
  KEY `customers_name_index` (`name`),
  CONSTRAINT `customers_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `customers_member_tier_id_foreign` FOREIGN KEY (`member_tier_id`) REFERENCES `member_tiers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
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
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `gym_passes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `gym_passes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `transaction_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned DEFAULT NULL,
  `holder_label` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `valid_date` date NOT NULL,
  `expires_at` datetime NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `gym_passes_transaction_id_unique` (`transaction_id`),
  KEY `gym_passes_customer_id_foreign` (`customer_id`),
  KEY `gym_passes_valid_date_status_index` (`valid_date`,`status`),
  CONSTRAINT `gym_passes_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `gym_passes_transaction_id_foreign` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `gym_passes` WRITE;
/*!40000 ALTER TABLE `gym_passes` DISABLE KEYS */;
/*!40000 ALTER TABLE `gym_passes` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `invoice_sequences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_sequences` (
  `date` date NOT NULL,
  `last_number` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `invoice_sequences` WRITE;
/*!40000 ALTER TABLE `invoice_sequences` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoice_sequences` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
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
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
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
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `member_tier_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `member_tier_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint unsigned NOT NULL,
  `from_tier_id` bigint unsigned DEFAULT NULL,
  `to_tier_id` bigint unsigned NOT NULL,
  `reason` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `transaction_id` bigint unsigned DEFAULT NULL,
  `changed_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `member_tier_histories_from_tier_id_foreign` (`from_tier_id`),
  KEY `member_tier_histories_to_tier_id_foreign` (`to_tier_id`),
  KEY `member_tier_histories_changed_by_foreign` (`changed_by`),
  KEY `member_tier_histories_customer_id_index` (`customer_id`),
  KEY `member_tier_histories_created_at_index` (`created_at`),
  CONSTRAINT `member_tier_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `member_tier_histories_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `member_tier_histories_from_tier_id_foreign` FOREIGN KEY (`from_tier_id`) REFERENCES `member_tiers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `member_tier_histories_to_tier_id_foreign` FOREIGN KEY (`to_tier_id`) REFERENCES `member_tiers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `member_tier_histories` WRITE;
/*!40000 ALTER TABLE `member_tier_histories` DISABLE KEYS */;
/*!40000 ALTER TABLE `member_tier_histories` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `member_tiers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `member_tiers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `level` int unsigned NOT NULL,
  `min_spend` bigint unsigned NOT NULL DEFAULT '0',
  `min_points` decimal(12,2) NOT NULL DEFAULT '0.00',
  `qualification_basis` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'spend',
  `discount_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `member_tiers_level_unique` (`level`),
  UNIQUE KEY `member_tiers_public_id_unique` (`public_id`),
  KEY `member_tiers_is_active_index` (`is_active`),
  KEY `member_tiers_min_spend_index` (`min_spend`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `member_tiers` WRITE;
/*!40000 ALTER TABLE `member_tiers` DISABLE KEYS */;
INSERT INTO `member_tiers` VALUES (1,'01MA6H4HJFK6CC15RVQCACBE96','Diskon 25%',1,600000,0.00,'spend',25.00,1,'2026-12-19 06:51:54','2026-12-19 06:51:54'),(2,'01MA6H4HJKR6FFB6K5P60MXC5A','Diskon 35%',2,3000000,0.00,'spend',35.00,1,'2026-12-19 06:51:54','2026-12-19 06:51:54'),(3,'01MA6H4HJQTF92Q7RFRSTPY552','Diskon 42%',3,9000000,0.00,'spend',42.00,1,'2026-12-19 06:51:54','2026-12-19 06:51:54'),(4,'01MA6H4HJTETERC9MFBHWT7TJB','Diskon 50%',4,20000000,0.00,'spend',50.00,1,'2026-12-19 06:51:54','2026-12-19 06:51:54');
/*!40000 ALTER TABLE `member_tiers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `menu_options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `menu_options` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `menu_id` bigint unsigned NOT NULL,
  `kind` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` bigint unsigned NOT NULL DEFAULT '0',
  `cost` bigint unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `menu_options_menu_id_kind_is_active_index` (`menu_id`,`kind`,`is_active`),
  CONSTRAINT `menu_options_menu_id_foreign` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `menu_options` WRITE;
/*!40000 ALTER TABLE `menu_options` DISABLE KEYS */;
/*!40000 ALTER TABLE `menu_options` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `menu_stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `menu_stock_movements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `menu_id` bigint unsigned NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `qty` int NOT NULL,
  `stock_after` int NOT NULL,
  `reference_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `menu_stock_movements_user_id_foreign` (`user_id`),
  KEY `menu_stock_movements_menu_id_created_at_index` (`menu_id`,`created_at`),
  KEY `menu_stock_movements_reference_type_reference_id_index` (`reference_type`,`reference_id`),
  KEY `menu_stock_movements_type_index` (`type`),
  CONSTRAINT `menu_stock_movements_menu_id_foreign` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `menu_stock_movements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `menu_stock_movements` WRITE;
/*!40000 ALTER TABLE `menu_stock_movements` DISABLE KEYS */;
/*!40000 ALTER TABLE `menu_stock_movements` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `menus`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `menus` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `price` bigint unsigned NOT NULL DEFAULT '0',
  `cost` bigint unsigned NOT NULL DEFAULT '0',
  `stock` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `menus_public_id_unique` (`public_id`),
  KEY `menus_name_index` (`name`),
  KEY `menus_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `menus` WRITE;
/*!40000 ALTER TABLE `menus` DISABLE KEYS */;
INSERT INTO `menus` VALUES (1,'01MA6H4HXS1M8AQK8BJ8JTM1X6','Paket Sarapan','Shake, teh & aloe.',70000,0,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(2,'01MA6H4HXXMH7D1EPWMXJEPEEQ','Paket 10 Hari','Mix rasa. Rp65.000 per hari.',650000,0,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(3,'01MA6H4HY2EK5FPEHSPWG5NE4Y','Smoothies','6 pilihan rasa. Choco, Berry, Vanila, Cookies & Cream, Mint, dan Café Latte.',55000,0,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(4,'01MA6H4HY7FFBHBJMS7Y8AXWMG','Power Drink','1 Aloe + 1 Teh.',35000,0,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(5,'01MA6H4HYB3H3DYEA49YNGJH12','Fat Killer / Jet Drink','1 Mix + 1 Aloe + 1 Teh.',50000,0,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(6,'01MA6H4HYG4E0NAQXCEAPWS6XB','Beauty Drink','2 Collagen + 1 Aloe.',60000,0,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(7,'01MA6H4HYMGW3W33PSNYYAAX2J','Nutrisi Jantung','2 NO + 1 Aloe.',65000,0,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(8,'01MA6H4HYR8EEEQF4G3T1HHRH3','Protein Waffle','',63000,0,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(9,'01MA6H4HYW338MYS5JAF43DM9B','Paket Protein Dimsum','Dengan teh.',65000,0,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(10,'01MA6H4HZ1PWZBMQ07BKXGPZ7G','Dimsum','Tanpa teh.',60000,0,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(11,'01MA6H4HZ52Q76P611D05XAJSP','Imunitas Booster','1 Immulift + 1 Aloe.',50000,0,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(12,'01MA6H4HZ986MFYTC7KB1FGTH8','Sport Nutrition','2 RS Pro.',70000,0,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(13,'01MA6H4HZEAANJ5XW6TV9FZ6DM','RS Pro 10 Hari','',700000,0,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL);
/*!40000 ALTER TABLE `menus` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_11_28_000001_create_settings_table',1),(5,'2026_11_28_000002_create_activity_logs_table',1),(6,'2026_11_28_000003_create_products_table',1),(7,'2026_11_28_000004_create_stock_movements_table',1),(8,'2026_11_28_000005_create_menus_table',1),(9,'2026_11_28_000006_create_menu_options_table',1),(10,'2026_11_28_000007_create_member_tiers_table',1),(11,'2026_11_28_000008_create_customers_table',1),(12,'2026_11_28_000009_create_member_tier_histories_table',1),(13,'2026_11_28_000010_create_transactions_table',1),(14,'2026_11_28_000011_create_transaction_items_table',1),(15,'2026_11_28_000012_create_transaction_item_addons_table',1),(16,'2026_11_28_000013_create_invoice_sequences_table',1),(17,'2026_11_28_000014_create_gym_passes_table',1),(18,'2026_11_30_000001_add_cost_and_description_to_products_table',1),(19,'2026_11_30_000002_add_cost_to_menu_options_table',1),(20,'2026_11_30_000003_create_shifts_table',1),(21,'2026_11_30_000004_create_cash_movements_table',1),(22,'2026_11_30_000005_add_payment_and_shift_to_transactions_table',1),(23,'2026_11_30_000006_add_cost_snapshot_to_transaction_items_table',1),(24,'2026_11_30_000007_backfill_transaction_payment_dates',1),(25,'2026_11_30_000008_drop_sku_and_min_stock_from_products_table',1),(26,'2026_12_13_000001_add_public_ids',1),(27,'2026_12_13_000002_add_points',1),(28,'2026_12_13_000003_change_points_to_decimal',1),(29,'2026_12_17_000001_update_receipt_width_to_80mm',1),(30,'2026_12_17_000002_update_inner_nutrition_prices_16_dec_2026',1),(31,'2026_12_19_000001_add_price_cost_stock_to_menus_table',1),(32,'2026_12_19_000002_create_menu_stock_movements_table',1),(33,'2026_12_19_000003_rename_member_tiers_to_discount_labels',1),(34,'2026_12_19_000004_sync_catalog_products_and_menus',1),(35,'2026_12_19_000005_zero_costs_and_stocks',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `price` bigint unsigned NOT NULL DEFAULT '0',
  `cost` bigint unsigned NOT NULL DEFAULT '0',
  `points` decimal(12,2) NOT NULL DEFAULT '0.00',
  `stock` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `products_public_id_unique` (`public_id`),
  KEY `products_name_index` (`name`),
  KEY `products_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'01MA6H4HVF4GRYW1MFEGFDSJWN','F1 SHAKE','VP 23,95. Shake nutrisi Formula 1.',625710,0,23.95,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(2,'01MA6H4HVKK2924M670GSS02TX','F2 MULTIVITAMIN','VP 24,70. Multivitamin Formula 2.',669660,0,24.70,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(3,'01MA6H4HVRQQKXXS7AAVZNXC2P','F3 PPP','VP 17,95. Personal Protein Powder.',587300,0,17.95,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(4,'01MA6H4HVWYQJPSFW7289P9V4F','NRG INSTANT TEA','VP 14,75. Teh instan NRG.',386500,0,14.75,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(5,'01MA6H4HW18JMV80B94D56EK87','HERBAL CONCENTRATE HC HONEY GINGER','VP 21,50. Herbal Concentrate rasa honey ginger.',588740,0,21.50,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(6,'01MA6H4HW692MMW2M6R06FS6W6','GREEN TEA POMEGRANATE','VP 28,25. Teh hijau rasa pomegranate.',766120,0,28.25,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(7,'01MA6H4HWB2FJ4QRQB0T8GZZH0','HERBAL ALOE CONT. ORI/MANGO/MANDARIN','VP 24,95. Herbal Aloe Concentrate varian original, mango, atau mandarin.',576200,0,24.95,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(8,'01MA6H4HWG1H5BX3VFXC462ZFQ','NUTRITION ACTIVE','VP 21,95. Nutrition Active.',601070,0,21.95,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(9,'01MA6H4HWM1GTMDED43285QM0K','CELL-U-LOSS','VP 15,75. Cell-U-Loss.',352090,0,15.75,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(10,'01MA6H4HWSAZ4Y8Y4Z3QXJHWYP','HERBALIFELINE 1000','VP 25,75. Herbalifeline 1000.',723610,0,25.75,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(11,'01MA6H4HWX6CKGRCN7B12ANKKW','MIXED FIBER APPLE','VP 22,95. Mixed Fiber rasa apple.',517150,0,22.95,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(12,'01MA6H4HX1K9QVN28AT62SWJA1','NITEWORKS','VP 29,90. Niteworks.',924300,0,29.90,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(13,'01MA6H4HX5YYGZP4QB5PF5QBP1','COLLAGEN PLUS POWDER','VP 43,55. Collagen Plus Powder.',1258410,0,43.55,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(14,'01MA6H4HX9V4XWMZKSPPR8WXZZ','IMMUNO TURMERIC','VP 22,30. Immunoturmeric.',592070,0,22.30,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(15,'01MA6H4HXDN4YPN3N1D7YZ8SWC','IMMU LIFT','VP 26,50. ImmuLift.',694530,0,26.50,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(16,'01MA6H4HXG3HYCARJY0S9MFYE1','SHARPSPEARMINT','VP 15,75. Sharpspearmint.',191760,0,15.75,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL),(17,'01MA6H4HXM7YQ6FTA1X260EDFB','H24 RS PRO','VP 39,65. H24 Rebuild Strength Pro.',1370960,0,39.65,0,1,'2026-12-19 06:51:55','2026-12-19 06:51:55',NULL);
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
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
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `updated_by` bigint unsigned DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`key`),
  KEY `settings_updated_by_foreign` (`updated_by`),
  CONSTRAINT `settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES ('gym_bonus_min_total','65000',NULL,'2026-12-19 06:51:54'),('gym_bonus_requires_product','0',NULL,'2026-12-19 06:51:54'),('gym_close_time','21:00',NULL,'2026-12-19 06:51:54'),('ktp_required','0',NULL,'2026-12-19 06:51:54'),('low_stock_threshold','5',NULL,'2026-12-19 06:51:54'),('receipt_footer','Terima kasih',NULL,'2026-12-19 06:51:54'),('receipt_width','48',NULL,'2026-12-19 06:51:54'),('spend_includes_menu','0',NULL,'2026-12-19 06:51:54'),('store_address','',NULL,'2026-12-19 06:51:54'),('store_name','Amy Bugar Fitness Club',NULL,'2026-12-19 06:51:54'),('store_phone','',NULL,'2026-12-19 06:51:54');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `shifts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `shifts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `opened_at` timestamp NOT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `opening_cash` bigint unsigned NOT NULL DEFAULT '0',
  `closing_cash` bigint unsigned DEFAULT NULL,
  `expected_cash` bigint DEFAULT NULL,
  `difference` bigint DEFAULT NULL,
  `closing_note` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `shifts_public_id_unique` (`public_id`),
  KEY `shifts_user_id_status_index` (`user_id`,`status`),
  KEY `shifts_status_opened_at_index` (`status`,`opened_at`),
  CONSTRAINT `shifts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `shifts` WRITE;
/*!40000 ALTER TABLE `shifts` DISABLE KEYS */;
/*!40000 ALTER TABLE `shifts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_movements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint unsigned NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `qty` int NOT NULL,
  `stock_after` int NOT NULL,
  `reference_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_movements_user_id_foreign` (`user_id`),
  KEY `stock_movements_product_id_created_at_index` (`product_id`,`created_at`),
  KEY `stock_movements_reference_type_reference_id_index` (`reference_type`,`reference_id`),
  KEY `stock_movements_type_index` (`type`),
  CONSTRAINT `stock_movements_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `stock_movements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `transaction_item_addons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transaction_item_addons` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `transaction_item_id` bigint unsigned NOT NULL,
  `menu_option_id` bigint unsigned DEFAULT NULL,
  `name_snapshot` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` bigint unsigned NOT NULL DEFAULT '0',
  `cost_price` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `transaction_item_addons_menu_option_id_foreign` (`menu_option_id`),
  KEY `transaction_item_addons_transaction_item_id_index` (`transaction_item_id`),
  CONSTRAINT `transaction_item_addons_menu_option_id_foreign` FOREIGN KEY (`menu_option_id`) REFERENCES `menu_options` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transaction_item_addons_transaction_item_id_foreign` FOREIGN KEY (`transaction_item_id`) REFERENCES `transaction_items` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `transaction_item_addons` WRITE;
/*!40000 ALTER TABLE `transaction_item_addons` DISABLE KEYS */;
/*!40000 ALTER TABLE `transaction_item_addons` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `transaction_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transaction_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `transaction_id` bigint unsigned NOT NULL,
  `item_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `product_id` bigint unsigned DEFAULT NULL,
  `menu_id` bigint unsigned DEFAULT NULL,
  `menu_option_id` bigint unsigned DEFAULT NULL,
  `name_snapshot` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `variant_snapshot` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit_price` bigint unsigned NOT NULL DEFAULT '0',
  `cost_price` bigint unsigned NOT NULL DEFAULT '0',
  `qty` int unsigned NOT NULL,
  `points_earned` decimal(12,2) NOT NULL DEFAULT '0.00',
  `line_subtotal` bigint unsigned NOT NULL DEFAULT '0',
  `discount_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `discount_amount` bigint unsigned NOT NULL DEFAULT '0',
  `line_total` bigint unsigned NOT NULL DEFAULT '0',
  `is_discountable` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `transaction_items_menu_option_id_foreign` (`menu_option_id`),
  KEY `transaction_items_transaction_id_index` (`transaction_id`),
  KEY `transaction_items_product_id_index` (`product_id`),
  KEY `transaction_items_menu_id_index` (`menu_id`),
  CONSTRAINT `transaction_items_menu_id_foreign` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transaction_items_menu_option_id_foreign` FOREIGN KEY (`menu_option_id`) REFERENCES `menu_options` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transaction_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transaction_items_transaction_id_foreign` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `transaction_items` WRITE;
/*!40000 ALTER TABLE `transaction_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `transaction_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_no` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `client_token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cashier_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned DEFAULT NULL,
  `customer_label` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subtotal` bigint unsigned NOT NULL DEFAULT '0',
  `discount_total` bigint unsigned NOT NULL DEFAULT '0',
  `grand_total` bigint unsigned NOT NULL DEFAULT '0',
  `spend_amount` bigint unsigned NOT NULL DEFAULT '0',
  `points_earned` decimal(12,2) NOT NULL DEFAULT '0.00',
  `payment_method` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'paid',
  `shift_id` bigint unsigned DEFAULT NULL,
  `settled_shift_id` bigint unsigned DEFAULT NULL,
  `amount_paid` bigint unsigned DEFAULT NULL,
  `change_amount` bigint unsigned NOT NULL DEFAULT '0',
  `tier_id_applied` bigint unsigned DEFAULT NULL,
  `discount_percent_applied` decimal(5,2) NOT NULL DEFAULT '0.00',
  `gym_pass_issued` tinyint(1) NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'completed',
  `paid_at` timestamp NOT NULL,
  `settled_at` timestamp NULL DEFAULT NULL,
  `settled_by` bigint unsigned DEFAULT NULL,
  `void_reason` text COLLATE utf8mb4_unicode_ci,
  `voided_by` bigint unsigned DEFAULT NULL,
  `voided_at` timestamp NULL DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transactions_invoice_no_unique` (`invoice_no`),
  UNIQUE KEY `transactions_client_token_unique` (`client_token`),
  UNIQUE KEY `transactions_public_id_unique` (`public_id`),
  KEY `transactions_tier_id_applied_foreign` (`tier_id_applied`),
  KEY `transactions_voided_by_foreign` (`voided_by`),
  KEY `transactions_paid_at_index` (`paid_at`),
  KEY `transactions_status_index` (`status`),
  KEY `transactions_customer_id_index` (`customer_id`),
  KEY `transactions_cashier_id_index` (`cashier_id`),
  KEY `transactions_status_paid_at_index` (`status`,`paid_at`),
  KEY `transactions_shift_id_foreign` (`shift_id`),
  KEY `transactions_settled_shift_id_foreign` (`settled_shift_id`),
  KEY `transactions_settled_by_foreign` (`settled_by`),
  KEY `transactions_payment_status_paid_at_index` (`payment_status`,`paid_at`),
  CONSTRAINT `transactions_cashier_id_foreign` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `transactions_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transactions_settled_by_foreign` FOREIGN KEY (`settled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transactions_settled_shift_id_foreign` FOREIGN KEY (`settled_shift_id`) REFERENCES `shifts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transactions_shift_id_foreign` FOREIGN KEY (`shift_id`) REFERENCES `shifts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transactions_tier_id_applied_foreign` FOREIGN KEY (`tier_id_applied`) REFERENCES `member_tiers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transactions_voided_by_foreign` FOREIGN KEY (`voided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `transactions` WRITE;
/*!40000 ALTER TABLE `transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `transactions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cashier',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_username_unique` (`username`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_public_id_unique` (`public_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'01MA6H4HV7CSZPHSAPS3JTSQAM','Owner','owner',NULL,NULL,'$2y$12$wcEdoQhpe/uEgxuCF0kN3uIWVjJvJAz3LN/5piE4jmjfhXd2TA7JW','owner',1,1,NULL,NULL,'2026-12-19 06:51:55','2026-12-19 06:51:55');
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

