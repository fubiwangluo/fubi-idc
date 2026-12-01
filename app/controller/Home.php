<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\model\Article;
use app\model\Product;
use think\facade\Db;
use think\Response;

class Home extends BaseController
{
    public function index(): Response
    {
        $homeStyle = (string) setting('home_style', 'custom');

        if ('classic' === $homeStyle) {
            $slides = Db::name('slides')
                ->where('enabled', 1)
                ->order('sort', 'asc')
                ->order('id', 'asc')
                ->select()
                ->toArray();
            if (empty($slides)) {
                $slides = [[
                    'title'       => '专业云计算 · 一站式上云新体验',
                    'title_html'  => '专业云计算 · <span style="white-space:nowrap">一站式上云新体验</span>',
                    'content'     => '云服务器 · 物理机 · CDN 加速',
                    'label'       => '伏笔云 Fubi',
                    'description' => '多地域节点，BGP 与 CN2 线路可选，支付后快速开通。',
                    'btn'         => '立即选购',
                    'url'         => 'product',
                    'image'       => 'assets/images/sky/hero-1.jpg',
                ]];
            }
            $products = Product::where('enabled', 1)
                ->order('sort', 'asc')
                ->order('id', 'asc')
                ->select()
                ->toArray();
            $articles = Article::whereIn('category', ['news', 'announcement'])
                ->whereNotNull('published_at')
                ->order('published_at', 'desc')
                ->order('id', 'desc')
                ->limit(20)
                ->select()
                ->toArray();

            $content = view_render('home-classic', [
                'slides'   => $slides,
                'products' => $products,
                'articles' => $articles,
            ]);

            return response(view_render('site-layout', [
                'pageTitle'    => '首页',
                'content'      => $content,
                'classic_home' => true,
            ]));
        }

        $homeHtml = (string) setting('home_html', '');

        // 完整 HTML 文档由后台直接接管首页。
        if ('' !== trim($homeHtml) && preg_match('/<!doctype\s+html|<html[\s>]/i', $homeHtml)) {
            return response($homeHtml, 200, ['Content-Type' => 'text/html; charset=utf-8']);
        }

        $content = view_render('home', ['home_html' => $homeHtml]);
        return response(view_render('site-layout', [
            'pageTitle' => '首页',
            'content'   => $content,
        ]));
    }

    public function sitemap(): Response
    {
        $urls   = [];
        $urls[] = ['loc' => fubi_url(), 'priority' => '1.0'];
        $urls[] = ['loc' => fubi_url('activity'), 'priority' => '0.7'];
        $urls[] = ['loc' => fubi_url('docs'), 'priority' => '0.7'];
        $urls[] = ['loc' => fubi_url('tutorials'), 'priority' => '0.7'];
        $urls[] = ['loc' => fubi_url('login'), 'priority' => '0.3'];
        $urls[] = ['loc' => fubi_url('register'), 'priority' => '0.3'];
        $urls[] = ['loc' => fubi_url('terms'), 'priority' => '0.3'];
        $urls[] = ['loc' => fubi_url('privacy'), 'priority' => '0.3'];

        try {
            foreach (\app\model\Tutorial::where('enabled', 1)->field('id')->order('id', 'asc')->select() as $t) {
                $urls[] = ['loc' => fubi_url('tutorials/' . (int) $t['id']), 'priority' => '0.6'];
            }
            foreach (Article::where('category', 'activity')->whereNotNull('published_at')->field('id,published_at')->select() as $a) {
                $urls[] = ['loc' => fubi_url('activity/' . (int) $a['id']), 'lastmod' => $a['published_at'], 'priority' => '0.6'];
            }
        } catch (\Throwable $e) {
            // 数据库异常时仍输出静态部分。
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>' . htmlspecialchars($u['loc'], ENT_QUOTES, 'UTF-8') . '</loc>';
            if (!empty($u['lastmod'])) {
                $xml .= '<lastmod>' . date('c', strtotime((string) $u['lastmod'])) . '</lastmod>';
            }
            $xml .= '<priority>' . $u['priority'] . '</priority></url>' . "\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public function robots(): Response
    {
        $text = "User-agent: *\n"
            . "Disallow: /admin\n"
            . "Disallow: /account\n"
            . "Disallow: /api/\n"
            . "Disallow: /login\n"
            . "Disallow: /register\n"
            . "Disallow: /forgot-password\n"
            . "Allow: /\n\n"
            . 'Sitemap: ' . fubi_url('sitemap.xml') . "\n";
        return response($text, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function notFound(): Response
    {
        return self::pageNotFound();
    }

    public static function pageNotFound(): Response
    {
        $custom = (string) setting('notfound_html', '');

        // 完整 HTML 文档由后台直接接管，不再套站点模板。
        if ('' !== trim($custom) && preg_match('/<!doctype\s+html|<html[\s>]/i', $custom)) {
            return response($custom, 404, ['Content-Type' => 'text/html; charset=utf-8']);
        }

        $data = [
            'brand'         => setting('brand_name', (string) config('fubi.site.name')),
            'slogan'        => setting('brand_slogan', (string) config('fubi.site.slogan')),
            'logo'          => setting('logo'),
            'user'          => current_user(),
            'cart_count'    => app(\app\service\CartService::class)->count(),
            'contact_phone' => setting('contact_phone'),
            'contact_email' => setting('contact_email'),
            'contact_text'  => setting('contact_text'),
            'qq_group'      => setting('qq_group'),
            'icp'           => setting('icp'),
            'gongan'        => setting('gongan'),
            'gongan_url'    => setting('gongan_url'),
            'copyright'     => setting('copyright'),
            'wechat_qr'     => setting('wechat_qr'),
            'miniapp_qr'    => setting('miniapp_qr'),
            'wechat_name'   => setting('wechat_name', '公众号'),
            'miniapp_name'  => setting('miniapp_name', '小程序'),
            'product_groups'=> [],
            'products'      => [],
            'custom_html'   => trim($custom),
        ];

        return response(view_render('notfound', $data), 404);
    }
}
