<?php
declare(strict_types=1);

namespace app\plugin;

/**
 * 第三方实名认证插件接口。
 */
interface RealnamePluginInterface
{
    /**
     * @param array<string,string> $config 后台配置页保存的配置项
     */
    public function configure(array $config): void;

    public function isConfigured(): bool;

    /**
     * 核验姓名、证件号与人脸照片。
     *
     * 返回：
     * - ok: bool        接口是否正常完成（额度、签名等错误返回 false，系统转人工审核）
     * - passed: bool    是否核验通过
     * - score: float    相似度分数，可为 0
     * - msg: string     失败原因/提示
     * - source: string  服务商返回的说明，可为空
     * - detail: array   原始返回，便于排查
     *
     * @return array{ok:bool,passed?:bool,score?:float,msg?:string,source?:string,detail?:array}
     */
    public function verify(string $name, string $idCard, string $imageBase64): array;
}
