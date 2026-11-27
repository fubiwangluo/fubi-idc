<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\service\LegalService;
use think\Response;

/**
 * 服务协议 / 隐私政策公开页与登录后补同意。
 */
class Legal extends BaseController
{
    public function terms(): Response
    {
        return $this->show('terms');
    }

    public function privacy(): Response
    {
        return $this->show('privacy');
    }

    private function show(string $type): Response
    {
        $svc = app(LegalService::class);
        $doc = $svc->current($type);
        $content = view_render('legal', [
            'doc'     => $doc,
            'content' => $svc->replacePlaceholders((string) $doc['content']),
        ]);
        return response(view_render('site-layout', [
            'pageTitle' => (string) $doc['title'],
            'content'   => $content,
        ]));
    }

    public function consent(): Response
    {
        $user = $this->auth->user();
        $next = $this->auth->safeNext((string) $this->request->request('next', '/account'));
        if ('' === $next) {
            $next = 'account';
        }
        if (!$user) {
            return redirect(fubi_url('login?next=' . rawurlencode('/legal/consent?next=/' . $next)));
        }
        $uid = (int) $user['id'];
        $svc = app(LegalService::class);
        $missing = $svc->missingTypes($uid);
        if (empty($missing)) {
            return redirect_to($next);
        }

        $error = '';
        if ($this->request->isPost()) {
            if (!$this->auth->verifyCsrf()) {
                $error = '安全校验失败，请刷新页面后重试。';
            } elseif (empty($this->request->post('agree'))) {
                $error = '请先阅读并勾选同意服务协议和隐私政策。';
            } else {
                $svc->recordConsent($uid, 'consent');
                return redirect_to($next);
            }
        }

        $content = view_render('legal-consent', [
            'terms'   => $svc->current('terms'),
            'privacy' => $svc->current('privacy'),
            'next'    => $next,
            'error'   => $error,
        ]);
        return response(view_render('site-layout', [
            'pageTitle' => '确认服务协议与隐私政策',
            'content'   => $content,
        ]));
    }
}
