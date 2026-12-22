-- 食事・タグ・目標食費をアカウントごとに分ける
-- 既存データは @owner_email のユーザーに紐づける。実行前に設定すること
--   例：SET @owner_email = 'you@example.com';
SET @owner_id = (SELECT id FROM `meal_manager`.`users` WHERE email = @owner_email);

-- 対象ユーザーが居ないと@owner_idがNULLになり、下のMODIFY ... NOT NULLでエラーになって止まる
-- ===== meals =====
ALTER TABLE `meal_manager`.`meals` ADD COLUMN `user_id` int unsigned NULL AFTER `id`;
UPDATE `meal_manager`.`meals` SET `user_id` = @owner_id WHERE `user_id` IS NULL;
ALTER TABLE `meal_manager`.`meals`
  MODIFY `user_id` int unsigned NOT NULL,
  ADD KEY `idx_meals_user_date` (`user_id`, `meal_date`),
  ADD CONSTRAINT `fk_meals_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

-- ===== tags(同じ名前のタグもユーザーごとに別物として持つ) =====
ALTER TABLE `meal_manager`.`tags` ADD COLUMN `user_id` int unsigned NULL AFTER `id`;
UPDATE `meal_manager`.`tags` SET `user_id` = @owner_id WHERE `user_id` IS NULL;
ALTER TABLE `meal_manager`.`tags`
  MODIFY `user_id` int unsigned NOT NULL,
  DROP INDEX `uq_tags_name`,
  ADD UNIQUE KEY `uq_tags_user_name` (`user_id`, `name`),
  ADD CONSTRAINT `fk_tags_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

-- ===== monthly_budgets(主キーを ユーザー+年月 に) =====
ALTER TABLE `meal_manager`.`monthly_budgets` ADD COLUMN `user_id` int unsigned NULL FIRST;
UPDATE `meal_manager`.`monthly_budgets` SET `user_id` = @owner_id WHERE `user_id` IS NULL;
ALTER TABLE `meal_manager`.`monthly_budgets`
  MODIFY `user_id` int unsigned NOT NULL,
  DROP PRIMARY KEY,
  ADD PRIMARY KEY (`user_id`, `ym`),
  ADD CONSTRAINT `fk_budgets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
