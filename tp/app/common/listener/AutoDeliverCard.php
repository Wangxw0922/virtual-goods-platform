<?php

namespace app\common\listener;

use app\common\event\PaymentSuccess;
use app\common\service\CardService;
use app\common\service\NotifyService;
use app\common\service\MerchantService;
use app\common\model\Order;
use app\common\model\Goods;

/**
 * 自动发货监听器
 */
class AutoDeliverCard
{
    protected $cardService;

    public function __construct(CardService $cardService)
    {
        $this->cardService = $cardService;
    }

    /**
     * 处理支付成功后的自动发货
     */
    public function handle(PaymentSuccess $event): void
    {
        $order = Order::find($event->orderId);
        if (!$order) {
            return;
        }

        // 如果是自动发货商品，执行自动发货
        if ($order->deliver_type == Goods::DELIVERY_AUTO) {
            try {
                $cards = $this->cardService->autoDeliver($event->orderId);

                // 发送订单通知邮件给买家
                NotifyService::sendOrderNotify($order, $cards);

            } catch (\Exception $e) {
                // 记录日志，可能需要人工介入
                \think\facade\Log::error("Auto deliver failed for order {$event->orderId}: " . $e->getMessage());
            }
        }
    }
}
