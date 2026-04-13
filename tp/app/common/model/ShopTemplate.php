<?php

namespace app\common\model;

use think\Model;

/**
 * 店铺模板模型
 */
class ShopTemplate extends Model
{
    protected $table = 'shop_templates';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $type = [
        'id' => 'integer',
        'config_schema' => 'array',
        'status' => 'integer',
        'sort' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * 获取可用的模板
     */
    public static function getAvailable()
    {
        return self::where('status', 1)
            ->order('sort', 'asc')
            ->select();
    }
}
