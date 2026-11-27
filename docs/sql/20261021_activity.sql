-- 最新活动功能（首次部署时执行一次）
-- 活动沿用 fa_articles 的 activity 分类，新增 3 个活动字段。

ALTER TABLE fa_articles
  ADD COLUMN activity_status varchar(20) NOT NULL DEFAULT 'ongoing' AFTER cover,
  ADD COLUMN activity_badge varchar(40) NOT NULL DEFAULT '' AFTER activity_status,
  ADD COLUMN activity_time varchar(100) NOT NULL DEFAULT '' AFTER activity_badge;

-- 已有活动文章补齐状态与封面路径（按实际 ID 调整）。
UPDATE fa_articles SET activity_status='ongoing',  activity_badge='热门', activity_time='2026-01-01 ~ 2026-12-31', cover='assets/images/sky/hero-3.png' WHERE category='activity' AND title='香港云服务器 五折特惠';
UPDATE fa_articles SET activity_status='ongoing',  activity_badge='特价', activity_time='2026-01-01 ~ 2026-12-31', cover='assets/images/sky/hero-1.jpg' WHERE category='activity' AND title='成都高防 4核8G 特价 49/月';
UPDATE fa_articles SET activity_status='longterm', activity_badge='长期', activity_time='长期有效', cover='assets/images/sky/news-2.jpg' WHERE category='activity' AND title='新用户注册礼包';
UPDATE fa_articles SET activity_status='upcoming', activity_badge='预告', activity_time='2026-11-01 ~ 2026-11-30', cover='assets/images/sky/hero-4.jpg' WHERE category='activity' AND title='美国 CERA 年付惊喜价';
UPDATE fa_articles SET activity_status='ended',    activity_badge='活动', activity_time='2026-06-01 ~ 2026-08-31', cover='assets/images/sky/hero-2.png' WHERE category='activity' AND title='浙江 16核16G 特价 109/月';
UPDATE fa_articles SET activity_status='ended',    activity_badge='活动', activity_time='2026-05-01 ~ 2026-05-07', cover='assets/images/sky/news-3.jpg' WHERE category='activity' AND title='五一特惠 云服务折扣季';

-- 导航「最新活动」指向活动页。
UPDATE fa_nav SET url='/activity' WHERE label='最新活动';

-- 后台权限：活动查看 / 管理。
INSERT INTO fa_permissions (parent_id,name,code,type,sort,status,created_at)
SELECT 0,'活动管理','activity.view','menu',45,1,NOW()
WHERE NOT EXISTS (SELECT 1 FROM fa_permissions WHERE code='activity.view');

SET @pid := (SELECT id FROM fa_permissions WHERE code='activity.view' LIMIT 1);

INSERT INTO fa_permissions (parent_id,name,code,type,sort,status,created_at)
SELECT @pid,'管理活动','activity.manage','action',46,1,NOW()
WHERE NOT EXISTS (SELECT 1 FROM fa_permissions WHERE code='activity.manage');
