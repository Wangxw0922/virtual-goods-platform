<?php

namespace app\common\model;

use think\Model;

/**
 * 商品分类模型
 */
class Category extends Model
{
    protected $table = 'categories';
    protected $pk = 'id';

    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $type = [
        'id' => 'integer',
        'parent_id' => 'integer',
        'merchant_id' => 'integer',
        'sort' => 'integer',
        'status' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * 关联子分类
     */
    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id', 'id');
    }

    /**
     * 关联父分类
     */
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id', 'id');
    }

    /**
     * 关联商品
     */
    public function goods()
    {
        return $this->hasMany(Goods::class, 'category_id', 'id');
    }

    /**
     * 获取所有子分类
     */
    public static function getChildren($parentId)
    {
        return self::where('parent_id', $parentId)
            ->where('status', 1)
            ->order('sort', 'asc')
            ->select();
    }

    /**
     * 获取顶级分类
     */
    public static function getTopLevel($merchantId = null)
    {
        $query = self::where('parent_id', 0)->where('status', 1);
        if ($merchantId !== null) {
            $query->where(function ($q) use ($merchantId) {
                $q->whereNull('merchant_id')->whereOr('merchant_id', $merchantId);
            });
        }
        return $query->order('sort', 'asc')->select();
    }
}
