<?php

namespace app\common\listener;

use app\common\event\PaymentSuccess;
use app\common\service\NotifyService;
use app\common\model\Order;

/**
 * 发送订单通知监听器
 */
class SendEmailNotify
{
    /**
     * 处理支付成功后的通知发送
     */
    public function handle(PaymentSuccess $event): void
    {
        $order = Order::find($event->orderId);
        if (!$order) {
            return;
        }

        // 通知商家有新订单
        try {
            NotifyService::sendMerchantOrderNotify($order);
        } catch (\Exception $e) {
            \think\facade\Log::error("Send merchant notify failed for order {$event->orderId}: " . $e->getMessage());
        }
    }
}
