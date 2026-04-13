<?php

namespace app\common\payment;

/**
 * 模拟支付驱动 - 用于开发测试
 *
 * 使用方式：
 * 1. 创建订单后调用支付接口，channel=mock
 * 2. 前端会收到一个模拟支付页面 URL
 * 3. 访问模拟支付页面，点击"模拟支付成功"或"模拟支付失败"
 * 4. 系统会调用回调接口，完成整个支付流程
 */
class MockDriver implements PaymentInterface
{
    /**
     * 创建模拟支付
     *
     * @param array $orderData 订单数据
     * @return array 支付参数
     */
    public function create(array $orderData): array
    {
        $orderSn = $orderData['order_sn'];
        $amount = $orderData['amount'];

        // 生成模拟支付页面 URL
        $mockPayUrl = '/api/payment/mock/pay?order_sn=' . $orderSn . '&amount=' . $amount;

        return [
            'pay_url' => $mockPayUrl,           // 模拟支付页面地址
            'pay_type' => 'redirect',            // 跳转支付
            'order_sn' => $orderSn,
            'amount' => $amount,
            'channel' => 'mock',
            'message' => '模拟支付：点击后将跳转到模拟支付页面',
        ];
    }

    /**
     * 验证回调签名（模拟支付无需验证）
     *
     * @param array $params 回调参数
     * @return bool
     */
    public function verifyCallback(array $params): bool
    {
        // 模拟支付不验证签名，直接返回 true
        return true;
    }

    /**
     * 解析回调数据
     *
     * @param array $params 回调参数
     * @return array 标准化数据
     */
    public function parseCallback(array $params): array
    {
        return [
            'out_trade_no' => $params['order_sn'] ?? '',
            'trade_no' => 'MOCK_' . date('YmdHis') . rand(1000, 9999),
            'amount' => $params['amount'] ?? 0,
            'status' => $params['status'] ?? 'success',
            'pay_time' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * 查询订单状态
     *
     * @param string $outTradeNo 第三方订单号
     * @return array
     */
    public function query(string $outTradeNo): array
    {
        return [
            'out_trade_no' => $outTradeNo,
            'status' => 'success',
            'pay_time' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * 发起退款
     *
     * @param array $refundData 退款数据
     * @return bool
     */
    public function refund(array $refundData): bool
    {
        // 模拟退款总是成功
        return true;
    }
}
