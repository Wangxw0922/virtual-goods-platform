<?php

namespace app\common\model;

use think\Model;

/**
 * 常见问题模型
 */
class Faq extends Model
{
    protected $table = 'faqs';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $type = [
        'id' => 'integer',
        'category_id' => 'integer',
        'status' => 'integer',
        'sort' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 获取显示的问题
     */
    public static function getPublished($categoryId = null)
    {
        $query = self::where('status', 1);
        if ($categoryId !== null) {
            $query->where('category_id', $categoryId);
        }
        return $query->order('sort', 'asc')->select();
    }
}
