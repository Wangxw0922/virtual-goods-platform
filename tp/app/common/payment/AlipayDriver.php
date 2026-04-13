<?php

namespace app\common\payment;

/**
 * 支付宝驱动（简化版，实际使用请对接官方 SDK）
 */
class AlipayDriver implements PaymentInterface
{
    protected $appId;
    protected $privateKey;
    protected $publicKey;
    protected $gatewayUrl = 'https://openapi.alipay.com/gateway.do';

    public function __construct()
    {
        $this->appId = \app\common\model\Setting::getValue('alipay_app_id', '');
        $this->privateKey = \app\common\model\Setting::getValue('alipay_private_key', '');
        $this->publicKey = \app\common\model\Setting::getValue('alipay_public_key', '');
    }

    /**
     * 创建支付请求（生成扫码支付链接）
     */
    public function create(array $orderData): array
    {
        // 简化实现：生成二维码支付链接
        // 实际应使用支付宝官方 SDK
        $bizContent = json_encode([
            'out_trade_no' => $orderData['order_sn'],
            'total_amount' => $orderData['amount'],
            'subject' => $orderData['subject'] ?? '订单支付',
            'product_code' => 'FACE_TO_FACE_PAYMENT',
        ]);

        return [
            'pay_url' => $this->gatewayUrl . '?biz_content=' . urlencode($bizContent),
            'type' => 'alipay',
        ];
    }

    /**
     * 验证回调签名
     */
    public function verifyCallback(array $params): bool
    {
        // 移除签名和签名类型
        $sign = $params['sign'] ?? '';
        unset($params['sign']);
        unset($params['sign_type']);

        // 排序并拼接参数
        ksort($params);
        $stringToSign = http_build_query($params);

        // 验签
        $publicKey = "-----BEGIN PUBLIC KEY-----\n" .
            wordwrap($this->publicKey, 64, "\n", true) .
            "\n-----END PUBLIC KEY-----";

        $result = openssl_verify(
            $stringToSign,
            base64_decode($sign),
            $publicKey,
            OPENSSL_ALGO_SHA256
        );

        return $result === 1;
    }

    /**
     * 解析回调数据
     */
    public function parseCallback(array $params): array
    {
        return [
            'out_trade_no' => $params['out_trade_no'] ?? '',
            'trade_no' => $params['trade_no'] ?? '',
            'amount' => $params['total_amount'] ?? 0,
            'trade_status' => $params['trade_status'] ?? '',
        ];
    }

    /**
     * 查询订单状态
     */
    public function query(string $outTradeNo): array
    {
        // 简化实现
        return [];
    }

    /**
     * 发起退款
     */
    public function refund(array $refundData): bool
    {
        // 简化实现
        return false;
    }
}
