<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\service\TutorialService;
use think\Response;

class Tutorials extends BaseController
{
    /**
     * 教程列表已并入文档中心，这里做跳转保持旧链接可用。
     */
    public function index(): Response
    {
        $params = ['tab' => 'tutorials'];
        $cat    = trim((string) $this->request->get('cat', ''));
        $q      = trim((string) $this->request->get('q', ''));
        if ('' !== $cat) {
            $params['tcat'] = $cat;
        }
        if ('' !== $q) {
            $params['q'] = $q;
        }
        return redirect_to('docs?' . http_build_query($params));
    }

    public function show(int $id): Response
    {
        $svc      = app(TutorialService::class);
        $tutorial = $svc->find($id);
        if (!$tutorial) {
            return Home::pageNotFound();
        }
        $svc->incrementViews($id);

        $content = view_render('tutorial', ['tutorial' => $tutorial]);
        return response(view_render('site-layout', [
            'pageTitle' => $tutorial['title'] . ' - 教程中心',
            'content'   => $content,
        ]));
    }

    public function download(int $id): Response
    {
        $file = app(TutorialService::class)->downloadFile($id);
        if (!$file) {
            return response('附件不存在或教程已下架', 404);
        }
        return download($file['path'], $file['name']);
    }
}
