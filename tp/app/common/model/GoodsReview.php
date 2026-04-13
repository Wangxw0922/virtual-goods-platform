<?php

namespace app\common\model;

use think\Model;

/**
 * 商品评价模型
 */
class GoodsReview extends Model
{
    protected $table = 'goods_reviews';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $type = [
        'id' => 'integer',
        'goods_id' => 'integer',
        'order_id' => 'integer',
        'user_id' => 'integer',
        'rating' => 'integer',
        'images' => 'array',
        'status' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * 关联商品
     */
    public function goods()
    {
        return $this->belongsTo(Goods::class, 'goods_id', 'id');
    }

    /**
     * 关联订单
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    /**
     * 关联用户
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
