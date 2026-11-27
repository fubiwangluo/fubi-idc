<?php
declare (strict_types = 1);

namespace app;

use app\service\AuthService;
use app\service\RbacService;
use think\App;
use think\exception\ValidateException;
use think\Response;
use think\Validate;

/**
 * 控制器基础类
 */
abstract class BaseController
{
    /**
     * Request实例
     * @var \think\Request
     */
    protected $request;

    /**
     * 应用实例
     * @var \think\App
     */
    protected $app;

    protected AuthService $auth;
    protected RbacService $rbac;

    /**
     * 是否批量验证
     * @var bool
     */
    protected $batchValidate = false;

    /**
     * 控制器中间件
     * @var array
     */
    protected $middleware = [];

    /**
     * 构造方法
     * @access public
     * @param  App  $app  应用对象
     */
    public function __construct(App $app)
    {
        $this->app     = $app;
        $this->request = $this->app->request;

        // 控制器初始化
        $this->initialize();
    }

    // 初始化
    protected function initialize()
    {
        $this->auth = app(AuthService::class);
        $this->rbac = app(RbacService::class);
    }

    /**
     * 后台权限不足时返回 403 页面。
     */
    protected function adminDenyUnless(string $permission, string $active = ''): ?Response
    {
        if (admin_can($permission)) {
            return null;
        }
        return response(
            view_admin('无权访问', view_render('admin/forbidden'), $active, admin_current()),
            403
        );
    }

    /**
     * 满足任意一个权限即可访问。
     *
     * @param array<int,string> $permissions
     */
    protected function adminDenyUnlessAny(array $permissions, string $active = ''): ?Response
    {
        foreach ($permissions as $permission) {
            if (admin_can($permission)) {
                return null;
            }
        }
        return response(
            view_admin('无权访问', view_render('admin/forbidden'), $active, admin_current()),
            403
        );
    }

    /**
     * 返回受保护文件的响应。
     */
    protected function fileResponse(string $content, string $mime, string $name, bool $inline = false): Response
    {
        $headers = [
            'Content-Type'        => $mime,
            'Content-Length'      => (string) strlen($content),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'       => 'private, no-store',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="' . rawurlencode($name) . '"',
        ];
        if ($inline) {
            // 内联预览附件/证件照时禁用脚本，降低恶意 PDF/图片利用风险。
            $headers['Content-Security-Policy'] = "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox";
        }
        return response($content, 200, $headers);
    }

    /**
     * 验证数据
     * @access protected
     * @param  array        $data     数据
     * @param  string|array $validate 验证器名或者验证规则数组
     * @param  array        $message  提示信息
     * @param  bool         $batch    是否批量验证
     * @return array|string|true
     * @throws ValidateException
     */
    protected function validate(array $data, string|array $validate, array $message = [], bool $batch = false)
    {
        if (is_array($validate)) {
            $v = new Validate();
            $v->rule($validate);
        } else {
            if (strpos($validate, '.')) {
                // 支持场景
                [$validate, $scene] = explode('.', $validate);
            }
            $class = false !== strpos($validate, '\\') ? $validate : $this->app->parseClass('validate', $validate);
            $v     = new $class();
            if (!empty($scene)) {
                $v->scene($scene);
            }
        }

        $v->message($message);

        // 是否批量验证
        if ($batch || $this->batchValidate) {
            $v->batch(true);
        }

        return $v->failException(true)->check($data);
    }

}
