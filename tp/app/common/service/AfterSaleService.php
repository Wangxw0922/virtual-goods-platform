<?php

namespace app\common\service;

use app\common\model\AfterSale;
use app\common\model\Order;
use app\common\model\Merchant;
use app\common\model\FundFlow;
use think\facade\Db;
use think\exception\ValidateException;

/**
 * 售后服务 - 投诉、退款、换货
 */
class AfterSaleService
{
    /**
     * 发起售后申请
     *
     * @param int $orderId 订单 ID
     * @param int|null $userId 用户 ID
     * @param array $data 申请数据
     * @return AfterSale
     */
    public function create(int $orderId, ?int $userId, array $data): AfterSale
    {
        $order = Order::find($orderId);
        if (!$order) {
            throw new ValidateException('订单不存在');
        }

        // 检查是否可以发起售后
        if (!$order->canAfterSale()) {
            throw new ValidateException('该订单无法发起售后申请');
        }

        // 检查是否已有售后申请
        $existing = AfterSale::where('order_id', $orderId)->find();
        if ($existing) {
            throw new ValidateException('该订单已有售后申请');
        }

        Db::startTrans();
        try {
            $afterSale = new AfterSale();
            $afterSale->order_id = $orderId;
            $afterSale->merchant_id = $order->merchant_id;
            $afterSale->user_id = $userId;
            $afterSale->buyer_email = $order->buyer_email;
            $afterSale->type = $data['type'];
            $afterSale->reason = $data['reason'];
            $afterSale->images = $data['images'] ?? null;
            $afterSale->status = AfterSale::STATUS_PENDING;
            $afterSale->save();

            // 如果是投诉，冻结商家对应金额
            if ($data['type'] == AfterSale::TYPE_COMPLAINT) {
                $order->status = Order::STATUS_DISPUTING;
                $order->save();
            }

            Db::commit();
            return $afterSale;

        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 商家回复售后
     *
     * @param int $afterSaleId 售后 ID
     * @param string $reply 回复内容
     * @return bool
     */
    public function merchantReply(int $afterSaleId, string $reply): bool
    {
        $afterSale = AfterSale::find($afterSaleId);
        if (!$afterSale) {
            throw new ValidateException('售后记录不存在');
        }

        if ($afterSale->status != AfterSale::STATUS_PENDING) {
            throw new ValidateException('该申请不在待处理状态');
        }

        $afterSale->merchant_reply = $reply;
        $afterSale->status = AfterSale::STATUS_MERCHANT_HANDLING;
        return $afterSale->save();
    }

    /**
     * 管理员仲裁
     *
     * @param int $afterSaleId 售后 ID
     * @param bool $supportBuyer 是否支持买家
     * @param string $remark 仲裁说明
     * @param int $adminId 管理员 ID
     * @return bool
     */
    public function arbitrate(int $afterSaleId, bool $supportBuyer, string $remark, int $adminId): bool
    {
        $afterSale = AfterSale::find($afterSaleId);
        if (!$afterSale) {
            throw new ValidateException('售后记录不存在');
        }

        $order = Order::find($afterSale->order_id);
        if (!$order) {
            throw new ValidateException('订单不存在');
        }

        $merchant = Merchant::find($order->merchant_id);
        if (!$merchant) {
            throw new ValidateException('商家不存在');
        }

        Db::startTrans();
        try {
            if ($supportBuyer) {
                // 支持买家 - 退款
                $this->processRefund($order, $merchant);

                $afterSale->status = AfterSale::STATUS_COMPLETED;
                $order->status = Order::STATUS_CLOSED;
            } else {
                // 支持商家 - 驳回
                $afterSale->status = AfterSale::STATUS_REJECTED;

                if ($order->status == Order::STATUS_DISPUTING) {
                    $order->status = Order::STATUS_COMPLETED;
                }
            }

            $afterSale->admin_remark = $remark;
            $afterSale->arbitrated_by = $adminId;
            $afterSale->save();
            $order->save();

            Db::commit();
            return true;

        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 处理退款
     *
     * @param Order $order 订单
     * @param Merchant $merchant 商家
     */
    protected function processRefund(Order $order, Merchant $merchant): void
    {
        // 如果是已结算订单，扣除商家余额
        if ($order->status == Order::STATUS_COMPLETED) {
            $refundAmount = $order->pay_amount;

            if ($merchant->balance >= $refundAmount) {
                $balanceBefore = $merchant->balance;
                $merchant->balance -= $refundAmount;
                $merchant->save();

                // 记录资金流水
                FundFlow::record(
                    $merchant->id,
                    FundFlow::TYPE_REFUND,
                    -$refundAmount,
                    $balanceBefore,
                    $merchant->balance,
                    $order->id,
                    'order',
                    "订单 {$order->order_sn} 退款"
                );
            } else {
                // 余额不足，冻结
                $merchant->frozen_balance += $refundAmount;
                $merchant->save();
            }
        }
    }

    /**
     * 取消售后申请
     *
     * @param int $afterSaleId 售后 ID
     * @param int $userId 用户 ID
     * @return bool
     */
    public function cancel(int $afterSaleId, int $userId): bool
    {
        $afterSale = AfterSale::find($afterSaleId);
        if (!$afterSale) {
            throw new ValidateException('售后记录不存在');
        }

        if ($afterSale->user_id != $userId) {
            throw new ValidateException('无权操作该申请');
        }

        if ($afterSale->status != AfterSale::STATUS_PENDING) {
            throw new ValidateException('该申请无法取消');
        }

        // 恢复订单状态
        $order = Order::find($afterSale->order_id);
        if ($order->status == Order::STATUS_DISPUTING) {
            $order->status = Order::STATUS_DELIVERED;
            $order->save();
        }

        $afterSale->status = AfterSale::STATUS_REJECTED;
        return $afterSale->save();
    }

    /**
     * 获取售后列表
     *
     * @param array $where 查询条件
     * @return array
     */
    public function getList(array $where = []): array
    {
        $query = AfterSale::where($where)
            ->with(['order', 'merchant', 'user', 'arbitrator'])
            ->order('id', 'desc');

        return $query->select()->toArray();
    }

    /**
     * 获取售后详情
     *
     * @param int $afterSaleId 售后 ID
     * @return array|null
     */
    public function getDetail(int $afterSaleId): ?array
    {
        $afterSale = AfterSale::where('id', $afterSaleId)
            ->with(['order.goods', 'merchant', 'user', 'arbitrator'])
            ->find();

        return $afterSale ? $afterSale->toArray() : null;
    }
}
