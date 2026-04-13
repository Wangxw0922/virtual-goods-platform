<?php

namespace app\common\service;

use app\common\model\Merchant;
use app\common\model\Order;
use app\common\model\Settlement;
use app\common\model\FundFlow;
use think\facade\Db;
use think\facade\Log;

/**
 * 结算服务 - 夜间自动结算
 */
class SettlementService
{
    /**
     * 每日自动结算
     *
     * @param string $settleDate 结算日期（默认昨天）
     * @return array 结算结果
     */
    public function dailySettle(string $settleDate = null): array
    {
        if (!$settleDate) {
            $settleDate = date('Y-m-d', strtotime('-1 day'));
        }

        $startTime = $settleDate . ' 00:00:00';
        $endTime = $settleDate . ' 23:59:59';

        // 查询当天已完成的订单（按商家分组）
        $orders = Order::where('status', 'in', [Order::STATUS_DELIVERED, Order::STATUS_COMPLETED])
            ->where('created_at', '>=', $startTime)
            ->where('created_at', '<=', $endTime)
            ->field('merchant_id, SUM(pay_amount) as total_amount, COUNT(*) as order_count')
            ->group('merchant_id')
            ->select();

        $results = [];

        foreach ($orders as $order) {
            $merchantId = $order->merchant_id;
            $totalAmount = $order->total_amount;
            $orderCount = $order->order_count;

            if ($totalAmount <= 0) {
                continue;
            }

            Db::startTrans();
            try {
                $merchant = Merchant::find($merchantId);
                if (!$merchant) {
                    continue;
                }

                // 检查是否已结算
                $existing = Settlement::where('merchant_id', $merchantId)
                    ->where('period_date', $settleDate)
                    ->find();

                if ($existing) {
                    continue;
                }

                // 计算手续费
                $feeRate = $merchant->fee_rate / 100;
                $feeAmount = $totalAmount * $feeRate;
                $settleAmount = $totalAmount - $feeAmount;

                // 创建结算记录
                $settlement = new Settlement();
                $settlement->merchant_id = $merchantId;
                $settlement->period_date = $settleDate;
                $settlement->total_amount = $totalAmount;
                $settlement->fee_amount = $feeAmount;
                $settlement->settle_amount = $settleAmount;
                $settlement->order_count = $orderCount;
                $settlement->status = Settlement::STATUS_COMPLETED;
                $settlement->save();

                // 增加商家余额
                $balanceBefore = $merchant->balance;
                $merchant->balance += $settleAmount;
                $merchant->save();

                // 记录资金流水
                FundFlow::record(
                    $merchantId,
                    FundFlow::TYPE_SETTLEMENT,
                    $settleAmount,
                    $balanceBefore,
                    $merchant->balance,
                    $settlement->id,
                    'settlement',
                    "{$settleDate} 结算"
                );

                Db::commit();

                $results[] = [
                    'merchant_id' => $merchantId,
                    'merchant_name' => $merchant->shop_name,
                    'total_amount' => $totalAmount,
                    'fee_amount' => $feeAmount,
                    'settle_amount' => $settleAmount,
                    'order_count' => $orderCount,
                ];

            } catch (\Exception $e) {
                Db::rollback();
                // 记录错误日志
                Log::error("Settlement failed for merchant {$merchantId}: " . $e->getMessage());
            }
        }

        return $results;
    }

    /**
     * 手动结算指定商家
     *
     * @param int $merchantId 商家 ID
     * @param string $startDate 开始日期
     * @param string $endDate 结束日期
     * @return array 结算结果
     */
    public function manualSettle(int $merchantId, string $startDate, string $endDate): array
    {
        $merchant = Merchant::find($merchantId);
        if (!$merchant) {
            throw new \RuntimeException('商家不存在');
        }

        $startTime = $startDate . ' 00:00:00';
        $endTime = $endDate . ' 23:59:59';

        // 查询订单
        $orderStats = Order::where('merchant_id', $merchantId)
            ->where('status', 'in', [Order::STATUS_DELIVERED, Order::STATUS_COMPLETED])
            ->where('created_at', '>=', $startTime)
            ->where('created_at', '<=', $endTime)
            ->field('SUM(pay_amount) as total_amount, COUNT(*) as order_count')
            ->find();

        if (!$orderStats || $orderStats->total_amount <= 0) {
            return ['message' => '无待结算订单'];
        }

        $totalAmount = $orderStats->total_amount;
        $orderCount = $orderStats->order_count;

        Db::startTrans();
        try {
            // 计算手续费
            $feeRate = $merchant->fee_rate / 100;
            $feeAmount = $totalAmount * $feeRate;
            $settleAmount = $totalAmount - $feeAmount;

            // 创建结算记录
            $settlement = new Settlement();
            $settlement->merchant_id = $merchantId;
            $settlement->period_date = $endDate;
            $settlement->total_amount = $totalAmount;
            $settlement->fee_amount = $feeAmount;
            $settlement->settle_amount = $settleAmount;
            $settlement->order_count = $orderCount;
            $settlement->status = Settlement::STATUS_COMPLETED;
            $settlement->save();

            // 增加商家余额
            $balanceBefore = $merchant->balance;
            $merchant->balance += $settleAmount;
            $merchant->save();

            // 记录资金流水
            FundFlow::record(
                $merchantId,
                FundFlow::TYPE_SETTLEMENT,
                $settleAmount,
                $balanceBefore,
                $merchant->balance,
                $settlement->id,
                'settlement',
                "{$startDate} 至 {$endDate} 结算"
            );

            Db::commit();

            return [
                'merchant_id' => $merchantId,
                'merchant_name' => $merchant->shop_name,
                'total_amount' => $totalAmount,
                'fee_amount' => $feeAmount,
                'settle_amount' => $settleAmount,
                'order_count' => $orderCount,
            ];

        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }
}
