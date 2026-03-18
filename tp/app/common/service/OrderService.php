<?php

namespace app\common\service;

use app\common\model\Order;
use app\common\model\OrderCard;
use app\common\model\Goods;
use app\common\model\CardItem;
use app\common\model\Coupon;
use app\common\model\CouponUse;
use app\common\model\Merchant;
use think\facade\Db;
use think\exception\ValidateException;

/**
 * 订单服务
 */
class OrderService
{
    /**
     * 创建订单
     *
     * @param array $data 订单数据
     * @param int|null $userId 用户 ID
     * @return array 订单信息
     * @throws ValidateException
     */
    public function create(array $data, ?int $userId = null): array
    {
        $goodsId = $data['goods_id'] ?? 0;
        $quantity = $data['quantity'] ?? 1;
        $buyerEmail = $data['buyer_email'] ?? '';
        $buyerPhone = $data['buyer_phone'] ?? null;
        $couponCode = $data['coupon_code'] ?? null;
        $remark = $data['remark'] ?? '';

        // 校验商品
        $goods = Goods::find($goodsId);
        if (!$goods) {
            throw new ValidateException('商品不存在');
        }

        if ($goods->status != Goods::STATUS_ON_SALE) {
            throw new ValidateException('商品已下架或审核未通过');
        }

        // 检查起购数量
        if ($quantity < $goods->min_buy_qty) {
            throw new ValidateException("该商品最少购买 {$goods->min_buy_qty} 件");
        }

        // 检查每人限购（按 IP）
        if ($goods->limit_buy_qty > 0) {
            $buyerIp = request()->ip();
            $boughtCount = \app\common\model\Order::where('goods_id', $goodsId)
                ->where('buyer_ip', $buyerIp)
                ->whereIn('status', [
                    \app\common\model\Order::STATUS_PAID,
                    \app\common\model\Order::STATUS_DELIVERED,
                    \app\common\model\Order::STATUS_COMPLETED,
                ])
                ->sum('quantity');
            if (($boughtCount + $quantity) > $goods->limit_buy_qty) {
                $remaining = max(0, $goods->limit_buy_qty - $boughtCount);
                throw new ValidateException("每人限购 {$goods->limit_buy_qty} 件，您还可购买 {$remaining} 件");
            }
        }

        // 校验库存
        if ($goods->type == Goods::TYPE_ONE_TIME) {
            $stock = CardItem::getUnsoldCount($goodsId);
            if ($stock < $quantity) {
                throw new ValidateException('库存不足');
            }
        }

        // 计算价格
        $unitPrice = $goods->price;
        $totalAmount = $unitPrice * $quantity;

        // 处理优惠券
        $couponDiscount = 0;
        $couponId = null;
        if ($couponCode) {
            $coupon = Coupon::getAvailable($couponCode, $goods->merchant_id);
            if (!$coupon) {
                throw new ValidateException('优惠券无效或已过期');
            }

            // 检查优惠券是否适用该商品
            if ($coupon->goods_ids) {
                if (!in_array($goodsId, $coupon->goods_ids)) {
                    throw new ValidateException('优惠券不适用于该商品');
                }
            }

            // 检查使用次数限制（按邮箱）
            if (!$userId) {
                $existingUse = CouponUse::where('coupon_id', $coupon->id)
                    ->where('buyer_email', $buyerEmail)
                    ->find();
                if ($existingUse) {
                    throw new ValidateException('该优惠券您已使用过');
                }
            }

            // 检查商品是否禁用优惠券
            if ($goods->coupon_disabled) {
                throw new ValidateException('该商品不支持使用优惠券');
            }

            $couponDiscount = $coupon->calculateDiscount($totalAmount);
            $couponId = $coupon->id;
        }

        // 实付金额
        $payAmount = max(0.01, $totalAmount - $couponDiscount);

        // 买家承担手续费：平台费率从 settings 表读取，默认 0
        if ($goods->fee_bear == \app\common\model\Goods::FEE_BEAR_BUYER) {
            $feeRate = (float)\app\common\model\Setting::getValue('payment.default_rate', 0);
            if ($feeRate > 0) {
                $payAmount = round($payAmount * (1 + $feeRate / 100), 2);
            }
        }

        // 生成订单号
        $orderSn = Order::generateOrderSn();

        // 创建订单
        Db::startTrans();
        try {
            $order = new Order();
            $order->order_sn = $orderSn;
            $order->merchant_id = $goods->merchant_id;
            $order->goods_id = $goodsId;
            $order->user_id = $userId;
            $order->buyer_email = $buyerEmail;
            $order->buyer_phone = $buyerPhone;
            $order->quantity = $quantity;
            $order->unit_price = $unitPrice;
            $order->total_amount = $totalAmount;
            $order->pay_amount = $payAmount;
            $order->coupon_id = $couponId;
            $order->coupon_discount = $couponDiscount;
            $order->deliver_type = $goods->delivery_type;
            $order->status = Order::STATUS_PENDING;
            $order->remark = $remark;
            $order->buyer_ip = request()->ip();

            // 拍下时减库存（stock_deduct_type=2）：下单即锁定库存，事务内执行
            if ($goods->type == \app\common\model\Goods::TYPE_ONE_TIME
                && $goods->stock_deduct_type == \app\common\model\Goods::STOCK_DEDUCT_ON_ORDER) {
                \app\common\model\Goods::where('id', $goodsId)->dec('stock', $quantity)->update();
            }

            $order->save();

            Db::commit();

            return [
                'order_id' => $order->id,
                'order_sn' => $order->order_sn,
                'pay_amount' => $payAmount,
                'goods_name' => $goods->name,
                'goods_image' => $goods->cover_image,
            ];

        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 取消订单
     *
     * @param int $orderId 订单 ID
     * @param int $userId 用户 ID
     * @return bool
     */
    public function cancel(int $orderId, ?int $userId = null): bool
    {
        $order = Order::find($orderId);
        if (!$order) {
            throw new ValidateException('订单不存在');
        }

        if ($userId && $order->user_id != $userId) {
            throw new ValidateException('无权操作该订单');
        }

        if (!$order->canCancel()) {
            throw new ValidateException('该订单无法取消');
        }

        Db::startTrans();
        try {
            // 如果是"拍下减库存"模式，取消时需归还库存
            $goodsForRollback = \app\common\model\Goods::find($order->goods_id);
            if ($goodsForRollback
                && $goodsForRollback->type == \app\common\model\Goods::TYPE_ONE_TIME
                && $goodsForRollback->stock_deduct_type == \app\common\model\Goods::STOCK_DEDUCT_ON_ORDER
                && $order->status == Order::STATUS_PENDING) {
                \app\common\model\Goods::where('id', $order->goods_id)->inc('stock', $order->quantity)->update();
            }

            $order->status = Order::STATUS_CLOSED;
            $order->closed_at = date('Y-m-d H:i:s');
            $order->save();

            Db::commit();
            return true;

        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 关闭超时订单
     *
     * @param int $timeoutMinutes 超时时间（分钟）
     * @return int 关闭的订单数量
     */
    public function closeTimeoutOrders(int $timeoutMinutes = 30): int
    {
        $timeoutTime = date('Y-m-d H:i:s', strtotime("-{$timeoutMinutes} minutes"));

        $orders = Order::where('status', Order::STATUS_PENDING)
            ->where('created_at', '<', $timeoutTime)
            ->select();

        $count = 0;
        foreach ($orders as $order) {
            Db::startTrans();
            try {
                // 如果是"拍下减库存"模式，超时关闭需归还库存
                $goodsForRollback = \app\common\model\Goods::find($order->goods_id);
                if ($goodsForRollback
                    && $goodsForRollback->type == \app\common\model\Goods::TYPE_ONE_TIME
                    && $goodsForRollback->stock_deduct_type == \app\common\model\Goods::STOCK_DEDUCT_ON_ORDER) {
                    \app\common\model\Goods::where('id', $order->goods_id)->inc('stock', $order->quantity)->update();
                }

                $order->status = Order::STATUS_CLOSED;
                $order->closed_at = date('Y-m-d H:i:s');
                $order->save();
                $count++;

                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
            }
        }

        return $count;
    }

    /**
     * 自动确认收货
     *
     * @param int $days 发货后多少天自动确认
     * @return int 确认的订单数量
     */
    public function autoConfirmOrders(int $days = 7): int
    {
        $confirmTime = date('Y-m-d H:i:s', strtotime("-{$days} days"));

        $orders = Order::where('status', Order::STATUS_DELIVERED)
            ->where('delivered_at', '<', $confirmTime)
            ->select();

        $count = 0;
        foreach ($orders as $order) {
            Db::startTrans();
            try {
                $order->status = Order::STATUS_COMPLETED;
                $order->save();
                $count++;

                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
            }
        }

        return $count;
    }

    /**
     * 根据订单号获取订单详情
     *
     * @param string $orderSn 订单号
     * @return array|null
     */
    public function getOrderBySn(string $orderSn): ?array
    {
        $order = Order::where('order_sn', $orderSn)
            ->with(['goods', 'merchant', 'orderCards.cardItem', 'user'])
            ->find();

        if (!$order) {
            return null;
        }

        return $order->toArray();
    }

    /**
     * 根据邮箱获取订单列表
     *
     * @param string $email 邮箱
     * @param int $limit 数量限制
     * @return array
     */
    public function getOrdersByEmail(string $email, int $limit = 20): array
    {
        $orders = Order::where('buyer_email', $email)
            ->with(['goods', 'merchant'])
            ->order('id', 'desc')
            ->limit($limit)
            ->select();

        return $orders->toArray();
    }
}
