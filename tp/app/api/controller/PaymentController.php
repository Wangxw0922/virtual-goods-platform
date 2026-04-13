<?php

namespace app\api\controller;

use app\common\model\Order;
use app\common\model\OrderCard;
use app\common\service\PaymentService;
use app\common\service\OrderService;
use app\common\service\CardService;
use think\App;

/**
 * 支付控制器
 */
class PaymentController extends ApiController
{
    protected $paymentService;
    protected $orderService;
    protected $cardService;

    public function __construct(
        App $app,
        PaymentService $paymentService,
        OrderService $orderService,
        CardService $cardService
    ) {
        parent::__construct($app);
        $this->paymentService = $paymentService;
        $this->orderService = $orderService;
        $this->cardService = $cardService;
    }

    /**
     * 创建支付
     */
    public function create()
    {
        $orderId = $this->request->param('order_id', 0);
        $channel = $this->request->param('channel', '');

        if (!$orderId) {
            return $this->error('订单 ID 不能为空');
        }

        if (!$channel) {
            return $this->error('请选择支付方式');
        }

        try {
            $result = $this->paymentService->createPayment($orderId, $channel);
            return $this->success($result);

        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 支付回调（统一入口）
     */
    public function callback($channel)
    {
        $params = $this->request->param();

        try {
            $result = $this->paymentService->handleCallback($channel, $params);

            if ($result) {
                // 支付成功
                return 'success';
            } else {
                // 支付失败
                return 'fail';
            }

        } catch (\Exception $e) {
            return 'fail';
        }
    }

    /**
     * 支付宝回调
     */
    public function alipayCallback()
    {
        return $this->callback('alipay');
    }

    /**
     * 微信支付回调
     */
    public function wechatCallback()
    {
        return $this->callback('wechat');
    }

    /**
     * 易支付回调
     */
    public function epayCallback()
    {
        return $this->callback('epay');
    }

    /**
     * 模拟支付回调
     */
    public function mockCallback()
    {
        return $this->callback('mock');
    }

    /**
     * 模拟支付页面
     */
    public function mockPay()
    {
        $orderSn = $this->request->param('order_sn', '');
        $amount = $this->request->param('amount', 0);

        if (!$orderSn) {
            return '订单号不能为空';
        }

        // 查找订单
        $order = Order::where('order_sn', $orderSn)->find();
        if (!$order) {
            return '订单不存在';
        }

        // 生成回调 URL
        $callbackUrl = '/api/payment/callback/mock';

        // 返回模拟支付页面 HTML
        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>模拟支付 - 开发测试</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            padding: 40px;
            max-width: 400px;
            width: 100%;
            text-align: center;
        }
        .title {
            font-size: 24px;
            color: #333;
            margin-bottom: 10px;
        }
        .subtitle {
            color: #999;
            font-size: 14px;
            margin-bottom: 30px;
        }
        .info-box {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
            text-align: left;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }
        .info-row:last-child { margin-bottom: 0; }
        .info-label { color: #666; }
        .info-value { color: #333; font-weight: 500; }
        .amount { color: #f56c6c; font-size: 24px; font-weight: bold; }
        .btn {
            display: block;
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        .btn-success {
            background: #67c23a;
            color: white;
        }
        .btn-success:hover { background: #85ce61; }
        .btn-fail {
            background: #f56c6c;
            color: white;
        }
        .btn-fail:hover { background: #f78989; }
        .warning {
            background: #fdf6ec;
            border: 1px solid #f5dab1;
            color: #e6a23c;
            padding: 12px;
            border-radius: 6px;
            font-size: 13px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="title">模拟支付</h1>
        <p class="subtitle">开发测试环境专用</p>

        <div class="info-box">
            <div class="info-row">
                <span class="info-label">订单编号</span>
                <span class="info-value">{$orderSn}</span>
            </div>
            <div class="info-row">
                <span class="info-label">支付金额</span>
                <span class="info-value amount">¥{$amount}</span>
            </div>
        </div>

        <form method="POST" action="{$callbackUrl}">
            <input type="hidden" name="order_sn" value="{$orderSn}">
            <input type="hidden" name="amount" value="{$amount}">
            <input type="hidden" name="status" value="success">
            <button type="submit" class="btn btn-success">模拟支付成功</button>
        </form>

        <form method="POST" action="{$callbackUrl}">
            <input type="hidden" name="order_sn" value="{$orderSn}">
            <input type="hidden" name="amount" value="{$amount}">
            <input type="hidden" name="status" value="fail">
            <button type="submit" class="btn btn-fail">模拟支付失败</button>
        </form>

        <div class="warning">
            <strong>注意：</strong>此页面仅在开发测试环境使用，生产环境请使用真实支付渠道。
        </div>
    </div>
</body>
</html>
HTML;

        return response($html, 200, ['Content-Type' => 'text/html']);
    }

    /**
     * 查询支付状态
     */
    public function query($orderId)
    {
        $order = Order::find($orderId);
        if (!$order) {
            return $this->error('订单不存在');
        }

        if (!$order->payment_channel) {
            return $this->error('订单未支付');
        }

        try {
            $result = $this->paymentService->queryOrder($order->payment_channel, $order->out_trade_no);
            return $this->success($result);

        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 轮询订单支付状态
     */
    public function checkStatus($orderSn)
    {
        $order = Order::where('order_sn', $orderSn)->find();
        if (!$order) {
            return $this->error('订单不存在');
        }

        $isPaid = $order->status >= Order::STATUS_PAID;

        $data = [
            'is_paid' => $isPaid,
            'status' => $order->status,
            'status_text' => $order->status_text,
        ];

        // 如果已支付且是自动发货，返回卡密
        if ($isPaid && $order->deliver_type == 1) {
            $cards = \app\common\model\OrderCard::where('order_id', $order->id)
                ->with('cardItem')
                ->select();

            $cardList = [];
            foreach ($cards as $card) {
                $cardList[] = [
                    'card_no' => $card->cardItem->card_no,
                    'card_secret' => $card->cardItem->card_secret,
                ];
            }

            $data['cards'] = $cardList;
        }

        return $this->success($data);
    }
}
