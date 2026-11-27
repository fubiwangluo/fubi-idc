<?php
declare(strict_types=1);

namespace app\plugin;

/**
 * 第三方短信插件接口。
 *
 * 插件类必须提供无参构造函数；系统会在启用时调用 configure() 注入配置。
 */
interface SmsPluginInterface
{
    /**
     * @param array<string,string> $config 后台配置页保存的配置项
     */
    public function configure(array $config): void;

    public function isConfigured(): bool;

    /**
     * 发送验证码。失败时抛出异常，系统会删除本次验证码并提示用户。
     */
    public function send(string $phone, string $code, string $purpose): void;
}
