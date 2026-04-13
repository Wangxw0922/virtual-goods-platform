<?php

namespace app\common\model;

use think\Model;

/**
 * 黑名单拦截记录模型
 */
class BlacklistIntercept extends Model
{
    protected $table = 'blacklist_intercepts';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = false;
    protected $updateTime = false;

    protected $type = [
        'id'           => 'integer',
        'blacklist_id' => 'integer',
        'type'         => 'integer',
        'intercepted_at' => 'datetime',
    ];

    /**
     * 记录一次拦截
     */
    public static function record(int $type, string $value, ?string $orderSn = null, ?int $blacklistId = null): void
    {
        self::create([
            'blacklist_id'   => $blacklistId,
            'type'           => $type,
            'value'          => $value,
            'order_sn'       => $orderSn,
            'intercepted_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
