<?php

namespace app\common\payment;

/**
 * 支付驱动接口
 */
interface PaymentInterface
{
    /**
     * 创建支付请求
     *
     * @param array $orderData 订单数据
     * @return array 支付参数
     */
    public function create(array $orderData): array;

    /**
     * 验证回调签名
     *
     * @param array $params 回调参数
     * @return bool
     */
    public function verifyCallback(array $params): bool;

    /**
     * 解析回调数据
     *
     * @param array $params 回调参数
     * @return array 标准化数据
     */
    public function parseCallback(array $params): array;

    /**
     * 查询订单状态
     *
     * @param string $outTradeNo 第三方订单号
     * @return array
     */
    public function query(string $outTradeNo): array;

    /**
     * 发起退款
     *
     * @param array $refundData 退款数据
     * @return bool
     */
    public function refund(array $refundData): bool;
}
