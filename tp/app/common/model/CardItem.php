<?php

namespace app\common\model;

use think\Model;

/**
 * 卡密模型
 */
class CardItem extends Model
{
    protected $table = 'card_items';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $type = [
        'id' => 'integer',
        'goods_id' => 'integer',
        'goods_type' => 'integer',
        'status' => 'integer',
        'sold_count' => 'integer',
        'order_id' => 'integer',
        'sold_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    /**
     * 卡密状态常量
     */
    const STATUS_UNSOLD = 0;      // 未售
    const STATUS_SOLD = 1;        // 已售
    const STATUS_INVALID = 2;     // 作废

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
     * 关联订单卡密关联
     */
    public function orderCards()
    {
        return $this->hasMany(OrderCard::class, 'card_item_id', 'id');
    }

    /**
     * 获取未售卡密数量
     */
    public static function getUnsoldCount($goodsId)
    {
        return self::where('goods_id', $goodsId)
            ->where('status', self::STATUS_UNSOLD)
            ->count();
    }

    /**
     * 批量获取未售卡密
     */
    public static function getUnsoldCards($goodsId, $quantity)
    {
        return self::where('goods_id', $goodsId)
            ->where('status', self::STATUS_UNSOLD)
            ->limit($quantity)
            ->select();
    }

    /**
     * 标记卡密为已售
     */
    public function markAsSold($orderId)
    {
        $this->status = self::STATUS_SOLD;
        $this->order_id = $orderId;
        $this->sold_at = date('Y-m-d H:i:s');
        return $this->save();
    }

    /**
     * 增加售出次数（重复性商品）
     */
    public function incrementSoldCount($orderId)
    {
        $this->sold_count = $this->sold_count + 1;
        $this->order_id = $orderId;
        $this->sold_at = date('Y-m-d H:i:s');
        return $this->save();
    }
}
