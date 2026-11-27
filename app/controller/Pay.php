<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\service\PaymentService;
use think\Response;

/**
 * 第三方支付回调与返回页（公开访问，签名校验）。
 */
class Pay extends BaseController
{
    public function notifyEpay(): Response
    {
        $text = app(PaymentService::class)->handleEpayNotify($this->request->post());
        return response($text, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function notifyAlipay(): Response
    {
        $text = app(PaymentService::class)->handleAlipayNotify($this->request->post());
        return response($text, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function returnEpay(): Response
    {
        $number = (string) $this->request->get('invoice', '');
        if ('' !== $number) {
            try {
                app(PaymentService::class)->checkAlipay($number);
            } catch (\Throwable $e) {
                // 忽略，仅用于刷新状态
            }
        }
        return redirect_to('account/invoices');
    }

    public function notifyPlugin(string $code): Response
    {
        $text = app(PaymentService::class)->handlePluginNotify($code, [
            'get'     => $this->request->get(),
            'post'    => $this->request->post(),
            'raw'     => $this->request->getContent(),
            'headers' => $this->request->header(),
        ]);
        return response($text, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function returnPlugin(): Response
    {
        return redirect_to('account/invoices');
    }
}
