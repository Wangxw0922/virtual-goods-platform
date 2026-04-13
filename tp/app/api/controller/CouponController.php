<?php

namespace app\api\controller;

use app\common\model\Coupon;
use app\common\model\Merchant;

/**
 * 优惠券控制器（商家端）
 */
class CouponController extends ApiController
{
    /**
     * 优惠券列表
     */
    public function index()
    {
        $userId = $this->request->userId;

        $merchant = Merchant::where('user_id', $userId)->find();
        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $code     = $this->request->param('code', '');
        $status   = $this->request->param('status', '');
        $pageSize = $this->request->param('page_size', 10);

        $query = Coupon::where('merchant_id', $merchant->id);

        if ($code !== '') {
            $query->where('code', 'like', '%' . $code . '%');
        }

        if ($status !== '') {
            $query->where('status', (int)$status);
        }

        $coupons = $query->order('id', 'desc')->paginate($pageSize);

        return $this->paginate($coupons);
    }

    /**
     * 创建优惠券
     */
    public function create()
    {
        $userId = $this->request->userId;

        $merchant = Merchant::where('user_id', $userId)->find();
        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $type       = (int)$this->request->param('type', 0);
        $scope      = (int)$this->request->param('scope', Coupon::SCOPE_ALL);
        $value      = (float)$this->request->param('value', 0);
        $minAmount  = (float)$this->request->param('min_amount', 0);
        $totalCount = (int)$this->request->param('total_count', 0);
        $goodsIds   = $this->request->param('goods_ids', '');
        $startAt    = $this->request->param('start_at', '');
        $endAt      = $this->request->param('end_at', '');

        // 验证 type
        if (!in_array($type, [Coupon::TYPE_FIXED_DISCOUNT, Coupon::TYPE_PERCENTAGE, Coupon::TYPE_FIXED_AMOUNT])) {
            return $this->error('优惠券类型不合法，仅支持 1(满减)、2(折扣)、3(固定减免)');
        }

        // 验证 value
        if ($value <= 0) {
            return $this->error('优惠券面值必须大于 0');
        }

        // 验证日期
        if (!$startAt || !$endAt) {
            return $this->error('请填写有效期开始和结束时间');
        }

        if (strtotime($endAt) <= strtotime($startAt)) {
            return $this->error('结束时间必须晚于开始时间');
        }

        // 生成唯一 code
        do {
            $code = strtoupper(substr(md5(uniqid()), 0, 12));
        } while (Coupon::checkCodeExists($code));

        // 处理 goods_ids
        $goodsIdsArr = [];
        if ($goodsIds !== '') {
            if (is_string($goodsIds)) {
                $decoded = json_decode($goodsIds, true);
                $goodsIdsArr = is_array($decoded) ? $decoded : [];
            } elseif (is_array($goodsIds)) {
                $goodsIdsArr = $goodsIds;
            }
        }

        $coupon = new Coupon();
        $coupon->merchant_id  = $merchant->id;
        $coupon->code         = $code;
        $coupon->type         = $type;
        $coupon->scope        = in_array($scope, [Coupon::SCOPE_ALL, Coupon::SCOPE_GOODS]) ? $scope : Coupon::SCOPE_ALL;
        $coupon->value        = $value;
        $coupon->min_amount   = $minAmount;
        $coupon->total_count  = $totalCount;
        $coupon->used_count   = 0;
        $coupon->goods_ids    = $goodsIdsArr;
        $coupon->status       = Coupon::STATUS_ACTIVE;
        $coupon->start_at     = $startAt;
        $coupon->end_at       = $endAt;
        $coupon->created_at   = date('Y-m-d H:i:s');
        $coupon->save();

        return $this->success($coupon, '创建成功');
    }

    /**
     * 切换优惠券状态（0/1）
     */
    public function toggleStatus($id)
    {
        $userId = $this->request->userId;

        $merchant = Merchant::where('user_id', $userId)->find();
        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $coupon = Coupon::where('id', $id)
            ->where('merchant_id', $merchant->id)
            ->find();

        if (!$coupon) {
            return $this->error('优惠券不存在或无权操作');
        }

        $coupon->status = ($coupon->status == Coupon::STATUS_ACTIVE)
            ? Coupon::STATUS_DISABLED
            : Coupon::STATUS_ACTIVE;
        $coupon->save();

        $msg = $coupon->status == Coupon::STATUS_ACTIVE ? '已启用' : '已停用';

        return $this->success(['status' => $coupon->status], $msg);
    }

    /**
     * 删除优惠券
     */
    public function delete($id)
    {
        $userId = $this->request->userId;

        $merchant = Merchant::where('user_id', $userId)->find();
        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $coupon = Coupon::where('id', $id)
            ->where('merchant_id', $merchant->id)
            ->find();

        if (!$coupon) {
            return $this->error('优惠券不存在或无权操作');
        }

        // 已使用过的只能停用，不能删除
        if ($coupon->used_count > 0) {
            return $this->error('该优惠券已被使用，无法删除，仅可停用');
        }

        $coupon->delete();

        return $this->success([], '删除成功');
    }

    /**
     * 优惠券详情
     */
    public function detail($id)
    {
        $userId = $this->request->userId;

        $merchant = Merchant::where('user_id', $userId)->find();
        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $coupon = Coupon::where('id', $id)
            ->where('merchant_id', $merchant->id)
            ->find();

        if (!$coupon) {
            return $this->error('优惠券不存在或无权操作');
        }

        return $this->success($coupon);
    }
}
