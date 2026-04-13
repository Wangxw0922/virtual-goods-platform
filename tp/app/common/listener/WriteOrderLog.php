<?php

namespace app\common\listener;

use app\common\event\PaymentSuccess;
use app\common\model\Order;

/**
 * 写入订单操作日志监听器
 */
class WriteOrderLog
{
    /**
     * 处理支付成功后写入日志
     */
    public function handle(PaymentSuccess $event): void
    {
        \app\common\model\OperationLog::record(
            'order_paid',
            'order',
            $event->orderId,
            null,
            null,
            null,
            "订单 {$event->orderId} 支付成功"
        );
    }
}
