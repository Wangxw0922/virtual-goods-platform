<?php

namespace app\common\model;

use think\Model;

/**
 * 充值订单模型
 */
class RechargeOrder extends Model
{
    protected $table = 'recharge_orders';
    protected $pk = 'id';

    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $type = [
        'id' => 'integer',
        'user_id' => 'integer',
        'amount' => 'decimal:2',
        'status' => 'integer',
        'paid_at' => 'datetime',
        'closed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 订单状态常量
     */
    const STATUS_PENDING = 0;     // 待支付
    const STATUS_PAID = 1;        // 已支付
    const STATUS_CLOSED = 2;      // 已关闭

    /**
     * 关联用户
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * 生成订单号
     */
    public static function generateOrderSn()
    {
        return 'R' . date('YmdHis') . substr(implode('', unpack('N', microtime(true) * 1)), 0, 4);
    }

    /**
     * 获取状态文字
     */
    public function getStatusTextAttr($value, $data)
    {
        return [
            self::STATUS_PENDING => '待支付',
            self::STATUS_PAID => '已支付',
            self::STATUS_CLOSED => '已关闭',
        ][$data['status']] ?? '';
    }
}
