<?php

namespace app\common\model;

use think\Model;

/**
 * 公告通知模型
 */
class Notice extends Model
{
    protected $table = 'notices';
    protected $pk = 'id';

    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $type = [
        'id' => 'integer',
        'type' => 'integer',
        'status' => 'integer',
        'sort' => 'integer',
        'published_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 类型常量
     */
    const TYPE_PLATFORM = 1;       // 平台公告
    const TYPE_SETTLEMENT = 2;     // 结算公告
    const TYPE_MERCHANT = 3;       // 商家公告

    /**
     * 获取发布的公告
     */
    public static function getPublished($type = null)
    {
        $query = self::where('status', 1);
        if ($type !== null) {
            $query->where('type', $type);
        }
        return $query->order('sort', 'asc')->order('published_at', 'desc')->select();
    }
}
