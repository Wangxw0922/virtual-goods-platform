<?php

namespace app\common\event;

/**
 * 支付成功事件
 */
class PaymentSuccess
{
    public int $orderId;

    public function __construct(int $orderId)
    {
        $this->orderId = $orderId;
    }
}
