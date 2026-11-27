<?php
declare(strict_types=1);

namespace app;

/**
 * 应用请求对象。
 *
 * Nginx 的 try_files 重写不会写入 PATH_INFO，这里在框架解析结果为空时
 * 回退到 REQUEST_URI，保证路由可以拿到真实路径。
 */
class Request extends \think\Request
{
    public function pathinfo(): string
    {
        $path = parent::pathinfo();
        if ('' !== $path) {
            return $path;
        }

        $uri  = (string) $this->server('REQUEST_URI', '/');
        $path = (string) parse_url($uri, PHP_URL_PATH);
        $path = '/' . trim($path, '/');

        // 直接访问入口文件时视为首页。
        if ('/index.php' === $path) {
            return '';
        }

        return trim($path, '/');
    }
}
