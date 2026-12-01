<?php
declare(strict_types=1);

namespace app\service;

/**
 * 原生 PHP 视图渲染。
 *
 * 模板位于 view/，不依赖额外模板引擎；布局所需的公共数据在这里统一注入。
 */
class ViewService
{
    public function __construct(
        private SettingService $settings,
        private AuthService $auth,
        private CatalogService $catalog,
        private AccountService $account,
        private RbacService $rbac
    ) {
    }

    public function render(string $template, array $data = []): string
    {
        $file = root_path() . 'view/' . str_replace('.', '/', $template) . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('视图不存在:' . $template);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    public function authLayout(string $title, string $content, array $data = []): string
    {
        $showNotice  = !empty($data['show_notice']);
        $noticeTitle = '';
        if ($showNotice) {
            $noticeTitle = (string) \app\model\Article::where('is_top', 1)
                ->order('published_at', 'desc')
                ->order('id', 'desc')
                ->value('title');
            if ('' === $noticeTitle) {
                $noticeTitle = $this->settings->get('topbar_text');
            }
            if ('' === $noticeTitle) {
                $noticeTitle = '为增强您的账号与资产安全保障,请勿向他人泄露密码与验证码';
            }
        }

        return $this->render('auth', array_merge([
            'title'        => $title,
            'content'      => $content,
            'show_notice'  => $showNotice,
            'notice_title' => $noticeTitle,
            'initial_tab'  => 'email',
            'ribbon_text'  => '',
            'ribbon_url'   => '',
            'brand'        => $this->settings->get('brand_name', (string) config('fubi.site.name')),
            'slogan'       => $this->settings->get('brand_slogan', (string) config('fubi.site.slogan')),
            'logo'         => $this->settings->get('logo'),
            'icp'          => $this->settings->get('icp'),
            'auth_theme'   => $this->settings->get('auth_theme', 'farm'),
        ], $data));
    }

    public function accountLayout(string $title, string $content, string $active, array $user, ?array $flash = null): string
    {
        return $this->render('account.layout', [
            'title'   => $title,
            'content' => $content,
            'active'  => $active,
            'flash'   => $flash,
            'user'    => $user,
            'menu'    => $this->account->menu(),
            'balance' => $this->account->balance((int) $user['id']),
            'unread'  => $this->account->notificationUnreadCount((int) $user['id']),
            'brand'   => $this->settings->get('brand_name', (string) config('fubi.site.name')),
        ]);
    }

    public function adminLayout(string $title, string $content, string $active, ?array $staff = null, ?array $flash = null): string
    {
        return $this->render('admin.layout', [
            'title'   => $title,
            'content' => $content,
            'active'  => $active,
            'staff'   => $staff ?: $this->rbac->current(),
            'flash'   => $flash,
            'menu'    => $this->rbac->menu(),
            'brand'   => $this->settings->get('brand_name', (string) config('fubi.site.name')),
        ]);
    }

    public function adminLoginLayout(string $error, string $username): string
    {
        return $this->render('admin.login', [
            'error'    => $error,
            'username' => $username,
            'brand'    => $this->settings->get('brand_name', (string) config('fubi.site.name')),
            'logo'     => $this->settings->get('logo'),
        ]);
    }
}
