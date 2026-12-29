-- Patch hosting Gym Herbalife (29 Desember 2026)
-- Berisi perubahan database untuk revisi terbaru:
--   1. Kolom `kind` pada tabel `gym_passes` (pass 1 hari / 1 bulan)
--   2. Minimal belanja akses gym 1 hari menjadi Rp70.000
--   3. Pengaturan kata kunci produk untuk akses gym 1 bulan
--
-- Aman dijalankan berulang (idempotent) dan tidak menghapus data yang sudah ada.
-- WAJIB BACKUP DATABASE DULU sebelum import.
-- Jalankan lewat cPanel -> phpMyAdmin -> pilih database -> tab Import -> pilih file ini -> Import.

-- 1. Tambah kolom `kind` ke `gym_passes` jika belum ada
SET @has_kind := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'gym_passes'
    AND COLUMN_NAME = 'kind'
);
SET @sql_kind := IF(
  @has_kind = 0,
  'ALTER TABLE `gym_passes` ADD COLUMN `kind` varchar(20) NOT NULL DEFAULT ''daily'' AFTER `holder_label`',
  'SELECT 1'
);
PREPARE stmt_kind FROM @sql_kind;
EXECUTE stmt_kind;
DEALLOCATE PREPARE stmt_kind;

-- 2. Minimal belanja akses gym 1 hari: 65.000 -> 70.000
UPDATE `settings`
SET `value` = '70000', `updated_at` = NOW()
WHERE `key` = 'gym_bonus_min_total' AND `value` = '65000';

-- 3. Pengaturan produk yang mendapat akses gym 1 bulan
INSERT INTO `settings` (`key`, `value`, `updated_by`, `updated_at`)
SELECT 'gym_monthly_product_keywords', 'SHAKE, ALOE, TEA, PPP', NULL, NOW()
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `settings` WHERE `key` = 'gym_monthly_product_keywords'
);

UPDATE `settings`
SET `value` = 'SHAKE, ALOE, TEA, PPP', `updated_at` = NOW()
WHERE `key` = 'gym_monthly_product_keywords'
  AND (`value` IS NULL OR `value` = '');

-- 4. Catat migration agar sesuai dengan kode aplikasi
SET @next_batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_29_000001_add_kind_to_gym_passes_table', @next_batch
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `migrations`
  WHERE `migration` = '2026_12_29_000001_add_kind_to_gym_passes_table'
);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_29_000002_update_gym_pass_settings', @next_batch
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `migrations`
  WHERE `migration` = '2026_12_29_000002_update_gym_pass_settings'
);
