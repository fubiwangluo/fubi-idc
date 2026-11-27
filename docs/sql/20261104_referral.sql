-- 推介计划：邀请码、邀请关系、佣金记录。

ALTER TABLE fa_users
    ADD COLUMN referrer_id INT UNSIGNED NOT NULL DEFAULT 0 AFTER role,
    ADD COLUMN referral_code VARCHAR(16) NULL DEFAULT NULL AFTER referrer_id;

UPDATE fa_users
SET referral_code = UPPER(SUBSTRING(MD5(CONCAT(id, '-', RAND(), '-', NOW())), 1, 8))
WHERE referral_code = '';

ALTER TABLE fa_users
    ADD UNIQUE KEY uq_referral_code (referral_code),
    ADD KEY idx_referrer (referrer_id);

CREATE TABLE IF NOT EXISTS fa_referrals (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    referrer_id INT UNSIGNED NOT NULL DEFAULT 0,
    invitee_id INT UNSIGNED NOT NULL DEFAULT 0,
    invoice_id INT UNSIGNED NOT NULL DEFAULT 0,
    order_id INT UNSIGNED NOT NULL DEFAULT 0,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    commission DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status VARCHAR(20) NOT NULL DEFAULT 'credited',
    description VARCHAR(255) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_invoice (invoice_id),
    KEY idx_referrer (referrer_id),
    KEY idx_invitee (invitee_id),
    KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT IGNORE INTO fa_settings (k, v) VALUES
    ('referral_enabled', '0'),
    ('referral_rate', '5.00'),
    ('referral_note', '邀请好友注册并消费，即可获得订单金额一定比例的余额奖励。'),
    ('referral_hold_days', '7');

CREATE TABLE IF NOT EXISTS fa_referral_withdrawals (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL DEFAULT 0,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    method VARCHAR(30) NOT NULL DEFAULT 'alipay',
    account VARCHAR(190) NOT NULL DEFAULT '',
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    note VARCHAR(255) NOT NULL DEFAULT '',
    admin_id INT UNSIGNED NOT NULL DEFAULT 0,
    reviewed_at DATETIME NULL DEFAULT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_user (user_id),
    KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT IGNORE INTO fa_settings (k, v) VALUES
    ('referral_withdraw_enabled', '0'),
    ('referral_min_withdraw', '10');
