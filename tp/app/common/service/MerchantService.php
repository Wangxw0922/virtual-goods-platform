<?php

namespace app\common\service;

use app\common\model\Merchant;
use app\common\model\User;
use app\common\model\Goods;
use app\common\model\Order;
use app\common\model\AfterSale;
use app\common\model\Withdrawal;
use app\common\model\FundFlow;
use think\facade\Db;
use think\exception\ValidateException;

/**
 * 商家服务
 */
class MerchantService
{
    /**
     * 创建商家
     *
     * @param int $userId 用户 ID
     * @param array $data 商家数据
     * @return Merchant
     */
    public function create(int $userId, array $data): Merchant
    {
        // 检查是否已是商家
        $existing = Merchant::where('user_id', $userId)->find();
        if ($existing) {
            throw new ValidateException('您已经是商家');
        }

        // 检查店铺 slug 是否存在
        if (Merchant::checkShopSlugExists($data['shop_slug'])) {
            throw new ValidateException('店铺标识已被使用');
        }

        $merchant = new Merchant();
        $merchant->user_id = $userId;
        $merchant->shop_name = $data['shop_name'];
        $merchant->shop_slug = $data['shop_slug'];
        $merchant->shop_logo = $data['shop_logo'] ?? '';
        $merchant->shop_banner = $data['shop_banner'] ?? '';
        $merchant->shop_notice = $data['shop_notice'] ?? '';
        $merchant->contact_qq = $data['contact_qq'] ?? '';
        $merchant->contact_wechat = $data['contact_wechat'] ?? '';
        $merchant->contact_phone = $data['contact_phone'] ?? '';
        $merchant->template_id = $data['template_id'] ?? 1;
        $merchant->template_config = $data['template_config'] ?? null;
        $merchant->seo_title = $data['seo_title'] ?? '';
        $merchant->seo_keywords = $data['seo_keywords'] ?? '';
        $merchant->seo_description = $data['seo_description'] ?? '';
        $merchant->fee_rate = $data['fee_rate'] ?? Setting::getValue('default_fee_rate', 5.00);
        $merchant->status = Merchant::STATUS_PENDING;
        $merchant->save();

        return $merchant;
    }

    /**
     * 更新商家信息
     *
     * @param int $merchantId 商家 ID
     * @param array $data 更新数据
     * @return bool
     */
    public function update(int $merchantId, array $data): bool
    {
        $merchant = Merchant::find($merchantId);
        if (!$merchant) {
            throw new ValidateException('商家不存在');
        }

        // 检查店铺 slug 是否被他人使用
        if (isset($data['shop_slug']) && $data['shop_slug'] != $merchant->shop_slug) {
            if (Merchant::checkShopSlugExists($data['shop_slug'])) {
                throw new ValidateException('店铺标识已被使用');
            }
        }

        foreach ($data as $key => $value) {
            if ($key !== 'shop_slug' || $value != $merchant->shop_slug) {
                $merchant->$key = $value;
            }
        }

        return $merchant->save();
    }

    /**
     * 审核商家
     *
     * @param int $merchantId 商家 ID
     * @param int $status 审核状态
     * @param int $adminId 操作管理员 ID
     * @return bool
     */
    public function audit(int $merchantId, int $status, int $adminId): bool
    {
        $merchant = Merchant::find($merchantId);
        if (!$merchant) {
            throw new ValidateException('商家不存在');
        }

        Db::startTrans();
        try {
            $merchant->status = $status;
            $merchant->save();

            // 发送通知邮件
            if ($status == Merchant::STATUS_NORMAL) {
                NotifyService::sendMerchantAuditPass($merchant);
            } else {
                NotifyService::sendMerchantAuditReject($merchant);
            }

            Db::commit();
            return true;

        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 禁用商家
     *
     * @param int $merchantId 商家 ID
     * @return bool
     */
    public function disable(int $merchantId): bool
    {
        $merchant = Merchant::find($merchantId);
        if (!$merchant) {
            throw new ValidateException('商家不存在');
        }

        $merchant->status = Merchant::STATUS_DISABLED;
        return $merchant->save();
    }

    /**
     * 启用商家
     *
     * @param int $merchantId 商家 ID
     * @return bool
     */
    public function enable(int $merchantId): bool
    {
        $merchant = Merchant::find($merchantId);
        if (!$merchant) {
            throw new ValidateException('商家不存在');
        }

        $merchant->status = Merchant::STATUS_NORMAL;
        return $merchant->save();
    }

    /**
     * 获取商家统计信息
     *
     * @param int $merchantId 商家 ID
     * @param string $period 统计周期：today/week/month
     * @return array
     */
    public function getStatistics(int $merchantId, string $period = 'today'): array
    {
        $startTime = $this->getPeriodStartTime($period);

        // 订单统计
        $orderCount = Order::where('merchant_id', $merchantId)
            ->where('created_at', '>=', $startTime)
            ->where('status', 'in', [Order::STATUS_DELIVERED, Order::STATUS_COMPLETED])
            ->count();

        // 销售统计
        $salesAmount = Order::where('merchant_id', $merchantId)
            ->where('created_at', '>=', $startTime)
            ->where('status', 'in', [Order::STATUS_DELIVERED, Order::STATUS_COMPLETED])
            ->sum('pay_amount');

        // 商品统计
        $goodsCount = Goods::where('merchant_id', $merchantId)
            ->where('status', Goods::STATUS_ON_SALE)
            ->count();

        // 待发货订单（已支付待手动发货）
        $pendingDelivery = Order::where('merchant_id', $merchantId)
            ->where('status', Order::STATUS_PAID)
            ->count();

        // 待付款订单
        $pendingPayment = Order::where('merchant_id', $merchantId)
            ->where('status', Order::STATUS_PENDING)
            ->count();

        // 待处理售后
        $pendingAftersale = AfterSale::where('merchant_id', $merchantId)
            ->whereIn('status', [AfterSale::STATUS_PENDING, AfterSale::STATUS_MERCHANT_HANDLING])
            ->count();

        // 库存预警：已上架且 stock_warning > 0 且 stock <= stock_warning
        $stockWarning = Goods::where('merchant_id', $merchantId)
            ->where('status', Goods::STATUS_ON_SALE)
            ->where('stock_warning', '>', 0)
            ->whereRaw('stock <= stock_warning')
            ->count();

        return [
            'order_count' => $orderCount,
            'sales_amount' => $salesAmount ?? 0,
            'goods_count' => $goodsCount,
            'pending_count' => $pendingDelivery,
            'pending_payment' => $pendingPayment,
            'pending_delivery' => $pendingDelivery,
            'pending_aftersale' => $pendingAftersale,
            'stock_warning_count' => $stockWarning,
        ];
    }

    /**
     * 获取周期开始时间
     */
    protected function getPeriodStartTime(string $period): string
    {
        switch ($period) {
            case 'today':
                return date('Y-m-d 00:00:00');
            case 'week':
                return date('Y-m-d 00:00:00', strtotime('monday this week'));
            case 'month':
                return date('Y-m-01 00:00:00');
            default:
                return date('Y-m-d 00:00:00');
        }
    }

    /**
     * 申请提现
     *
     * @param int $merchantId 商家 ID
     * @param float $amount 提现金额
     * @param string $channel 提现渠道
     * @param string $account 收款账户
     * @return Withdrawal
     */
    public function withdraw(int $merchantId, float $amount, string $channel, string $account): Withdrawal
    {
        $merchant = Merchant::find($merchantId);
        if (!$merchant) {
            throw new ValidateException('商家不存在');
        }

        // 检查最低提现金额
        $minAmount = Setting::getValue('min_withdrawal_amount', 10);
        if ($amount < $minAmount) {
            throw new ValidateException("最低提现金额为{$minAmount}元");
        }

        // 检查余额
        if ($merchant->balance < $amount) {
            throw new ValidateException('余额不足');
        }

        // 计算手续费
        $feeRate = $merchant->fee_rate / 100;
        $feeAmount = $amount * $feeRate;
        $actualAmount = $amount - $feeAmount;

        Db::startTrans();
        try {
            // 冻结余额
            $merchant->balance -= $amount;
            $merchant->frozen_balance += $amount;
            $merchant->save();

            // 创建提现申请
            $withdrawal = new Withdrawal();
            $withdrawal->merchant_id = $merchantId;
            $withdrawal->amount = $amount;
            $withdrawal->fee_amount = $feeAmount;
            $withdrawal->actual_amount = $actualAmount;
            $withdrawal->channel = $channel;
            $withdrawal->account_info = $this->encryptAccount($account);
            $withdrawal->status = Withdrawal::STATUS_PENDING;
            $withdrawal->save();

            // 记录资金流水
            FundFlow::record(
                $merchantId,
                FundFlow::TYPE_WITHDRAWAL,
                -$amount,
                $merchant->balance + $amount,
                $merchant->balance,
                $withdrawal->id,
                'withdrawal',
                '申请提现'
            );

            Db::commit();
            return $withdrawal;

        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 加密收款账户
     */
    protected function encryptAccount(string $account): string
    {
        $key = env('ACCOUNT_ENCRYPTION_KEY', 'default_account_key');
        return base64_encode(openssl_encrypt($account, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, substr(md5($key), 0, 16)));
    }

    /**
     * 解密收款账户
     */
    public function decryptAccount(string $encrypted): string
    {
        $key = env('ACCOUNT_ENCRYPTION_KEY', 'default_account_key');
        return openssl_decrypt(base64_decode($encrypted), 'AES-256-CBC', $key, OPENSSL_RAW_DATA, substr(md5($key), 0, 16));
    }
}
