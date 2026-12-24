-- ============================================================================
-- Xiuno BBS 4.1.0 数据库结构增量升级脚本（幂等，可重复执行）
-- 适用范围：从 Xiuno BBS 4.0.x 升级至 4.1.0
-- 默认表前缀：bbs_（如生产库使用自定义表前缀，请先批量替换 `bbs_`）
-- 建议执行前先完整备份数据库。
-- ============================================================================

-- 1. 扩大 bbs_ipaccess.attachsizes，避免超过 32KB 溢出
ALTER TABLE `bbs_ipaccess`
  MODIFY COLUMN `attachsizes` bigint(20) unsigned NOT NULL DEFAULT '0';

-- 2. bbs_haya_favorite 安全去重 + 升级 UNIQUE KEY tid_uid
DELETE f1 FROM `bbs_haya_favorite` f1
INNER JOIN `bbs_haya_favorite` f2
  ON f1.`tid` = f2.`tid` AND f1.`uid` = f2.`uid`
  AND f1.`create_date` > f2.`create_date`;

DROP PROCEDURE IF EXISTS `wy_bbs_upgrade_4_1_0`;
DELIMITER $$
CREATE PROCEDURE `wy_bbs_upgrade_4_1_0`()
BEGIN
  DECLARE v_non_unique INT DEFAULT 1;
  DECLARE v_cnt INT DEFAULT 0;

  -- bbs_haya_favorite: 仅当 tid_uid 不是唯一索引时转换
  SELECT IFNULL(MIN(`NON_UNIQUE`), -1) INTO v_non_unique
  FROM `information_schema`.`statistics`
  WHERE `table_schema` = DATABASE()
    AND `table_name` = 'bbs_haya_favorite'
    AND `index_name` = 'tid_uid';

  IF v_non_unique = 1 THEN
    ALTER TABLE `bbs_haya_favorite` DROP INDEX `tid_uid`, ADD UNIQUE KEY `tid_uid` (`tid`, `uid`);
  ELSEIF v_non_unique = -1 THEN
    ALTER TABLE `bbs_haya_favorite` ADD UNIQUE KEY `tid_uid` (`tid`, `uid`);
  END IF;

  -- bbs_post_like: 安全去重后升级 UNIQUE KEY pid_uid
  DELETE l1 FROM `bbs_post_like` l1
  INNER JOIN `bbs_post_like` l2
    ON l1.`pid` = l2.`pid` AND l1.`uid` = l2.`uid`
    AND l1.`create_date` > l2.`create_date`;

  SELECT IFNULL(MIN(`NON_UNIQUE`), -1) INTO v_non_unique
  FROM `information_schema`.`statistics`
  WHERE `table_schema` = DATABASE()
    AND `table_name` = 'bbs_post_like'
    AND `index_name` = 'pid_uid';

  IF v_non_unique = 1 THEN
    ALTER TABLE `bbs_post_like` DROP INDEX `pid_uid`, ADD UNIQUE KEY `pid_uid` (`pid`, `uid`);
  ELSEIF v_non_unique = -1 THEN
    ALTER TABLE `bbs_post_like` ADD UNIQUE KEY `pid_uid` (`pid`, `uid`);
  END IF;

  -- bbs_user: 新增 sso_uid 列 + 唯一索引（允许多个 NULL 兼容存量账号）
  SELECT COUNT(*) INTO v_cnt
  FROM `information_schema`.`columns`
  WHERE `table_schema` = DATABASE()
    AND `table_name` = 'bbs_user'
    AND `column_name` = 'sso_uid';

  IF v_cnt = 0 THEN
    ALTER TABLE `bbs_user`
      ADD COLUMN `sso_uid` int(11) unsigned DEFAULT NULL COMMENT '统一认证中心UID' AFTER `uid`,
      ADD UNIQUE KEY `sso_uid` (`sso_uid`);
  END IF;

  -- bbs_user: 新增 token_ver 列（用于服务端令牌撤销）
  SELECT COUNT(*) INTO v_cnt
  FROM `information_schema`.`columns`
  WHERE `table_schema` = DATABASE()
    AND `table_name` = 'bbs_user'
    AND `column_name` = 'token_ver';

  IF v_cnt = 0 THEN
    ALTER TABLE `bbs_user`
      ADD COLUMN `token_ver` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '令牌版本号' AFTER `salt`;
  END IF;
END$$
DELIMITER ;

CALL `wy_bbs_upgrade_4_1_0`();
DROP PROCEDURE IF EXISTS `wy_bbs_upgrade_4_1_0`;

-- 3. 重算收藏与点赞计数
UPDATE `bbs_thread` t
SET t.`favorites` = (SELECT COUNT(*) FROM `bbs_haya_favorite` f WHERE f.`tid` = t.`tid`);

UPDATE `bbs_post` p
SET p.`likes` = (SELECT COUNT(*) FROM `bbs_post_like` l WHERE l.`pid` = p.`pid`);
