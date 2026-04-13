<?php

namespace app\common\service;

use app\common\model\Coupon;
use app\common\model\CouponUse;
use think\exception\ValidateException;

/**
 * 优惠券服务
 */
class CouponService
{
    /**
     * 创建优惠券
     *
     * @param int $merchantId 商家 ID
     * @param array $data 优惠券数据
     * @return Coupon
     */
    public function create(int $merchantId, array $data): Coupon
    {
        // 生成优惠码
        $code = $this->generateCode();

        $coupon = new Coupon();
        $coupon->merchant_id = $merchantId;
        $coupon->code = $code;
        $coupon->type = $data['type'];
        $coupon->scope = $data['scope'] ?? Coupon::SCOPE_ALL;
        $coupon->value = $data['value'];
        $coupon->min_amount = $data['min_amount'] ?? 0;
        $coupon->total_count = $data['total_count'] ?? 1;
        $coupon->goods_ids = $data['goods_ids'] ?? null;
        $coupon->start_at = $data['start_at'];
        $coupon->end_at = $data['end_at'];
        $coupon->status = Coupon::STATUS_ACTIVE;
        $coupon->save();

        return $coupon;
    }

    /**
     * 批量生成优惠券
     *
     * @param int $merchantId 商家 ID
     * @param array $data 优惠券数据
     * @param int $count 生成数量
     * @return array
     */
    public function batchCreate(int $merchantId, array $data, int $count): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = $this->generateCode();
        }

        $coupons = [];
        foreach ($codes as $code) {
            $coupon = new Coupon();
            $coupon->merchant_id = $merchantId;
            $coupon->code = $code;
            $coupon->type = $data['type'];
            $coupon->value = $data['value'];
            $coupon->min_amount = $data['min_amount'] ?? 0;
            $coupon->total_count = $data['total_count'] ?? 1;
            $coupon->goods_ids = $data['goods_ids'] ?? null;
            $coupon->start_at = $data['start_at'];
            $coupon->end_at = $data['end_at'];
            $coupon->status = Coupon::STATUS_ACTIVE;
            $coupon->save();
            $coupons[] = $coupon;
        }

        return $coupons;
    }

    /**
     * 生成优惠码
     *
     * @return string
     */
    protected function generateCode(): string
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }

        // 插入连字符
        return substr($code, 0, 4) . '-' . substr($code, 4, 4);
    }

    /**
     * 使用优惠券
     *
     * @param string $code 优惠码
     * @param float $amount 订单金额
     * @param int|null $userId 用户 ID
     * @param string $buyerEmail 买家邮箱
     * @param int $goodsId 商品 ID
     * @param int $merchantId 商家 ID
     * @param int $orderId 订单 ID
     * @return array 优惠信息
     */
    public function useCoupon(
        string $code,
        float $amount,
        ?int $userId,
        string $buyerEmail,
        int $goodsId,
        int $merchantId,
        int $orderId
    ): array {
        // 获取优惠券
        $coupon = Coupon::getAvailable($code, $merchantId);
        if (!$coupon) {
            throw new ValidateException('优惠券无效或已过期');
        }

        // 检查是否还可以使用
        if (!$coupon->canUse()) {
            throw new ValidateException('优惠券已用完或已过期');
        }

        // 检查是否适用该商品
        if ($coupon->goods_ids) {
            if (!in_array($goodsId, $coupon->goods_ids)) {
                throw new ValidateException('优惠券不适用于该商品');
            }
        }

        // 检查用户/邮箱使用次数
        if (!$userId) {
            // 游客 - 检查邮箱
            $existingUse = CouponUse::where('coupon_id', $coupon->id)
                ->where('buyer_email', $buyerEmail)
                ->find();
            if ($existingUse) {
                throw new ValidateException('该优惠券您已使用过');
            }
        } else {
            // 注册用户 - 检查用户
            $existingUse = CouponUse::where('coupon_id', $coupon->id)
                ->where('user_id', $userId)
                ->find();
            if ($existingUse) {
                throw new ValidateException('该优惠券您已使用过');
            }
        }

        // 计算优惠金额
        $discountAmount = $coupon->calculateDiscount($amount);
        if ($discountAmount <= 0) {
            throw new ValidateException('不满足优惠券使用条件');
        }

        // 记录使用
        $couponUse = new CouponUse();
        $couponUse->coupon_id = $coupon->id;
        $couponUse->order_id = $orderId;
        $couponUse->user_id = $userId;
        $couponUse->buyer_email = $buyerEmail;
        $couponUse->discount_amount = $discountAmount;
        $couponUse->save();

        // 增加使用次数
        $coupon->incrementUsed();

        return [
            'coupon_id' => $coupon->id,
            'discount_amount' => $discountAmount,
        ];
    }

    /**
     * 获取商家优惠券列表
     *
     * @param int $merchantId 商家 ID
     * @return array
     */
    public function getMerchantCoupons(int $merchantId): array
    {
        return Coupon::where(function ($q) use ($merchantId) {
                $q->where('merchant_id', $merchantId)->whereOr('merchant_id', 0);
            })
            ->order('id', 'desc')
            ->select()
            ->toArray();
    }

    /**
     * 停用优惠券
     *
     * @param int $couponId 优惠券 ID
     * @return bool
     */
    public function disable(int $couponId): bool
    {
        $coupon = Coupon::find($couponId);
        if (!$coupon) {
            return false;
        }

        $coupon->status = Coupon::STATUS_DISABLED;
        return $coupon->save();
    }

    /**
     * 获取优惠券详情
     *
     * @param string $code 优惠码
     * @param int $merchantId 商家 ID
     * @return array|null
     */
    public function getCouponDetail(string $code, ?int $merchantId = null): ?array
    {
        $query = Coupon::where('code', $code);
        if ($merchantId !== null) {
            $query->where(function ($q) use ($merchantId) {
                $q->where('merchant_id', $merchantId)->whereOr('merchant_id', 0);
            });
        }

        $coupon = $query->find();
        return $coupon ? $coupon->toArray() : null;
    }
}
