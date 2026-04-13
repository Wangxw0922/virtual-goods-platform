<?php

namespace app\common\model;

use think\Model;

/**
 * 禁售商品模型
 */
class BannedGood extends Model
{
    protected $table = 'banned_goods';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $type = [
        'id' => 'integer',
        'status' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * 获取启用的禁售商品
     */
    public static function getEnabled()
    {
        return self::where('status', 1)->select();
    }
}
