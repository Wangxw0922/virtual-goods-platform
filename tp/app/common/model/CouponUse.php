<?php

namespace app\common\model;

use think\Model;

/**
 * 优惠券使用记录模型
 */
class CouponUse extends Model
{
    protected $table = 'coupon_uses';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'used_at';
    protected $updateTime = false;

    protected $type = [
        'id' => 'integer',
        'coupon_id' => 'integer',
        'order_id' => 'integer',
        'user_id' => 'integer',
        'discount_amount' => 'decimal:2',
        'used_at' => 'datetime',
    ];

    /**
     * 关联优惠券
     */
    public function coupon()
    {
        return $this->belongsTo(Coupon::class, 'coupon_id', 'id');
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
