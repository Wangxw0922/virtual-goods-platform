<?php

namespace app\api\controller;

use app\common\model\RechargeOrder;
use app\common\model\User;
use app\common\model\FundFlow;
use think\facade\Db;

/**
 * 用户充值控制器
 */
class RechargeController extends ApiController
{
    /**
     * 创建充值订单
     */
    public function create()
    {
        $userId = $this->request->userId;
        if (!$userId) {
            return $this->error('请先登录', 401);
        }

        $amount = $this->request->param('amount', 0);
        $channel = $this->request->param('channel', '');

        if ($amount <= 0) {
            return $this->error('充值金额必须大于0');
        }

        if ($amount > 10000) {
            return $this->error('单次充值不能超过10000元');
        }

        if (!in_array($channel, ['alipay', 'wechat', 'usdt', 'mock'])) {
            return $this->error('不支持的支付方式');
        }

        Db::startTrans();
        try {
            $order = new RechargeOrder();
            $order->user_id = $userId;
            $order->order_sn = RechargeOrder::generateOrderSn();
            $order->amount = $amount;
            $order->channel = $channel;
            $order->status = RechargeOrder::STATUS_PENDING;
            $order->save();

            Db::commit();

            // 根据渠道生成支付信息
            $payInfo = $this->buildPayInfo($order, $channel);

            return $this->success([
                'order_sn' => $order->order_sn,
                'order_id' => $order->id,
                'amount' => $order->amount,
                'channel' => $channel,
                'pay_info' => $payInfo,
            ], '充值订单创建成功');

        } catch (\Exception $e) {
            Db::rollback();
            return $this->error($e->getMessage());
        }
    }

    /**
     * 查询充值状态
     */
    public function checkStatus($orderSn)
    {
        $userId = $this->request->userId;
        if (!$userId) {
            return $this->error('请先登录', 401);
        }

        $order = RechargeOrder::where('order_sn', $orderSn)
            ->where('user_id', $userId)
            ->find();

        if (!$order) {
            return $this->error('订单不存在');
        }

        return $this->success([
            'order_sn' => $order->order_sn,
            'amount' => $order->amount,
            'status' => $order->status,
            'status_text' => $order->status_text,
            'is_paid' => $order->status == RechargeOrder::STATUS_PAID,
        ]);
    }

    /**
     * 充值订单列表
     */
    public function list()
    {
        $userId = $this->request->userId;
        if (!$userId) {
            return $this->error('请先登录', 401);
        }

        $page = $this->request->param('page', 1);
        $pageSize = $this->request->param('page_size', 10);

        $orders = RechargeOrder::where('user_id', $userId)
            ->order('id', 'desc')
            ->paginate($pageSize);

        return $this->paginate($orders);
    }

    /**
     * 模拟支付回调（开发测试用）
     */
    public function mockCallback()
    {
        $orderSn = $this->request->param('order_sn', '');
        $status = $this->request->param('status', 'success');

        if (!$orderSn) {
            return $this->error('订单号不能为空');
        }

        $order = RechargeOrder::where('order_sn', $orderSn)
            ->where('status', RechargeOrder::STATUS_PENDING)
            ->find();

        if (!$order) {
            return 'fail';
        }

        if ($status !== 'success') {
            $order->status = RechargeOrder::STATUS_CLOSED;
            $order->save();
            return 'fail';
        }

        Db::startTrans();
        try {
            $order->status = RechargeOrder::STATUS_PAID;
            $order->paid_at = date('Y-m-d H:i:s');
            $order->save();

            // 给用户增加余额
            $user = User::find($order->user_id);
            if ($user) {
                $balanceBefore = $user->balance ?? 0;
                $user->balance = $balanceBefore + $order->amount;
                $user->save();

                // 记录充值流水（FundFlow 针对商家，用户余额记录可扩展）
            }

            Db::commit();
            return 'success';

        } catch (\Exception $e) {
            Db::rollback();
            return 'fail';
        }
    }

    /**
     * 模拟充值支付页面（开发测试用）
     */
    public function mockPay()
    {
        $orderSn = $this->request->param('order_sn', '');
        $amount = $this->request->param('amount', 0);

        if (!$orderSn) {
            return '订单号不能为空';
        }

        $order = RechargeOrder::where('order_sn', $orderSn)->find();
        if (!$order) {
            return '充值订单不存在';
        }

        $callbackUrl = '/api/recharge/callback/mock';

        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>模拟充值支付 - 开发测试</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .container { background: white; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); padding: 40px; max-width: 400px; width: 100%; text-align: center; }
        .title { font-size: 24px; color: #333; margin-bottom: 10px; }
        .subtitle { color: #999; font-size: 14px; margin-bottom: 30px; }
        .info-box { background: #f8f9fa; border-radius: 8px; padding: 20px; margin-bottom: 30px; text-align: left; }
        .info-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; }
        .info-row:last-child { margin-bottom: 0; }
        .info-label { color: #666; }
        .info-value { color: #333; font-weight: 500; }
        .amount { color: #f56c6c; font-size: 24px; font-weight: bold; }
        .btn { display: block; width: 100%; padding: 15px; border: none; border-radius: 8px; font-size: 16px; cursor: pointer; margin-bottom: 15px; transition: all 0.3s; }
        .btn-success { background: #67c23a; color: white; }
        .btn-success:hover { background: #85ce61; }
        .btn-fail { background: #f56c6c; color: white; }
        .btn-fail:hover { background: #f78989; }
        .warning { background: #fdf6ec; border: 1px solid #f5dab1; color: #e6a23c; padding: 12px; border-radius: 6px; font-size: 13px; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="title">模拟充值支付</h1>
        <p class="subtitle">开发测试环境专用</p>
        <div class="info-box">
            <div class="info-row">
                <span class="info-label">充值单号</span>
                <span class="info-value">{$orderSn}</span>
            </div>
            <div class="info-row">
                <span class="info-label">充值金额</span>
                <span class="info-value amount">¥{$amount}</span>
            </div>
        </div>
        <form method="POST" action="{$callbackUrl}">
            <input type="hidden" name="order_sn" value="{$orderSn}">
            <input type="hidden" name="status" value="success">
            <button type="submit" class="btn btn-success">模拟充值成功</button>
        </form>
        <form method="POST" action="{$callbackUrl}">
            <input type="hidden" name="order_sn" value="{$orderSn}">
            <input type="hidden" name="status" value="fail">
            <button type="submit" class="btn btn-fail">模拟充值失败</button>
        </form>
        <div class="warning"><strong>注意：</strong>此页面仅在开发测试环境使用。</div>
    </div>
</body>
</html>
HTML;

        return response($html, 200, ['Content-Type' => 'text/html']);
    }

    /**
     * 构建支付信息
     */
    protected function buildPayInfo(RechargeOrder $order, string $channel): array
    {
        if ($channel === 'mock') {
            $mockUrl = '/api/recharge/mock/pay?order_sn=' . $order->order_sn . '&amount=' . $order->amount;
            return [
                'type' => 'redirect',
                'url' => $mockUrl,
            ];
        }

        // 其他渠道返回占位信息（需接入真实支付 SDK）
        return [
            'type' => 'pending',
            'message' => '支付渠道配置中，请使用模拟支付测试',
        ];
    }
}
