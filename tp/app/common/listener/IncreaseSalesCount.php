<?php

namespace app\common\listener;

use app\common\event\PaymentSuccess;
use app\common\model\Order;
use app\common\model\Goods;

/**
 * 增加商品销量监听器
 */
class IncreaseSalesCount
{
    /**
     * 处理支付成功后增加商品销量
     */
    public function handle(PaymentSuccess $event): void
    {
        // 销量在 CardService 中已经增加，这里可以记录统计日志
    }
}
