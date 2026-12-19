-- Patch tambahan hosting Gym Herbalife (19 Desember 2026)
-- Gunakan file ini HANYA jika database hosting sudah pernah di-import update-2026-12-19-hosting.sql sebelumnya.
-- Jalankan lewat phpMyAdmin -> pilih database -> tab Import. Backup dulu.

UPDATE `products` SET `cost` = 0, `stock` = 0, `updated_at` = NOW() WHERE `deleted_at` IS NULL;
UPDATE `menus` SET `cost` = 0, `stock` = 0, `updated_at` = NOW() WHERE `deleted_at` IS NULL;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_19_000005_zero_costs_and_stocks', 2 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_19_000005_zero_costs_and_stocks');
