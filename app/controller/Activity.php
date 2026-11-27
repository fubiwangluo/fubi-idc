<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\service\ActivityService;
use think\Response;

class Activity extends BaseController
{
    public function index(): Response
    {
        $service = app(ActivityService::class);
        $status  = (string) $this->request->get('status', '');
        $content = view_render('activity', [
            'activities' => $service->list(),
            'tabs'       => $service->tabs(),
            'statuses'   => $service->statuses(),
            'active'     => isset($service->tabs()[$status]) ? $status : 'all',
        ]);
        return response(view_render('site-layout', [
            'pageTitle' => '最新活动',
            'content'   => $content,
        ]));
    }

    public function show(int $id): Response
    {
        $activity = app(ActivityService::class)->find($id);
        if (null === $activity) {
            return Home::pageNotFound();
        }
        $content = view_render('activity-detail', ['activity' => $activity]);
        return response(view_render('site-layout', [
            'pageTitle' => $activity['title'] . ' - 最新活动',
            'content'   => $content,
        ]));
    }
}
