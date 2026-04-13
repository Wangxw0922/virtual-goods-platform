<?php

namespace app\common\service;

use app\common\model\Order;
use app\common\model\PaymentLog;
use app\common\model\Merchant;
use think\facade\Event;
use think\facade\Db;
use think\exception\ValidateException;

/**
 * 支付服务
 */
class PaymentService
{
    /**
     * 支付渠道驱动
     */
    protected $drivers = [];

    /**
     * 构造函数 - 注册支付驱动
     */
    public function __construct()
    {
        $this->drivers = [
            'alipay' => \app\common\payment\AlipayDriver::class,
            'wechat' => \app\common\payment\WechatPayDriver::class,
            'epay'   => \app\common\payment\EpayDriver::class,
            'usdt'   => \app\common\payment\UsdtDriver::class,
            'mock'   => \app\common\payment\MockDriver::class,  // 模拟支付
        ];
    }

    /**
     * 获取支付驱动
     *
     * @param string $channel 支付渠道
     * @return object
     */
    public function getDriver(string $channel)
    {
        if (!isset($this->drivers[$channel])) {
            throw new ValidateException('不支持的支付方式');
        }

        $class = $this->drivers[$channel];
        return new $class();
    }

    /**
     * 创建支付请求
     *
     * @param int $orderId 订单 ID
     * @param string $channel 支付渠道
     * @return array 支付参数
     */
    public function createPayment(int $orderId, string $channel): array
    {
        $order = Order::find($orderId);
        if (!$order) {
            throw new ValidateException('订单不存在');
        }

        if ($order->status != Order::STATUS_PENDING) {
            throw new ValidateException('订单状态异常');
        }

        $driver = $this->getDriver($channel);

        $orderData = [
            'order_id' => $order->id,
            'order_sn' => $order->order_sn,
            'amount' => $order->pay_amount,
            'subject' => '发卡平台订单 - ' . $order->goods->name,
            'body' => $order->goods->description ?? '',
        ];

        return $driver->create($orderData);
    }

    /**
     * 处理支付回调
     *
     * @param string $channel 支付渠道
     * @param array $params 回调参数
     * @return bool 处理结果
     */
    public function handleCallback(string $channel, array $params): bool
    {
        $driver = $this->getDriver($channel);

        // 验证签名
        if (!$driver->verifyCallback($params)) {
            return false;
        }

        // 解析回调数据
        $callbackData = $driver->parseCallback($params);

        $outTradeNo = $callbackData['out_trade_no'] ?? '';
        $tradeNo = $callbackData['trade_no'] ?? '';
        $amount = $callbackData['amount'] ?? 0;

        // 查找订单
        $order = Order::where('order_sn', $outTradeNo)->find();

        if (!$order) {
            return false;
        }

        // 幂等性检查 - 已处理过的订单不重复处理
        if ($order->status != Order::STATUS_PENDING) {
            return true;
        }

        // 金额校验（允许误差0.01）
        if (abs($amount - $order->pay_amount) > 0.01) {
            return false;
        }

        Db::startTrans();
        try {
            // 更新订单状态
            $order->status = Order::STATUS_PAID;
            $order->paid_at = date('Y-m-d H:i:s');
            $order->payment_channel = $channel;
            $order->save();

            // 记录支付日志
            $paymentLog = new PaymentLog();
            $paymentLog->order_id = $order->id;
            $paymentLog->channel = $channel;
            $paymentLog->amount = $amount;
            $paymentLog->trade_no = $tradeNo;
            $paymentLog->notify_data = json_encode($params);
            $paymentLog->status = PaymentLog::STATUS_SUCCESS;
            $paymentLog->save();

            Db::commit();

            // 触发支付成功事件（解耦后续业务）
            $event = new \app\common\event\PaymentSuccess($order->id);
            Event::trigger('PaymentSuccess', $event);

            return true;

        } catch (\Exception $e) {
            Db::rollback();
            return false;
        }
    }

    /**
     * 查询订单支付状态
     *
     * @param string $channel 支付渠道
     * @param string $outTradeNo 第三方订单号
     * @return array 支付状态
     */
    public function queryOrder(string $channel, string $outTradeNo): array
    {
        $driver = $this->getDriver($channel);
        return $driver->query($outTradeNo);
    }

    /**
     * 发起退款
     *
     * @param int $orderId 订单 ID
     * @param float $amount 退款金额
     * @param string $reason 退款原因
     * @return bool
     */
    public function refund(int $orderId, float $amount, string $reason = ''): bool
    {
        $order = Order::find($orderId);
        if (!$order) {
            throw new ValidateException('订单不存在');
        }

        if (!$order->payment_channel) {
            throw new ValidateException('订单未支付');
        }

        $driver = $this->getDriver($order->payment_channel);

        $refundData = [
            'order_id' => $order->id,
            'out_trade_no' => $order->out_trade_no,
            'trade_no' => $order->paymentLog->trade_no ?? '',
            'amount' => $amount,
            'reason' => $reason,
        ];

        return $driver->refund($refundData);
    }
}
