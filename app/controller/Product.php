<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\service\CatalogService;
use think\Response;

/**
 * 产品与服务页。
 */
class Product extends BaseController
{
    public function index(): Response
    {
        $data               = app(CatalogService::class)->productCatalog();
        $data['cats']       = app(CatalogService::class)->categories();
        $data['user']       = current_user();
        $uid = (int) ( $data['user']['id'] ?? 0 );
        if ( $uid > 0 ) {
            $reseller = app(\app\service\ResellerService::class);
            $data['products'] = $reseller->applyCatalog( $uid, $data['products'] );
            $data['product_groups'] = $reseller->applyGroupedCatalog( $uid, $data['product_groups'] );
        }

        $content = view_render('product', $data);
        return response(view_render('site-layout', [
            'pageTitle' => '产品与服务',
            'content'   => $content,
        ]));
    }
}
