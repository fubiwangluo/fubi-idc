<?php
declare(strict_types=1);

namespace app\plugin;

/**
 * 第三方支付插件接口。
 *
 * 插件类必须提供无参构造函数；系统会在启用时调用 configure() 注入配置。
 */
interface PaymentPluginInterface
{
    /**
     * @param array<string,string> $config 后台配置页保存的配置项
     */
    public function configure(array $config): void;

    public function isConfigured(): bool;

    /**
     * 收银台展示的支付方式。
     *
     * @return array<string,string> 方式代码 => 显示名称
     */
    public function methods(): array;

    /**
     * 发起支付。
     *
     * $trade 包含：kind(invoice|recharge)、number、amount、subject、method、
     * notify_url、return_url。
     *
     * 返回 type：
     * - redirect：跳转 url
     * - qr：展示 qr 内容
     * - paid：同步支付成功
     * - error：失败，msg 为提示
     *
     * @return array{type:string,url?:string,qr?:string,msg?:string}
     */
    public function pay(array $trade): array;

    /**
     * 处理异步通知。
     *
     * $request 包含：get、post、raw、headers。
     * 返回 ok、number、amount、trade_no，以及 response（默认 success/fail）。
     *
     * @return array{ok:bool,number?:string,amount?:float,trade_no?:string,response?:string,message?:string}
     */
    public function notify(array $request): array;
}
