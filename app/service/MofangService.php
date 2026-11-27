<?php
declare(strict_types=1);

namespace app\service;

use app\service\upstream\BaseClient;
use app\service\upstream\CloudClient;
use app\service\upstream\FinanceClient;
use app\service\upstream\V10Client;

/**
 * 上游客户端门面。
 *
 * 供应商 type:
 * - finance / idcsmart：智简魔方财务系统
 * - v10：智简魔方 V10
 * - cloud：智简魔方云（接口与 V10 一致）
 */
class MofangService
{
    private BaseClient $client;

    public function __construct(array $supplier)
    {
        $this->client = self::makeClient($supplier);
    }

    public static function makeClient(array $supplier): BaseClient
    {
        $type = strtolower((string) ($supplier['type'] ?? 'finance'));
        if (in_array($type, ['cloud', 'mofangcloud', 'mofang_cloud', 'idcsmart_cloud'], true)) {
            return new CloudClient($supplier);
        }
        if (in_array($type, ['v10', 'idcsmart_v10', 'idcsmartv10'], true)) {
            return new V10Client($supplier);
        }
        // finance / idcsmart / zjmf 及未识别类型统一按财务接口处理（历史数据里 idcsmart 就是财务）。
        return new FinanceClient($supplier);
    }

    public function driver(): BaseClient
    {
        return $this->client;
    }

    public function isConfigured(): bool
    {
        return $this->client->isConfigured();
    }

    public function auth(bool $force = false): string
    {
        return $this->client->auth($force);
    }

    public function test(): array
    {
        return $this->client->test();
    }

    /**
     * 兼容旧调用：返回原始商品列表与币种。
     *
     * @return array{list:array,currency:string}
     */
    public function products(): array
    {
        return [
            'list'     => $this->client->products(),
            'currency' => $this->client->currency(),
        ];
    }

    public function productDetail($id): array
    {
        return $this->client->productDetail((string) $id);
    }

    public function configOptions($id, string $cycle = ''): array
    {
        return $this->client->configOptions((string) $id, $cycle);
    }

    public function quote($id, string $cycle, array $configOptions, array $extra = []): array
    {
        return $this->client->quote((string) $id, $cycle, $configOptions, $extra);
    }

    /**
     * @return array<int,array{upstream_group_id:string,name:string,products:array}>
     */
    public function groups(): array
    {
        return $this->client->groups();
    }

    /**
     * 兼容旧调用：返回「分组ID => 分组名」。
     */
    public function groupNames(): array
    {
        $names = [];
        foreach ($this->groups() as $g) {
            $names[(string) $g['upstream_group_id']] = (string) $g['name'];
        }
        return $names;
    }

    public function hosts(int $page = 1, int $limit = 50): array
    {
        return $this->client->hosts($page, $limit);
    }

    public function create(array $service, array $extra = []): array
    {
        return $this->client->create($service, $extra);
    }

    public function renew(array $service, int $months, string $cycle = ''): array
    {
        return $this->client->renew($service, $months, $cycle);
    }

    public function action(array $service, string $action): array
    {
        return $this->client->action($service, $action);
    }

    public function power(array $service, string $func, array $extra = []): array
    {
        return $this->client->power($service, $func, $extra);
    }

    public function status(array $service): array
    {
        return $this->client->status($service);
    }

    public function hostInfo(int $hostId): array
    {
        return $this->client->hostInfo($hostId);
    }

    public function monitor(int $hostId, string $type): array
    {
        return $this->client->monitor($hostId, $type);
    }

    public function snapshots(array $service): array
    {
        return $this->client->snapshots($service);
    }

    public function snapshotCreate(array $service, array $data): array
    {
        return $this->client->snapshotCreate($service, $data);
    }

    public function snapshotRestore(array $service, int $snapshotId): array
    {
        return $this->client->snapshotRestore($service, $snapshotId);
    }

    public function snapshotDelete(array $service, int $snapshotId): array
    {
        return $this->client->snapshotDelete($service, $snapshotId);
    }

    public function backups(array $service): array
    {
        return $this->client->backups($service);
    }

    public function backupCreate(array $service, array $data): array
    {
        return $this->client->backupCreate($service, $data);
    }

    public function backupRestore(array $service, int $backupId): array
    {
        return $this->client->backupRestore($service, $backupId);
    }

    public function backupDelete(array $service, int $backupId): array
    {
        return $this->client->backupDelete($service, $backupId);
    }

    public function securityGroups(array $service): array
    {
        return $this->client->securityGroups($service);
    }

    public function securityGroupCreate(array $service, array $data): array
    {
        return $this->client->securityGroupCreate($service, $data);
    }

    public function securityGroupDelete(array $service, int $groupId): array
    {
        return $this->client->securityGroupDelete($service, $groupId);
    }

    public function securityGroupRules(array $service, int $groupId): array
    {
        return $this->client->securityGroupRules($service, $groupId);
    }

    public function securityGroupRuleCreate(array $service, int $groupId, array $data): array
    {
        return $this->client->securityGroupRuleCreate($service, $groupId, $data);
    }

    public function securityGroupRuleDelete(array $service, int $groupId, int $ruleId): array
    {
        return $this->client->securityGroupRuleDelete($service, $groupId, $ruleId);
    }

    public function securityGroupAttach(array $service, int $groupId): array
    {
        return $this->client->securityGroupAttach($service, $groupId);
    }

    public function securityGroupDetach(array $service, int $groupId): array
    {
        return $this->client->securityGroupDetach($service, $groupId);
    }

    public static function agentPrice(array $p): string
    {
        foreach (['sale_price', 'price', 'product_price'] as $k) {
            if (isset($p[$k]) && is_numeric($p[$k]) && (float) $p[$k] > 0) {
                return (string) $p[$k];
            }
        }
        return '';
    }

    public static function stripHtmlText(string $html): string
    {
        return BaseClient::stripHtmlText($html);
    }
}
