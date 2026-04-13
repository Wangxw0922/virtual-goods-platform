<?php

namespace app\common\model;

use think\Model;

/**
 * 优惠券模型
 */
class Coupon extends Model
{
    protected $table = 'coupons';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $type = [
        'id' => 'integer',
        'merchant_id' => 'integer',
        'type' => 'integer',
        'scope' => 'integer',
        'value' => 'decimal:2',
        'min_amount' => 'decimal:2',
        'total_count' => 'integer',
        'used_count' => 'integer',
        'goods_ids' => 'array',
        'status' => 'integer',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    /**
     * 适用范围常量
     */
    const SCOPE_ALL = 1;     // 全店通用
    const SCOPE_GOODS = 2;   // 指定商品

    /**
     * 类型常量
     */
    const TYPE_FIXED_DISCOUNT = 1;   // 满减
    const TYPE_PERCENTAGE = 2;       // 折扣
    const TYPE_FIXED_AMOUNT = 3;     // 固定减免

    /**
     * 状态常量
     */
    const STATUS_ACTIVE = 1;         // 有效
    const STATUS_DISABLED = 0;       // 已停用

    /**
     * 关联商家
     */
    public function merchant()
    {
        return $this->belongsTo(Merchant::class, 'merchant_id', 'id');
    }

    /**
     * 关联使用记录
     */
    public function uses()
    {
        return $this->hasMany(CouponUse::class, 'coupon_id', 'id');
    }

    /**
     * 检查优惠码是否存在
     */
    public static function checkCodeExists($code)
    {
        return self::where('code', $code)->count() > 0;
    }

    /**
     * 获取可用优惠券
     */
    public static function getAvailable($code, $merchantId = null)
    {
        $query = self::where('code', $code)
            ->where('status', self::STATUS_ACTIVE)
            ->where('start_at', '<=', date('Y-m-d H:i:s'))
            ->where('end_at', '>=', date('Y-m-d H:i:s'));

        if ($merchantId !== null) {
            $query->where(function ($q) use ($merchantId) {
                $q->where('merchant_id', 0)->whereOr('merchant_id', $merchantId);
            });
        }

        return $query->find();
    }

    /**
     * 是否还可以使用
     */
    public function canUse()
    {
        if ($this->status != self::STATUS_ACTIVE) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        if ($this->start_at > $now || $this->end_at < $now) {
            return false;
        }

        if ($this->total_count > 0 && $this->used_count >= $this->total_count) {
            return false;
        }

        return true;
    }

    /**
     * 计算优惠金额
     */
    public function calculateDiscount($amount)
    {
        switch ($this->type) {
            case self::TYPE_FIXED_DISCOUNT:
                // 满减
                if ($amount >= $this->min_amount) {
                    return $this->value;
                }
                return 0;

            case self::TYPE_PERCENTAGE:
                // 折扣
                return $amount * (1 - $this->value / 10);

            case self::TYPE_FIXED_AMOUNT:
                // 固定减免（无门槛）
                return min($this->value, $amount);

            default:
                return 0;
        }
    }

    /**
     * 增加使用次数
     */
    public function incrementUsed()
    {
        if ($this->total_count > 0) {
            $this->used_count = $this->used_count + 1;
            return $this->save();
        }
        return true;
    }
}
