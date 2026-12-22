-- コメント用タグ
CREATE TABLE IF NOT EXISTS `meal_manager`.`tags` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(30) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tags_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 食事とタグの中間テーブル(食事を物理削除すると紐づけも消える)
CREATE TABLE IF NOT EXISTS `meal_manager`.`meal_tags` (
  `meal_id` int NOT NULL,
  `tag_id` int unsigned NOT NULL,
  PRIMARY KEY (`meal_id`, `tag_id`),
  KEY `idx_meal_tags_tag` (`tag_id`),
  CONSTRAINT `fk_meal_tags_meal` FOREIGN KEY (`meal_id`) REFERENCES `meals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_meal_tags_tag`  FOREIGN KEY (`tag_id`)  REFERENCES `tags` (`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `meal_manager`.`tags` (`name`) VALUES ('栄養学'), ('歴史');
