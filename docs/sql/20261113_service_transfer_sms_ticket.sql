-- 服务过户
CREATE TABLE IF NOT EXISTS fa_service_transfers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  number VARCHAR(40) NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  from_user_id INT UNSIGNED NOT NULL,
  to_user_id INT UNSIGNED NOT NULL,
  reason VARCHAR(255) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  admin_id INT UNSIGNED NOT NULL DEFAULT 0,
  admin_note VARCHAR(255) NOT NULL DEFAULT '',
  reviewed_at DATETIME NULL DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_number (number),
  KEY idx_service (service_id),
  KEY idx_from (from_user_id),
  KEY idx_to (to_user_id),
  KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 优惠码限定计费周期
ALTER TABLE fa_coupons
  ADD COLUMN cycles VARCHAR(255) NOT NULL DEFAULT '' AFTER product_ids;

-- 活动倒计时：结构化开始/结束时间
ALTER TABLE fa_articles
  ADD COLUMN activity_starts_at DATETIME NULL DEFAULT NULL AFTER activity_time,
  ADD COLUMN activity_ends_at DATETIME NULL DEFAULT NULL AFTER activity_starts_at;
