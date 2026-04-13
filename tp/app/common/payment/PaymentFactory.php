<?php

namespace app\common\payment;

/**
 * 支付工厂
 */
class PaymentFactory
{
    protected static $drivers = [];

    /**
     * 获取支付驱动
     *
     * @param string $channel 支付渠道
     * @return PaymentInterface
     */
    public static function make(string $channel): PaymentInterface
    {
        if (!isset(self::$drivers[$channel])) {
            self::$drivers[$channel] = self::createDriver($channel);
        }

        return self::$drivers[$channel];
    }

    /**
     * 创建支付驱动
     */
    protected static function createDriver(string $channel): PaymentInterface
    {
        $drivers = [
            'alipay' => \app\common\payment\AlipayDriver::class,
            'wechat' => \app\common\payment\WechatPayDriver::class,
            'epay'   => \app\common\payment\EpayDriver::class,
            'usdt'   => \app\common\payment\UsdtDriver::class,
            'mock'   => \app\common\payment\MockDriver::class,  // 模拟支付
        ];

        if (!isset($drivers[$channel])) {
            throw new \RuntimeException("不支持的支付方式：{$channel}");
        }

        return new $drivers[$channel]();
    }
}
