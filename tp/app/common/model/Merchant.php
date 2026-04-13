<?php

namespace app\common\model;

use think\Model;

/**
 * 商家模型
 */
class Merchant extends Model
{
    protected $table = 'merchants';
    protected $pk = 'id';

    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $type = [
        'id' => 'integer',
        'user_id' => 'integer',
        'template_id' => 'integer',
        'template_config' => 'array',
        'balance' => 'decimal:2',
        'frozen_balance' => 'decimal:2',
        'fee_rate' => 'decimal:2',
        'status' => 'integer',
        'admin_remark' => 'string',
        'is_closed' => 'integer',
        'show_category' => 'integer',
        'show_sales' => 'integer',
        'fee_bearer_default' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 状态常量
     */
    const STATUS_PENDING = 0;      // 待审核
    const STATUS_NORMAL = 1;       // 正常
    const STATUS_DISABLED = 2;     // 禁用
    const STATUS_REJECTED = 3;     // 审核拒绝

    /**
     * 关联用户
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * 关联商品
     */
    public function goods()
    {
        return $this->hasMany(Goods::class, 'merchant_id', 'id');
    }

    /**
     * 关联订单
     */
    public function orders()
    {
        return $this->hasMany(Order::class, 'merchant_id', 'id');
    }

    /**
     * 关联优惠券
     */
    public function coupons()
    {
        return $this->hasMany(Coupon::class, 'merchant_id', 'id');
    }

    /**
     * 关联结算记录
     */
    public function settlements()
    {
        return $this->hasMany(Settlement::class, 'merchant_id', 'id');
    }

    /**
     * 关联提现记录
     */
    public function withdrawals()
    {
        return $this->hasMany(Withdrawal::class, 'merchant_id', 'id');
    }

    /**
     * 关联资金流水
     */
    public function fundFlows()
    {
        return $this->hasMany(FundFlow::class, 'merchant_id', 'id');
    }

    /**
     * 关联售后记录
     */
    public function afterSales()
    {
        return $this->hasMany(AfterSale::class, 'merchant_id', 'id');
    }

    /**
     * 获取状态文字
     */
    public function getStatusTextAttr($value, $data)
    {
        return [
            self::STATUS_PENDING => '待审核',
            self::STATUS_NORMAL => '正常',
            self::STATUS_DISABLED => '已禁用',
            self::STATUS_REJECTED => '审核拒绝',
        ][$data['status']] ?? '';
    }

    /**
     * 检查店铺 slug 是否存在
     */
    public static function checkShopSlugExists($slug)
    {
        return self::where('shop_slug', $slug)->count() > 0;
    }
}
