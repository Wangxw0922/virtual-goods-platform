<?php

namespace app\common\payment;

/**
 * USDT 支付驱动（对接第三方 USDT 支付平台）
 */
class UsdtDriver implements PaymentInterface
{
    protected $apiUrl;
    protected $merchantId;
    protected $secretKey;

    public function __construct()
    {
        $this->apiUrl = \app\common\model\Setting::getValue('usdt_api_url', '');
        $this->merchantId = \app\common\model\Setting::getValue('usdt_merchant_id', '');
        $this->secretKey = \app\common\model\Setting::getValue('usdt_secret_key', '');
    }

    /**
     * 创建支付请求
     */
    public function create(array $orderData): array
    {
        $params = [
            'merchant_id' => $this->merchantId,
            'order_id' => $orderData['order_sn'],
            'amount' => $orderData['amount'],
            'currency' => 'USDT',
            'notify_url' => $orderData['notify_url'] ?? '',
            'return_url' => $orderData['return_url'] ?? '',
            'timestamp' => time(),
        ];

        $params['sign'] = $this->generateSign($params);

        $response = $this->httpPost($this->apiUrl . '/create_order', $params);
        $result = json_decode($response, true);

        return [
            'pay_url' => $result['pay_url'] ?? '',
            'qr_code' => $result['qr_code'] ?? '',
            'type' => 'usdt',
        ];
    }

    /**
     * 验证回调签名
     */
    public function verifyCallback(array $params): bool
    {
        $sign = $params['sign'] ?? '';
        unset($params['sign']);

        return $this->generateSign($params) === $sign;
    }

    /**
     * 解析回调数据
     */
    public function parseCallback(array $params): array
    {
        return [
            'out_trade_no' => $params['order_id'] ?? '',
            'trade_no' => $params['transaction_id'] ?? '',
            'amount' => $params['amount'] ?? 0,
            'trade_status' => $params['status'] ?? '',
        ];
    }

    /**
     * 查询订单状态
     */
    public function query(string $outTradeNo): array
    {
        $params = [
            'merchant_id' => $this->merchantId,
            'order_id' => $outTradeNo,
            'timestamp' => time(),
        ];

        $params['sign'] = $this->generateSign($params);

        $response = $this->httpPost($this->apiUrl . '/query_order', $params);
        return json_decode($response, true) ?? [];
    }

    /**
     * 发起退款
     */
    public function refund(array $refundData): bool
    {
        // USDT 通常不支持自动退款
        return false;
    }

    /**
     * 生成签名
     */
    protected function generateSign(array $params): string
    {
        ksort($params);
        $signString = http_build_query($params) . $this->secretKey;
        return hash('sha256', $signString);
    }

    /**
     * HTTP POST 请求
     */
    protected function httpPost(string $url, array $params)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $result = curl_exec($ch);
        curl_close($ch);
        return $result;
    }
}
