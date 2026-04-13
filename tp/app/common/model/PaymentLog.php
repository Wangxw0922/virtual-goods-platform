<?php

namespace app\common\model;

use think\Model;

/**
 * 支付记录模型
 */
class PaymentLog extends Model
{
    protected $table = 'payment_logs';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $type = [
        'id' => 'integer',
        'order_id' => 'integer',
        'amount' => 'decimal:2',
        'status' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * 状态常量
     */
    const STATUS_PENDING = 0;    // 处理中
    const STATUS_SUCCESS = 1;    // 成功
    const STATUS_FAILED = 2;     // 失败

    /**
     * 关联订单
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }
}
