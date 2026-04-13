<?php

namespace app\common\listener;

use app\common\event\PaymentSuccess;
use app\common\model\Order;
use app\common\model\Merchant;

/**
 * 增加商家待结算金额监听器
 */
class IncreaseMerchantBalance
{
    /**
     * 处理支付成功后增加商家待结算金额
     */
    public function handle(PaymentSuccess $event): void
    {
        $order = Order::find($event->orderId);
        if (!$order) {
            return;
        }

        // 注意：这里只是标记，实际结算在夜间任务中执行
        // 实际余额增加在 SettlementService 中处理
    }
}
