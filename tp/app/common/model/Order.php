<?php

namespace app\common\model;

use think\Model;

/**
 * 订单模型
 */
class Order extends Model
{
    protected $table = 'orders';
    protected $pk = 'id';

    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $type = [
        'id' => 'integer',
        'merchant_id' => 'integer',
        'goods_id' => 'integer',
        'user_id' => 'integer',
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'pay_amount' => 'decimal:2',
        'coupon_id' => 'integer',
        'coupon_discount' => 'decimal:2',
        'status' => 'integer',
        'deliver_type' => 'integer',
        'delivered_at' => 'datetime',
        'paid_at' => 'datetime',
        'closed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 订单状态常量
     */
    const STATUS_PENDING = 0;        // 待支付
    const STATUS_PAID = 1;           // 已支付待发货
    const STATUS_DELIVERED = 2;      // 已发货
    const STATUS_COMPLETED = 3;      // 已完成
    const STATUS_CLOSED = 4;         // 已关闭
    const STATUS_DISPUTING = 5;      // 申诉中

    /**
     * 关联商家
     */
    public function merchant()
    {
        return $this->belongsTo(Merchant::class, 'merchant_id', 'id');
    }

    /**
     * 关联商品
     */
    public function goods()
    {
        return $this->belongsTo(Goods::class, 'goods_id', 'id');
    }

    /**
     * 关联用户
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * 关联优惠券
     */
    public function coupon()
    {
        return $this->belongsTo(Coupon::class, 'coupon_id', 'id');
    }

    /**
     * 关联订单卡密
     */
    public function orderCards()
    {
        return $this->hasMany(OrderCard::class, 'order_id', 'id');
    }

    /**
     * 关联支付记录
     */
    public function paymentLog()
    {
        return $this->hasOne(PaymentLog::class, 'order_id', 'id');
    }

    /**
     * 关联售后记录
     */
    public function afterSale()
    {
        return $this->hasOne(AfterSale::class, 'order_id', 'id');
    }

    /**
     * 生成订单号
     */
    public static function generateOrderSn()
    {
        return 'FK' . date('YmdHis') . str_pad(mt_rand(1000, 9999), 4, '0', STR_PAD_LEFT);
    }

    /**
     * 获取状态文字
     */
    public function getStatusTextAttr($value, $data)
    {
        return [
            self::STATUS_PENDING => '待支付',
            self::STATUS_PAID => '已支付待发货',
            self::STATUS_DELIVERED => '已发货',
            self::STATUS_COMPLETED => '已完成',
            self::STATUS_CLOSED => '已关闭',
            self::STATUS_DISPUTING => '申诉中',
        ][$data['status']] ?? '';
    }

    /**
     * 是否可以取消
     */
    public function canCancel()
    {
        return $this->status == self::STATUS_PENDING;
    }

    /**
     * 是否可以发货
     */
    public function canDeliver()
    {
        return $this->status == self::STATUS_PAID;
    }

    /**
     * 是否可以申请售后
     */
    public function canAfterSale()
    {
        return in_array($this->status, [self::STATUS_DELIVERED, self::STATUS_COMPLETED]);
    }
}
