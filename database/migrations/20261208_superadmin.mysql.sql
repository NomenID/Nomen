-- 记录后台建号人：管理员只能删自己手动创建、创建未满 3 天的账号，其余走 sudo
ALTER TABLE `users`
  ADD COLUMN `created_by` int unsigned DEFAULT NULL COMMENT '后台建号的管理员 id；自注册为空' AFTER `role`,
  ADD KEY `idx_created_by` (`created_by`);
