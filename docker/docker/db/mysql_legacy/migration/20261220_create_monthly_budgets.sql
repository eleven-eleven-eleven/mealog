-- 月ごとの目標食費
CREATE TABLE IF NOT EXISTS `meal_manager`.`monthly_budgets` (
  `ym` char(7) NOT NULL COMMENT 'YYYY-MM',
  `amount` int unsigned NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ym`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
