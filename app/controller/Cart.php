<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\service\CartService;
use think\Response;

class Cart extends BaseController
{
    public function index(): Response
    {
        $cart = app(CartService::class);
        $rows = array_values($cart->all());
        foreach ($rows as &$row) {
            $row['total'] = number_format((float) $row['unit_total'] * max(1, (int) $row['qty']), 2, '.', '');
        }
        unset($row);

        $content = view_render('cart', [
            'rows'    => $rows,
            'count'   => $cart->count(),
            'total'   => $cart->total(),
            'balance' => current_user() ? balance((int) current_user()['id']) : '0.00',
        ]);
        return response(view_render('site-layout', [
            'pageTitle' => '购物车',
            'content'   => $content,
        ]));
    }
}
