<?php
declare(strict_types=1);

namespace app\service;

use app\model\User;
use think\facade\Db;

/**
 * 客户 API Key：创建、撤销、校验与使用记录。
 */
class ApiKeyService
{
    public function list(int $uid): array
    {
        return Db::name('api_keys')->where('user_id', $uid)->order('id', 'desc')->limit(50)->select()->toArray();
    }

    /**
     * @return array{ok:bool,error?:string,key?:string,id?:int,prefix?:string}
     */
    public function create(int $uid, string $name): array
    {
        $name = trim($name);
        if (mb_strlen($name) < 1 || mb_strlen($name) > 60) {
            return ['ok' => false, 'error' => '请填写 1-60 字的 Key 名称。'];
        }
        $active = Db::name('api_keys')->where('user_id', $uid)->where('status', 1)->count();
        if ($active >= 10) {
            return ['ok' => false, 'error' => '最多同时保留 10 个有效 API Key。'];
        }
        $key = 'fubi_' . bin2hex(random_bytes(24));
        $id = (int) Db::name('api_keys')->insertGetId([
            'user_id'    => $uid,
            'name'       => $name,
            'key_prefix' => substr($key, 0, 13),
            'key_hash'   => hash('sha256', $key),
            'status'     => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true, 'key' => $key, 'id' => $id, 'prefix' => substr($key, 0, 13)];
    }

    public function revoke(int $uid, int $id): bool
    {
        return 1 === Db::name('api_keys')->where('id', $id)->where('user_id', $uid)->where('status', 1)->update([
            'status'     => 0,
            'revoked_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @return array{key:array,user:array}|null
     */
    public function authenticate(string $key): ?array
    {
        $key = trim($key);
        if (!preg_match('/^fubi_[a-f0-9]{48}$/', $key)) {
            return null;
        }
        $row = Db::name('api_keys')->where('key_hash', hash('sha256', $key))->where('status', 1)->find();
        if (!$row) {
            return null;
        }
        $user = User::find((int) $row['user_id']);
        if (!$user) {
            return null;
        }
        return ['key' => $row, 'user' => $user->toArray()];
    }

    public function touch(int $id, string $ip): void
    {
        Db::name('api_keys')->where('id', $id)->update([
            'last_used_at' => date('Y-m-d H:i:s'),
            'last_used_ip' => mb_substr($ip, 0, 45),
        ]);
    }
}
