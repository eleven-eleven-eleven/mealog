-- 食事ごとの画像(最大3枚)。meals.image_pathには1枚目(サムネイル)を入れる
CREATE TABLE IF NOT EXISTS `meal_manager`.`meal_images` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `meal_id` int NOT NULL,
  `image_path` varchar(500) NOT NULL,
  `sort_order` tinyint unsigned NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_meal_images_meal` (`meal_id`, `sort_order`),
  CONSTRAINT `fk_meal_images_meal` FOREIGN KEY (`meal_id`) REFERENCES `meals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 既存データの画像を1枚目として移行
INSERT INTO `meal_manager`.`meal_images` (meal_id, image_path, sort_order)
SELECT m.id, m.image_path, 0 FROM `meal_manager`.`meals` m
WHERE m.image_path IS NOT NULL AND m.image_path <> ''
  AND NOT EXISTS (SELECT 1 FROM `meal_manager`.`meal_images` i WHERE i.meal_id = m.id);
