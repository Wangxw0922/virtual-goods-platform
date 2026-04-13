<?php

namespace app\common\model;

use think\Model;

/**
 * 售后/投诉模型
 */
class AfterSale extends Model
{
    protected $table = 'after_sales';
    protected $pk = 'id';

    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $type = [
        'id' => 'integer',
        'order_id' => 'integer',
        'merchant_id' => 'integer',
        'user_id' => 'integer',
        'type' => 'integer',
        'images' => 'array',
        'status' => 'integer',
        'arbitrated_by' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 类型常量
     */
    const TYPE_REFUND = 1;        // 退款
    const TYPE_EXCHANGE = 2;      // 换货
    const TYPE_COMPLAINT = 3;     // 投诉

    /**
     * 状态常量
     */
    const STATUS_PENDING = 0;         // 待处理
    const STATUS_MERCHANT_HANDLING = 1;  // 商家处理中
    const STATUS_ADMIN_ARBITRATING = 2;  // 平台仲裁中
    const STATUS_COMPLETED = 3;     // 已完成
    const STATUS_REJECTED = 4;      // 已拒绝

    /**
     * 关联订单
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    /**
     * 关联商家
     */
    public function merchant()
    {
        return $this->belongsTo(Merchant::class, 'merchant_id', 'id');
    }

    /**
     * 关联用户
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * 关联仲裁管理员
     */
    public function arbitrator()
    {
        return $this->belongsTo(Admin::class, 'arbitrated_by', 'id');
    }

    /**
     * 获取类型文字
     */
    public function getTypeTextAttr($value, $data)
    {
        return [
            self::TYPE_REFUND => '退款',
            self::TYPE_EXCHANGE => '换货',
            self::TYPE_COMPLAINT => '投诉',
        ][$data['type']] ?? '';
    }

    /**
     * 获取状态文字
     */
    public function getStatusTextAttr($value, $data)
    {
        return [
            self::STATUS_PENDING => '待处理',
            self::STATUS_MERCHANT_HANDLING => '商家处理中',
            self::STATUS_ADMIN_ARBITRATING => '平台仲裁中',
            self::STATUS_COMPLETED => '已完成',
            self::STATUS_REJECTED => '已拒绝',
        ][$data['status']] ?? '';
    }
}
