<?php

namespace app\common\payment;

/**
 * 微信支付驱动（简化版，实际使用请对接官方 SDK）
 */
class WechatPayDriver implements PaymentInterface
{
    protected $appId;
    protected $mchId;
    protected $apiKey;
    protected $privateKey;
    protected $certSerialNo;

    public function __construct()
    {
        $this->appId = \app\common\model\Setting::getValue('wechat_app_id', '');
        $this->mchId = \app\common\model\Setting::getValue('wechat_mch_id', '');
        $this->apiKey = \app\common\model\Setting::getValue('wechat_api_key', '');
        $this->privateKey = \app\common\model\Setting::getValue('wechat_private_key', '');
        $this->certSerialNo = \app\common\model\Setting::getValue('wechat_cert_serial_no', '');
    }

    /**
     * 创建支付请求（生成 Native 支付二维码链接）
     */
    public function create(array $orderData): array
    {
        // 简化实现：生成 Native 支付链接
        // 实际应使用微信支付官方 SDK
        $params = [
            'appid' => $this->appId,
            'mch_id' => $this->mchId,
            'nonce_str' => uniqid(),
            'body' => $orderData['subject'] ?? '订单支付',
            'out_trade_no' => $orderData['order_sn'],
            'total_fee' => (int) ($orderData['amount'] * 100),
            'spbill_create_ip' => request()->ip(),
            'notify_url' => $orderData['notify_url'] ?? '',
            'trade_type' => 'NATIVE',
        ];

        ksort($params);
        $signString = http_build_query($params) . '&key=' . $this->apiKey;
        $params['sign'] = strtoupper(md5($signString));

        $xml = $this->arrayToXml($params);

        // 调用微信支付统一下单接口
        $response = $this->httpPost('https://api.mch.weixin.qq.com/pay/unifiedorder', $xml);
        $result = $this->xmlToArray($response);

        return [
            'code_url' => $result['code_url'] ?? '',
            'type' => 'wechat',
        ];
    }

    /**
     * 验证回调签名
     */
    public function verifyCallback(array $params): bool
    {
        if (!isset($params['sign'])) {
            return false;
        }

        $sign = $params['sign'];
        unset($params['sign']);

        ksort($params);
        $signString = http_build_query($params) . '&key=' . $this->apiKey;

        return strtoupper(md5($signString)) === $sign;
    }

    /**
     * 解析回调数据
     */
    public function parseCallback(array $params): array
    {
        return [
            'out_trade_no' => $params['out_trade_no'] ?? '',
            'trade_no' => $params['transaction_id'] ?? '',
            'amount' => ($params['total_fee'] ?? 0) / 100,
            'trade_status' => $params['result_code'] ?? '',
        ];
    }

    /**
     * 查询订单状态
     */
    public function query(string $outTradeNo): array
    {
        $params = [
            'appid' => $this->appId,
            'mch_id' => $this->mchId,
            'out_trade_no' => $outTradeNo,
            'nonce_str' => uniqid(),
        ];

        ksort($params);
        $signString = http_build_query($params) . '&key=' . $this->apiKey;
        $params['sign'] = strtoupper(md5($signString));

        $xml = $this->arrayToXml($params);
        $response = $this->httpPost('https://api.mch.weixin.qq.com/pay/orderquery', $xml);

        return $this->xmlToArray($response);
    }

    /**
     * 发起退款
     */
    public function refund(array $refundData): bool
    {
        // 简化实现
        return false;
    }

    /**
     * 数组转 XML
     */
    protected function arrayToXml(array $array): string
    {
        $xml = '<xml>';
        foreach ($array as $key => $val) {
            if (is_numeric($val)) {
                $xml .= "<{$key}>{$val}</{$key}>";
            } else {
                $xml .= "<{$key}><![CDATA[{$val}]]></{$key}>";
            }
        }
        $xml .= '</xml>';
        return $xml;
    }

    /**
     * XML 转数组
     */
    protected function xmlToArray(string $xml): array
    {
        $data = json_decode(json_encode(simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA)), true);
        return $data ?: [];
    }

    /**
     * HTTP POST 请求
     */
    protected function httpPost(string $url, string $data)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $result = curl_exec($ch);
        curl_close($ch);
        return $result;
    }
}
