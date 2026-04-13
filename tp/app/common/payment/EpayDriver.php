<?php

namespace app\common\payment;

/**
 * 易支付驱动（通用协议）
 */
class EpayDriver implements PaymentInterface
{
    protected $apiUrl;
    protected $pid;
    protected $key;

    public function __construct()
    {
        $this->apiUrl = \app\common\model\Setting::getValue('epay_api_url', '');
        $this->pid = \app\common\model\Setting::getValue('epay_pid', '');
        $this->key = \app\common\model\Setting::getValue('epay_key', '');
    }

    /**
     * 创建支付请求
     */
    public function create(array $orderData): array
    {
        $params = [
            'pid' => $this->pid,
            'type' => $orderData['pay_type'] ?? 'wx', // wx 或 alipay
            'out_trade_no' => $orderData['order_sn'],
            'return_url' => $orderData['return_url'] ?? '',
            'notify_url' => $orderData['notify_url'] ?? '',
            'name' => $orderData['subject'] ?? '',
            'money' => $orderData['amount'],
            'clientip' => request()->ip(),
        ];

        ksort($params);
        $signString = http_build_query($params) . $this->key;
        $params['sign'] = md5($signString);
        $params['sign_type'] = 'MD5';

        // 生成支付跳转 URL
        $payUrl = $this->apiUrl . '/submit.php?' . http_build_query($params);

        return [
            'pay_url' => $payUrl,
            'type' => $params['type'],
        ];
    }

    /**
     * 验证回调签名
     */
    public function verifyCallback(array $params): bool
    {
        $sign = $params['sign'] ?? '';
        unset($params['sign']);
        unset($params['sign_type']);

        ksort($params);
        $signString = http_build_query($params) . $this->key;

        return md5($signString) === $sign;
    }

    /**
     * 解析回调数据
     */
    public function parseCallback(array $params): array
    {
        return [
            'out_trade_no' => $params['out_trade_no'] ?? '',
            'trade_no' => $params['trade_no'] ?? '',
            'amount' => $params['money'] ?? 0,
            'trade_status' => $params['trade_status'] ?? '',
        ];
    }

    /**
     * 查询订单状态
     */
    public function query(string $outTradeNo): array
    {
        $params = [
            'pid' => $this->pid,
            'out_trade_no' => $outTradeNo,
        ];

        ksort($params);
        $signString = http_build_query($params) . $this->key;
        $params['sign'] = md5($signString);

        $result = file_get_contents($this->apiUrl . '/api.php?' . http_build_query($params));
        return json_decode($result, true) ?? [];
    }

    /**
     * 发起退款
     */
    public function refund(array $refundData): bool
    {
        // 易支付通常不支持 API 退款，需要手动操作
        return false;
    }
}
