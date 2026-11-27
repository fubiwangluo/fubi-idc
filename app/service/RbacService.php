<?php
declare(strict_types=1);

namespace app\service;

use app\model\Department;
use app\model\Role;
use app\model\Staff;
use app\model\StaffLog;
use think\facade\Db;
use think\facade\Session;

/**
 * 员工认证、RBAC 权限、数据范围与后台菜单。
 */
class RbacService
{
    private bool $loaded = false;
    private ?array $current = null;

    public function __construct(private AuthService $auth)
    {
    }

    public function current(): ?array
    {
        if ($this->loaded) {
            return $this->current;
        }
        $this->loaded = true;
        $sid = (int) Session::get('staff_id', 0);
        if (!$sid) {
            return null;
        }
        $row = Staff::alias('s')
            ->field('s.*, d.name AS department_name')
            ->leftJoin('departments d', 'd.id = s.department_id')
            ->where('s.id', $sid)
            ->where('s.status', 1)
            ->find();
        if (!$row) {
            Session::delete('staff_id');
            return null;
        }

        $roles = Role::alias('r')
            ->join('staff_roles sr', 'sr.role_id = r.id')
            ->where('sr.staff_id', $sid)
            ->where('r.status', 1)
            ->order('r.id', 'asc')
            ->select()
            ->toArray();

        $isSuper = (bool) $row['is_super'];
        foreach ($roles as $role) {
            if ((int) $role['is_super'] === 1) {
                $isSuper = true;
            }
        }

        if ($isSuper) {
            $permissions = Db::name('permissions')->where('status', 1)->column('code');
        } else {
            $permissions = Db::name('permissions')->alias('p')
                ->join('role_permissions rp', 'rp.permission_id = p.id')
                ->join('staff_roles sr', 'sr.role_id = rp.role_id')
                ->where('sr.staff_id', $sid)
                ->where('p.status', 1)
                ->distinct(true)
                ->column('p.code');
        }

        $rank  = ['assigned' => 1, 'self' => 2, 'department' => 3, 'department_children' => 4, 'all' => 5];
        $scope = 'assigned';
        foreach ($roles as $role) {
            $s = (string) $role['data_scope'];
            if (isset($rank[$s]) && $rank[$s] > $rank[$scope]) {
                $scope = $s;
            }
        }
        if ($isSuper) {
            $scope = 'all';
        }

        $data                = $row->toArray();
        $data['is_super']    = $isSuper;
        $data['roles']       = $roles;
        $data['permissions'] = $permissions;
        $data['data_scope']  = $scope;
        $this->current       = $data;
        return $this->current;
    }

    public function can(string $code): bool
    {
        $staff = $this->current();
        if (!$staff) {
            return false;
        }
        if ($staff['is_super']) {
            return true;
        }
        return in_array($code, $staff['permissions'], true);
    }

    /**
     * 判断指定员工是否拥有某个权限（用于按部门发送工单通知）。
     */
    public function staffHasPermission(int $staffId, string $code): bool
    {
        if ($staffId <= 0 || '' === $code) {
            return false;
        }
        $staff = Staff::field('id,is_super')->where('id', $staffId)->where('status', 1)->find();
        if (!$staff) {
            return false;
        }
        if ((int) $staff['is_super'] === 1) {
            return true;
        }
        return Db::name('role_permissions')->alias('rp')
            ->join('staff_roles sr', 'sr.role_id = rp.role_id')
            ->join('roles r', 'r.id = rp.role_id')
            ->join('permissions p', 'p.id = rp.permission_id')
            ->where('sr.staff_id', $staffId)
            ->where('r.status', 1)
            ->where('p.status', 1)
            ->where('p.code', $code)
            ->count() > 0;
    }

    public function canAny(array $codes): bool
    {
        foreach ($codes as $code) {
            if ($this->can($code)) {
                return true;
            }
        }
        return false;
    }

    public function menu(): array
    {
        return [
            [
                'key'        => 'dashboard',
                'label'      => '仪表盘',
                'icon'       => 'bi-speedometer2',
                'url'        => fubi_url('admin'),
                'permission' => 'dashboard.view',
            ],
            [
                'key'        => 'support',
                'label'      => '客户与工单',
                'icon'       => 'bi-headset',
                'url'        => '',
                'permission' => '',
                'children'   => [
                    ['key' => 'tickets', 'label' => '工单管理', 'icon' => 'bi-chat-square-text', 'url' => fubi_url('admin/tickets'), 'permission' => 'ticket.view'],
                    ['key' => 'customers', 'label' => '客户管理', 'icon' => 'bi-people', 'url' => fubi_url('admin/customers'), 'permission' => 'customer.view'],
                    ['key' => 'services', 'label' => '全部服务', 'icon' => 'bi-box-seam', 'url' => fubi_url('admin/services'), 'permission' => 'customer.view'],
                    ['key' => 'service-monitors', 'label' => '服务监控', 'icon' => 'bi-activity', 'url' => fubi_url('admin/service-monitors'), 'permission' => 'customer.view'],
                    ['key' => 'realname', 'label' => '实名审核', 'icon' => 'bi-person-vcard', 'url' => fubi_url('admin/realname'), 'permission' => 'realname.view'],
                ],
            ],
            [
                'key'            => 'finance',
                'label'          => '财务中心',
                'icon'           => 'bi-wallet2',
                'url'            => fubi_url('admin/finance'),
                'permission'     => '',
                'permission_any' => ['finance.order.view', 'finance.invoice.view', 'finance.service.view', 'recharge.view', 'finance.refund.approve', 'finance.invoice.manage'],
            ],
            [
                'key'            => 'catalog',
                'label'          => '商品与上游',
                'icon'           => 'bi-box-seam',
                'url'            => fubi_url('admin/products'),
                'permission'     => '',
                'permission_any' => ['product.view', 'supplier.view'],
            ],
            [
                'key'            => 'content',
                'label'          => '内容运营',
                'icon'           => 'bi-collection',
                'url'            => fubi_url('admin/content'),
                'permission'     => '',
                'permission_any' => ['doc.view', 'activity.view', 'media.view'],
            ],
            [
                'key'            => 'marketing',
                'label'          => '营销推广',
                'icon'           => 'bi-megaphone',
                'url'            => fubi_url('admin/marketing'),
                'permission'     => '',
                'permission_any' => ['coupon.view', 'referral.view', 'settings.referral'],
            ],
            [
                'key'            => 'site-settings',
                'label'          => '网站设置',
                'icon'           => 'bi-window',
                'url'            => fubi_url('admin/settings/site-hub'),
                'permission'     => '',
                'permission_any' => ['settings.site', 'settings.home', 'settings.footer', 'settings.notfound', 'settings.nav', 'settings.legacy', 'settings.legal'],
            ],
            [
                'key'        => 'system-settings',
                'label'      => '系统设置',
                'icon'       => 'bi-gear',
                'url'        => '',
                'permission' => '',
                'children'   => [
                    ['key' => 'plugins', 'label' => '接口插件', 'icon' => 'bi-puzzle', 'url' => fubi_url('admin/plugins/payment'), 'permission' => 'plugin.view'],
                    ['key' => 'auth-settings', 'label' => '登录与认证', 'icon' => 'bi-person-check', 'url' => fubi_url('admin/settings/auth'), 'permission_any' => ['settings.auth', 'settings.mail', 'settings.sms', 'settings.wechat', 'settings.realname']],
                    ['key' => 'settings-payment', 'label' => '支付设置', 'icon' => 'bi-credit-card', 'url' => fubi_url('admin/settings/payment'), 'permission' => 'settings.payment'],
                    ['key' => 'settings-lifecycle', 'label' => '服务到期策略', 'icon' => 'bi-clock-history', 'url' => fubi_url('admin/settings/lifecycle'), 'permission' => 'settings.lifecycle'],
                ],
            ],
            [
                'key'        => 'security',
                'label'      => '权限与安全',
                'icon'       => 'bi-shield-lock',
                'url'        => '',
                'permission' => '',
                'children'   => [
                    ['key' => 'permissions', 'label' => '权限管理', 'icon' => 'bi-shield-lock', 'url' => fubi_url('admin/permissions'), 'permission_any' => ['staff.view', 'role.view']],
                    ['key' => 'audit', 'label' => '审计日志', 'icon' => 'bi-journal-text', 'url' => fubi_url('admin/audit'), 'permission' => 'audit.view'],
                ],
            ],
        ];
    }

    public function login(string $username, string $password, string $ip): array
    {
        $row = Staff::where('username', trim($username))->find();
        if (!$row || (int) $row['status'] !== 1 || !$this->auth->verifyPassword($password, (string) $row['password_hash'])) {
            throw new \RuntimeException('用户名或密码不正确。');
        }
        if ($this->auth->passwordNeedsUpgrade((string) $row['password_hash'])) {
            Staff::where('id', (int) $row['id'])->update(['password_hash' => $this->auth->hashPassword($password)]);
        }
        Session::regenerate(true);
        Session::set('staff_id', (int) $row['id']);
        Staff::where('id', (int) $row['id'])->update([
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $ip,
        ]);
        $this->loaded  = false;
        $this->current = null;
        $this->log('login', 'staff', (int) $row['id'], '', (int) $row['id']);
        return $row->toArray();
    }

    public function logout(): void
    {
        $staff = $this->current();
        if ($staff) {
            $this->log('logout', 'staff', (int) $staff['id'], '', (int) $staff['id']);
        }
        Session::delete('staff_id');
        Session::regenerate(true);
        $this->loaded  = false;
        $this->current = null;
    }

    public function changePassword(array $staff, string $current, string $new, string $confirm): array
    {
        if (!$this->auth->verifyPassword($current, (string) $staff['password_hash'])) {
            return ['ok' => false, 'error' => '当前密码不正确。'];
        }
        if (mb_strlen($new) < 8) {
            return ['ok' => false, 'error' => '新密码至少 8 位。'];
        }
        if (!hash_equals($new, $confirm)) {
            return ['ok' => false, 'error' => '两次输入的新密码不一致。'];
        }
        Staff::where('id', (int) $staff['id'])->update([
            'password_hash' => $this->auth->hashPassword($new),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true];
    }

    public function log(string $action, string $targetType = '', int $targetId = 0, string $detail = '', ?int $staffId = null): void
    {
        if (null === $staffId) {
            $staff   = $this->current();
            $staffId = $staff ? (int) $staff['id'] : 0;
        }
        if (!$staffId) {
            return;
        }
        StaffLog::create([
            'staff_id'    => $staffId,
            'action'      => $action,
            'target_type' => $targetType,
            'target_id'   => $targetId,
            'detail'      => $detail,
            'ip'          => substr((string) request()->ip(), 0, 45),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    public function maskEmail(string $email): string
    {
        if ('' === $email || false === strpos($email, '@')) {
            return $email;
        }
        [$name, $domain] = explode('@', $email, 2);
        return mb_substr($name, 0, 2) . '***@' . $domain;
    }

    public function staffRows(): array
    {
        return Staff::alias('s')
            ->field('s.*, d.name AS department_name, (SELECT GROUP_CONCAT(r.name ORDER BY r.id SEPARATOR "、") FROM fa_roles r INNER JOIN fa_staff_roles sr ON sr.role_id = r.id WHERE sr.staff_id = s.id) AS role_names')
            ->leftJoin('departments d', 'd.id = s.department_id')
            ->order('s.id', 'desc')
            ->select()
            ->toArray();
    }

    public function departmentList(): array
    {
        return Department::where('status', 1)->order('sort', 'asc')->order('id', 'asc')->select()->toArray();
    }

    public function roleList(): array
    {
        return Role::where('status', 1)->order('is_super', 'desc')->order('id', 'asc')->select()->toArray();
    }

    public function createStaff(array $data, array $actor): int
    {
        $username = trim((string) ($data['username'] ?? ''));
        $display  = trim((string) ($data['display_name'] ?? ''));
        $email    = trim((string) ($data['email'] ?? ''));
        $phone    = trim((string) ($data['phone'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $deptId   = (int) ($data['department_id'] ?? 0);
        $roleIds  = array_map('intval', (array) ($data['roles'] ?? []));

        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
            throw new \RuntimeException('用户名需为 3-30 位字母、数字或下划线。');
        }
        if ('' === $display) {
            throw new \RuntimeException('请填写员工姓名。');
        }
        if (mb_strlen($password) < 8) {
            throw new \RuntimeException('密码至少 8 位。');
        }
        if (!$roleIds) {
            throw new \RuntimeException('请至少选择一个可分配的角色。');
        }

        $allowed = [];
        $owned   = empty($actor['is_super']) ? $this->ownedPermissionIds($actor) : [];
        foreach (Role::where('status', 1)->field('id,is_super')->select() as $role) {
            if ((int) $role['is_super'] === 1) {
                if (empty($actor['is_super'])) {
                    continue;
                }
                $allowed[] = (int) $role['id'];
                continue;
            }
            if (empty($actor['is_super'])) {
                // 只能分配「权限集合不超过自己」的角色，避免越权创建高权限账号。
                $rolePerms = array_map('intval', Db::name('role_permissions')->where('role_id', (int) $role['id'])->column('permission_id'));
                if ($rolePerms && array_diff($rolePerms, $owned)) {
                    continue;
                }
            }
            $allowed[] = (int) $role['id'];
        }
        $roleIds = array_values(array_intersect(array_unique($roleIds), $allowed));
        if (!$roleIds) {
            throw new \RuntimeException('请至少选择一个可分配的角色。');
        }
        if (Staff::where('username', $username)->value('id')) {
            throw new \RuntimeException('该用户名已存在。');
        }

        $id = Staff::create([
            'username'      => $username,
            'password_hash' => $this->auth->hashPassword($password),
            'display_name'  => $display,
            'email'         => $email,
            'phone'         => $phone,
            'department_id' => $deptId,
            'status'        => 1,
            'is_super'      => 0,
            'created_at'    => date('Y-m-d H:i:s'),
        ])->id;
        foreach ($roleIds as $rid) {
            Db::name('staff_roles')->insert(['staff_id' => (int) $id, 'role_id' => $rid]);
        }
        $this->log('staff.create', 'staff', (int) $id, $username);
        return (int) $id;
    }

    public function toggleStaff(int $id, array $actor): array
    {
        if ((int) $actor['id'] === $id) {
            throw new \RuntimeException('不能停用当前登录账号。');
        }
        $row = Staff::field('id,status,display_name,is_super')->where('id', $id)->find();
        if (!$row) {
            throw new \RuntimeException('员工不存在。');
        }
        if ((int) $row['is_super'] === 1 && empty($actor['is_super'])) {
            throw new \RuntimeException('只有超级管理员可以停用超级管理员。');
        }
        // 非超管不能停用权限高于自己的员工，避免越权打击高权限账号。
        if (empty($actor['is_super']) && (int) $row['status'] === 1) {
            $targetPerms = array_map('intval', Db::name('role_permissions')->alias('rp')
                ->join('staff_roles sr', 'sr.role_id = rp.role_id')
                ->where('sr.staff_id', $id)
                ->column('rp.permission_id'));
            $owned = $this->ownedPermissionIds($actor);
            if ($targetPerms && array_diff($targetPerms, $owned)) {
                throw new \RuntimeException('不能停用权限高于自己的员工。');
            }
        }
        $new = (int) $row['status'] === 1 ? 0 : 1;
        Staff::where('id', $id)->update(['status' => $new, 'updated_at' => date('Y-m-d H:i:s')]);
        $this->log('staff.toggle', 'staff', $id, $new ? '启用' : '停用');
        return ['name' => (string) $row['display_name'], 'enabled' => (bool) $new];
    }

    public function roleRows(): array
    {
        return Role::alias('r')
            ->field('r.*, (SELECT COUNT(*) FROM fa_role_permissions rp WHERE rp.role_id = r.id) AS permission_count, (SELECT COUNT(*) FROM fa_staff_roles sr WHERE sr.role_id = r.id) AS staff_count')
            ->order('r.is_super', 'desc')
            ->order('r.id', 'asc')
            ->select()
            ->toArray();
    }

    public function findRole(int $id): ?array
    {
        $row = Role::find($id);
        return $row ? $row->toArray() : null;
    }

    /**
     * 当前操作者拥有的权限 ID（用于限制可授予范围）。
     *
     * @return array<int,int>
     */
    private function ownedPermissionIds(array $actor): array
    {
        if (!empty($actor['is_super'])) {
            return array_map('intval', Db::name('permissions')->where('status', 1)->column('id'));
        }
        $codes = array_values(array_filter(array_map('strval', (array) ($actor['permissions'] ?? []))));
        if (!$codes) {
            return [];
        }
        return array_map('intval', Db::name('permissions')->whereIn('code', $codes)->column('id'));
    }

    public function updateRole(int $id, string $scope, array $permissionIds, ?array $actor = null): void
    {
        $role = $this->findRole($id);
        if (!$role || (int) $role['is_super'] === 1) {
            throw new \RuntimeException('该角色不可修改。');
        }
        if (!isset($this->dataScopes()[$scope])) {
            $scope = 'self';
        }
        $selected = array_map('intval', $permissionIds);

        // 非超管只能授予自己拥有的权限，防止通过编辑角色给自己提权。
        $actor = $actor ?: $this->current();
        if ($actor && empty($actor['is_super'])) {
            $owned    = $this->ownedPermissionIds($actor);
            $selected = array_values(array_intersect($selected, $owned));
            if ($selected) {
                $parents  = Db::name('permissions')->where('parent_id', '>', 0)->whereIn('id', $selected)->column('parent_id');
                $selected = array_values(array_intersect(
                    array_merge($selected, array_map('intval', $parents)),
                    $owned
                ));
            }
        } elseif ($selected) {
            $parents  = Db::name('permissions')->where('parent_id', '>', 0)->whereIn('id', $selected)->column('parent_id');
            $selected = array_merge($selected, array_map('intval', $parents));
        }
        Role::where('id', $id)->update(['data_scope' => $scope]);
        Db::name('role_permissions')->where('role_id', $id)->delete();
        if ($selected) {
            $valid = array_map('intval', Db::name('permissions')->where('status', 1)->column('id'));
            foreach (array_unique($selected) as $pid) {
                if (in_array($pid, $valid, true)) {
                    Db::name('role_permissions')->insert(['role_id' => $id, 'permission_id' => $pid]);
                }
            }
        }
        $this->log('role.permissions', 'role', $id, '更新权限与数据范围:' . $scope);
    }

    public function rolePermissions(int $id): array
    {
        return array_map('intval', Db::name('role_permissions')->where('role_id', $id)->column('permission_id'));
    }

    public function permissionTree(): array
    {
        $this->syncPermissions();
        $permissions = Db::name('permissions')->where('status', 1)->order('sort', 'asc')->order('id', 'asc')->select()->toArray();
        $tree        = [];
        foreach ($permissions as $p) {
            if ((int) $p['parent_id'] === 0) {
                $tree[$p['id']] = ['item' => $p, 'children' => []];
            }
        }
        foreach ($permissions as $p) {
            if ((int) $p['parent_id'] !== 0 && isset($tree[$p['parent_id']])) {
                $tree[$p['parent_id']]['children'][] = $p;
            }
        }
        return $tree;
    }

    /**
     * 权限目录：菜单 + 增删改查动作。新增功能时在这里补一行即可。
     *
     * @return array<int,array{code:string,name:string,type:string,sort:int,actions:array<int,array{0:string,1:string}>}>
     */
    public function permissionCatalog(): array
    {
        return [
            [
                'code' => 'dashboard.view', 'name' => '仪表盘', 'type' => 'menu', 'sort' => 10,
                'actions' => [
                    ['dashboard.export', '导出数据'],
                ],
            ],
            [
                'code' => 'ticket.view', 'name' => '工单管理', 'type' => 'menu', 'sort' => 20,
                'actions' => [
                    ['ticket.presale.view', '查看售前工单'],
                    ['ticket.tech.view', '查看技术工单'],
                    ['ticket.billing.view', '查看财务工单'],
                    ['ticket.abuse.view', '查看风控工单'],
                    ['ticket.reply', '回复工单'],
                    ['ticket.assign', '指派工单'],
                    ['ticket.transfer', '转让工单'],
                    ['ticket.internal_note', '内部备注'],
                    ['ticket.close', '解决/关闭工单'],
                    ['ticket.delete', '删除工单'],
                ],
            ],
            [
                'code' => 'finance.view', 'name' => '财务中心', 'type' => 'menu', 'sort' => 30,
                'actions' => [
                    ['finance.order.view', '查看订单'],
                    ['finance.invoice.view', '查看账单'],
                    ['finance.service.view', '查看服务'],
                    ['finance.invoice.confirm', '确认收款'],
                    ['finance.invoice.cancel', '取消未支付账单'],
                    ['finance.invoice.manage', '发票申请管理'],
                    ['finance.service.manage', '管理服务'],
                    ['finance.refund.approve', '退款审批'],
                    ['finance.balance.adjust', '余额调整'],
                ],
            ],
            [
                'code' => 'product.view', 'name' => '产品与供应商', 'type' => 'menu', 'sort' => 40,
                'actions' => [
                    ['product.create', '新增商品'],
                    ['product.edit', '编辑商品'],
                    ['product.delete', '删除商品'],
                    ['product.publish', '上架/下架商品'],
                    ['product.price.manage', '调整商品价格'],
                    ['product.cost.view', '查看成本价'],
                    ['product.group.manage', '管理商品分组'],
                    ['product.reseller.view', '查看代理等级与价格'],
                    ['product.reseller.manage', '管理代理等级与价格'],
                    ['supplier.view', '查看供应商'],
                    ['supplier.create', '新增供应商'],
                    ['supplier.edit', '编辑供应商'],
                    ['supplier.delete', '删除供应商'],
                    ['supplier.test', '连接测试'],
                    ['supplier.sync', '同步上游商品'],
                    ['supplier.credential.view', '查看供应商凭据'],
                ],
            ],
            [
                'code' => 'activity.view', 'name' => '活动管理', 'type' => 'menu', 'sort' => 45,
                'actions' => [
                    ['activity.create', '新增活动'],
                    ['activity.edit', '编辑活动'],
                    ['activity.delete', '删除活动'],
                ],
            ],
            [
                'code' => 'doc.view', 'name' => '文档中心', 'type' => 'menu', 'sort' => 47,
                'actions' => [
                    ['doc.create', '发布资讯/公告'],
                    ['doc.edit', '编辑资讯/公告'],
                    ['doc.delete', '删除资讯/公告'],
                    ['tutorial.create', '发布教程'],
                    ['tutorial.edit', '编辑教程'],
                    ['tutorial.delete', '删除教程'],
                    ['media.view', '查看媒体库'],
                    ['media.upload', '上传媒体'],
                    ['media.delete', '删除媒体'],
                ],
            ],
            [
                'code' => 'customer.view', 'name' => '客户管理', 'type' => 'menu', 'sort' => 50,
                'actions' => [
                    ['customer.edit', '编辑客户'],
                    ['customer.contact.view', '查看完整联系方式'],
                    ['customer.balance.adjust', '调整客户余额'],
                    ['service.credential.view', '查看产品密码'],
                ],
            ],
            [
                'code' => 'staff.view', 'name' => '员工与权限', 'type' => 'menu', 'sort' => 60,
                'actions' => [
                    ['staff.create', '新增员工'],
                    ['staff.edit', '编辑/停用员工'],
                    ['staff.delete', '删除员工'],
                    ['role.view', '查看角色'],
                    ['role.edit', '编辑角色权限'],
                ],
            ],
            [
                'code' => 'realname.view', 'name' => '实名审核', 'type' => 'menu', 'sort' => 90,
                'actions' => [
                    ['realname.review', '审核实名资料'],
                ],
            ],
            [
                'code' => 'recharge.view', 'name' => '充值审核', 'type' => 'menu', 'sort' => 95,
                'actions' => [
                    ['recharge.confirm', '确认充值'],
                ],
            ],
            [
                'code' => 'audit.view', 'name' => '审计日志', 'type' => 'menu', 'sort' => 70,
                'actions' => [],
            ],
            [
                'code' => 'settings.site', 'name' => '网站设置', 'type' => 'menu', 'sort' => 61,
                'actions' => [
                    ['settings.home', '首页设置'],
                    ['settings.footer', '页脚设置'],
                    ['settings.nav', '导航设置'],
                    ['settings.notfound', '404 页面'],
                    ['settings.legacy', '旧版资源清理'],
                    ['settings.legal', '法律条款'],
                ],
            ],
            [
                'code' => 'plugin.view', 'name' => '支付/短信/实名插件', 'type' => 'menu', 'sort' => 59,
                'actions' => [
                    ['plugin.manage', '安装/卸载/启停插件'],
                ],
            ],
            [
                'code' => 'settings.payment', 'name' => '支付设置', 'type' => 'menu', 'sort' => 63,
                'actions' => [],
            ],
            [
                'code' => 'settings.lifecycle', 'name' => '服务到期策略', 'type' => 'menu', 'sort' => 66,
                'actions' => [],
            ],
            [
                'code' => 'coupon.view', 'name' => '优惠码', 'type' => 'menu', 'sort' => 89,
                'actions' => [
                    ['coupon.manage', '新增/编辑/停用优惠码'],
                ],
            ],
            [
                'code' => 'referral.view', 'name' => '推介记录', 'type' => 'menu', 'sort' => 90,
                'actions' => [
                    ['referral.withdraw', '审批提现'],
                ],
            ],
            [
                'code' => 'settings.referral', 'name' => '推介设置', 'type' => 'menu', 'sort' => 91,
                'actions' => [],
            ],
            [
                'code' => 'settings.auth', 'name' => '登录与注册', 'type' => 'menu', 'sort' => 60,
                'actions' => [],
            ],
            [
                'code' => 'settings.mail', 'name' => '邮箱设置', 'type' => 'menu', 'sort' => 61,
                'actions' => [],
            ],
            [
                'code' => 'settings.sms', 'name' => '短信设置', 'type' => 'menu', 'sort' => 62,
                'actions' => [],
            ],
            [
                'code' => 'settings.wechat', 'name' => '微信登录', 'type' => 'menu', 'sort' => 63,
                'actions' => [],
            ],
            [
                'code' => 'settings.realname', 'name' => '实名认证', 'type' => 'menu', 'sort' => 64,
                'actions' => [],
            ],
        ];
    }

    /**
     * 幂等同步权限目录（新增权限自动补齐，不改动已有角色授权）。
     */
    public function syncPermissions(): void
    {
        $existing = Db::name('permissions')->column('id', 'code');
        $now      = date('Y-m-d H:i:s');
        foreach ($this->permissionCatalog() as $module) {
            $parentId = (int) ($existing[$module['code']] ?? 0);
            if ($parentId <= 0) {
                $parentId = (int) Db::name('permissions')->insertGetId([
                    'code'       => $module['code'],
                    'name'       => $module['name'],
                    'parent_id'  => 0,
                    'type'       => $module['type'],
                    'sort'       => $module['sort'],
                    'status'     => 1,
                    'created_at' => $now,
                ]);
                $existing[$module['code']] = $parentId;
            } else {
                Db::name('permissions')->where('id', $parentId)->update([
                    'name'      => $module['name'],
                    'parent_id' => 0,
                    'type'      => $module['type'],
                    'sort'      => $module['sort'],
                    'status'    => 1,
                ]);
            }
            $sort = 1;
            foreach ($module['actions'] as [$code, $name]) {
                if (isset($existing[$code])) {
                    Db::name('permissions')->where('id', (int) $existing[$code])->update([
                        'name'      => $name,
                        'parent_id' => $parentId,
                        'type'      => 'action',
                        'sort'      => $module['sort'] * 100 + $sort,
                        'status'    => 1,
                    ]);
                } else {
                    $id = (int) Db::name('permissions')->insertGetId([
                        'code'       => $code,
                        'name'       => $name,
                        'parent_id'  => $parentId,
                        'type'       => 'action',
                        'sort'       => $module['sort'] * 100 + $sort,
                        'status'     => 1,
                        'created_at' => $now,
                    ]);
                    $existing[$code] = $id;
                }
                $sort++;
            }
        }
    }

    public function auditLogs(int $page = 1, int $limit = 30, array $filters = []): array
    {
        $q = trim((string) ($filters['q'] ?? ''));
        $action = trim((string) ($filters['action'] ?? ''));
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        $query = StaffLog::alias('l')
            ->field('l.*, s.display_name')
            ->leftJoin('staff s', 's.id = l.staff_id');
        if ('' !== $q) {
            $like = '%' . $q . '%';
            $query->where(function ($query) use ($like) {
                $query->where('s.display_name', 'like', $like)
                    ->whereOr('l.action', 'like', $like)
                    ->whereOr('l.target_type', 'like', $like)
                    ->whereOr('l.detail', 'like', $like)
                    ->whereOr('l.ip', 'like', $like);
            });
        }
        if ('' !== $action) {
            $query->where('l.action', 'like', '%' . $action . '%');
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $query->where('l.created_at', '>=', $dateFrom . ' 00:00:00');
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $query->where('l.created_at', '<=', $dateTo . ' 23:59:59');
        }
        $total = (int) (clone $query)->count();
        $limit = max(1, min(100, $limit));
        $pages = max(1, (int) ceil($total / $limit));
        $page = min(max(1, $page), $pages);
        $rows = (clone $query)->order('l.id', 'desc')->page($page, $limit)->select()->toArray();
        return [
            'rows'      => $rows,
            'total'     => $total,
            'page'      => $page,
            'pages'     => $pages,
            'limit'     => $limit,
            'q'         => $q,
            'action'    => $action,
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
        ];
    }

    public function dataScopes(): array
    {
        return [
            'all'                 => '全部数据',
            'department'          => '本部门',
            'department_children' => '本部门及下级',
            'self'                => '仅本人',
            'assigned'            => '仅被指派',
        ];
    }
}
