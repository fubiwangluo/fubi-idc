<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\service\CatalogService;
use app\service\ContentService;
use think\Response;

class Docs extends BaseController
{
    public function index(): Response
    {
        $q     = trim((string) $this->request->get('q', ''));
        $tab   = trim((string) $this->request->get('tab', 'news'));
        $tcat  = trim((string) $this->request->get('tcat', ''));
        $news  = app(ContentService::class)->articles('news', $q);
        $announcements = app(ContentService::class)->articles('announcement', $q);
        $downloads     = app(ContentService::class)->publicDownloads();
        if ('' !== $q) {
            $downloads = array_values(array_filter($downloads, static function ($row) use ($q) {
                return false !== mb_stripos((string) ($row['title'] ?? ''), $q)
                    || false !== mb_stripos((string) ($row['description'] ?? ''), $q);
            }));
        }

        $tutorialSvc   = app(\app\service\TutorialService::class);
        $tutorials     = $tutorialSvc->publicList('tutorials' === $tab ? $tcat : '', $q);
        $tutorialCats  = $tutorialSvc->categories();
        $tutorialTotal = array_sum(array_column($tutorialCats, 'count'));

        // 与后台文档中心对应：网站资讯 / 网站公告 / 教程中心 / 资源下载。
        $tabs = [
            'news'         => ['label' => '网站资讯', 'icon' => 'bi-newspaper', 'count' => count($news)],
            'announcement' => ['label' => '网站公告', 'icon' => 'bi-megaphone', 'count' => count($announcements)],
            'tutorials'    => ['label' => '教程中心', 'icon' => 'bi-mortarboard', 'count' => $tutorialTotal],
            'downloads'    => ['label' => '资源下载', 'icon' => 'bi-download', 'count' => count($downloads)],
        ];
        if (!isset($tabs[$tab])) {
            $tab = 'news';
        }
        if ('tutorials' !== $tab) {
            $tcat = '';
        }

        $content = view_render('docs', [
            'news'          => $news,
            'announcements' => $announcements,
            'tutorials'     => $tutorials,
            'tutorial_cats' => $tutorialCats,
            'tcat'          => $tcat,
            'downloads'     => $downloads,
            'tabs'          => $tabs,
            'tab'           => $tab,
            'q'             => $q,
        ]);
        return response(view_render('site-layout', [
            'pageTitle' => '文档中心',
            'content'   => $content,
        ]));
    }

    /**
     * 网站资讯 / 网站公告详情。
     */
    public function article(int $id): Response
    {
        $article = app(ContentService::class)->article($id);
        if (!$article) {
            return Home::pageNotFound();
        }
        $content = view_render('news', ['article' => $article]);
        return response(view_render('site-layout', [
            'pageTitle' => $article['title'],
            'content'   => $content,
        ]));
    }

    /**
     * 资源下载列表。
     */
    public function downloads(): Response
    {
        $rows    = app(ContentService::class)->publicDownloads();
        $content = view_render('downloads', ['rows' => $rows]);
        return response(view_render('site-layout', [
            'pageTitle' => '资源下载',
            'content'   => $content,
        ]));
    }

    /**
     * 下载资源文件。
     */
    public function download(int $id): Response
    {
        $file = app(ContentService::class)->downloadFile($id);
        if (!$file) {
            return response('文件不存在或已下架', 404);
        }
        return download($file['path'], $file['name']);
    }
}
