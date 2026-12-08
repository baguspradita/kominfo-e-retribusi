USE `basefw_eretribusi`;

INSERT IGNORE INTO `actions` (`module_id`,`action_id`,`option`,`action`,`description`,`log`) VALUES
('usermanagement', 'user_available', 'user', 'available', 'List user yang belum masuk grup', 0),
('usermanagement', 'user_addExisting', 'user', 'addExisting', 'Tambah user existing ke grup', 1);

INSERT IGNORE INTO `group_has_actions` (`group_id`,`module_id`,`action_id`) VALUES
('admin','usermanagement','user_available'),
('admin','usermanagement','user_addExisting');

DELETE gh1 FROM group_has_users gh1
INNER JOIN group_has_users gh2
    ON gh1.group_id = gh2.group_id
   AND gh1.user_id = gh2.user_id
   AND gh1.id > gh2.id;

SET @idx_exists = (
    SELECT COUNT(1)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'group_has_users'
      AND index_name = 'group_user_unique'
);
SET @ddl = IF(@idx_exists = 0,
    'ALTER TABLE `group_has_users` ADD UNIQUE KEY `group_user_unique` (`group_id`,`user_id`) USING BTREE',
    'SELECT 1'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;