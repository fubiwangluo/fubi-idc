<?php
declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 业务模型基类。
 *
 * 数据表统一使用 fa_ 前缀，时间字段为 created_at / updated_at，
 * 因此关闭 ThinkORM 的 create_time / update_time 自动写入。
 */
abstract class BaseModel extends Model
{
    protected $autoWriteTimestamp = false;
    protected $createTime = false;
    protected $updateTime = false;
}
