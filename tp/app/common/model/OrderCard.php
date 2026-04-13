<?php

namespace app\common\model;

use think\Model;

/**
 * 订单卡密关联模型
 */
class OrderCard extends Model
{
    protected $table = 'order_cards';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $type = [
        'id' => 'integer',
        'order_id' => 'integer',
        'card_item_id' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * 关联订单
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    /**
     * 关联卡密
     */
    public function cardItem()
    {
        return $this->belongsTo(CardItem::class, 'card_item_id', 'id');
    }
}
