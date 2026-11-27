-- RBAC 细化：菜单 + 增删改查动作权限
--
-- 新的权限目录写在 RbacService::permissionCatalog()，打开「员工与权限 → 角色」
-- 页面时会自动幂等补齐缺失的权限项，无需手工插入。
--
-- 本脚本只做两件事：
-- 1) 把旧的「管理」类粗粒度权限回填成新的动作权限，保证老角色不丢权限；
-- 2) 停用旧的粗粒度权限，避免和新权限重复展示。

INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`)
SELECT rp.role_id, np.id
FROM `fa_role_permissions` rp
JOIN `fa_permissions` op ON op.id = rp.permission_id
JOIN `fa_permissions` np ON np.code IN (
    'product.create', 'product.edit', 'product.delete', 'product.publish', 'product.group.manage'
)
WHERE op.code = 'product.manage'
  AND NOT EXISTS (
      SELECT 1 FROM `fa_role_permissions` x
      WHERE x.role_id = rp.role_id AND x.permission_id = np.id
  );

INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`)
SELECT rp.role_id, np.id
FROM `fa_role_permissions` rp
JOIN `fa_permissions` op ON op.id = rp.permission_id
JOIN `fa_permissions` np ON np.code IN (
    'supplier.create', 'supplier.edit', 'supplier.delete', 'supplier.test'
)
WHERE op.code = 'supplier.manage'
  AND NOT EXISTS (
      SELECT 1 FROM `fa_role_permissions` x
      WHERE x.role_id = rp.role_id AND x.permission_id = np.id
  );

INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`)
SELECT rp.role_id, np.id
FROM `fa_role_permissions` rp
JOIN `fa_permissions` op ON op.id = rp.permission_id
JOIN `fa_permissions` np ON np.code IN ('doc.create', 'doc.edit', 'doc.delete', 'media.upload', 'media.delete')
WHERE op.code = 'doc.manage'
  AND NOT EXISTS (
      SELECT 1 FROM `fa_role_permissions` x
      WHERE x.role_id = rp.role_id AND x.permission_id = np.id
  );

INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`)
SELECT rp.role_id, np.id
FROM `fa_role_permissions` rp
JOIN `fa_permissions` op ON op.id = rp.permission_id
JOIN `fa_permissions` np ON np.code IN ('activity.create', 'activity.edit', 'activity.delete')
WHERE op.code = 'activity.manage'
  AND NOT EXISTS (
      SELECT 1 FROM `fa_role_permissions` x
      WHERE x.role_id = rp.role_id AND x.permission_id = np.id
  );

INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`)
SELECT rp.role_id, np.id
FROM `fa_role_permissions` rp
JOIN `fa_permissions` op ON op.id = rp.permission_id
JOIN `fa_permissions` np ON np.code IN ('staff.create', 'staff.edit', 'staff.delete')
WHERE op.code = 'staff.manage'
  AND NOT EXISTS (
      SELECT 1 FROM `fa_role_permissions` x
      WHERE x.role_id = rp.role_id AND x.permission_id = np.id
  );

INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`)
SELECT rp.role_id, np.id
FROM `fa_role_permissions` rp
JOIN `fa_permissions` op ON op.id = rp.permission_id
JOIN `fa_permissions` np ON np.code IN ('role.view', 'role.edit')
WHERE op.code = 'role.manage'
  AND NOT EXISTS (
      SELECT 1 FROM `fa_role_permissions` x
      WHERE x.role_id = rp.role_id AND x.permission_id = np.id
  );

INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`)
SELECT rp.role_id, np.id
FROM `fa_role_permissions` rp
JOIN `fa_permissions` op ON op.id = rp.permission_id
JOIN `fa_permissions` np ON np.code IN (
    'settings.home', 'settings.footer', 'settings.nav', 'settings.notfound', 'settings.legacy'
)
WHERE op.code = 'settings.site'
  AND NOT EXISTS (
      SELECT 1 FROM `fa_role_permissions` x
      WHERE x.role_id = rp.role_id AND x.permission_id = np.id
  );

INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`)
SELECT rp.role_id, np.id
FROM `fa_role_permissions` rp
JOIN `fa_permissions` op ON op.id = rp.permission_id
JOIN `fa_permissions` np ON np.code IN ('media.view')
WHERE op.code = 'doc.view'
  AND NOT EXISTS (
      SELECT 1 FROM `fa_role_permissions` x
      WHERE x.role_id = rp.role_id AND x.permission_id = np.id
  );

UPDATE `fa_permissions`
SET `status` = 0
WHERE `code` IN ('product.manage', 'supplier.manage', 'staff.manage', 'role.manage', 'doc.manage', 'activity.manage');
