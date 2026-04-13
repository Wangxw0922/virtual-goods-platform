<?php

namespace app\api\controller;

use app\common\model\GoodsReview;
use app\common\model\Order;

/**
 * 商品评价控制器
 */
class ReviewController extends ApiController
{
    /**
     * 创建评价
     *
     * 参数：order_id, goods_id, rating(1-5), content, images(可选，JSON 数组)
     * 验证：
     *   1. 该订单属于当前登录用户
     *   2. 该订单尚未评价过（避免重复提交）
     */
    public function create()
    {
        $userId = $this->request->userId;
        if (!$userId) {
            return $this->error('请先登录', 401);
        }

        $orderId  = (int) $this->request->param('order_id', 0);
        $goodsId  = (int) $this->request->param('goods_id', 0);
        $rating   = (int) $this->request->param('rating', 0);
        $content  = trim($this->request->param('content', ''));
        $images   = $this->request->param('images', []);

        // 基础参数校验
        if (!$orderId || !$goodsId) {
            return $this->error('订单ID和商品ID不能为空');
        }

        if ($rating < 1 || $rating > 5) {
            return $this->error('评分必须在 1-5 之间');
        }

        if (!$content) {
            return $this->error('评价内容不能为空');
        }

        // 验证订单属于当前用户，且状态为已完成或已发货（可评价）
        $order = Order::where('id', $orderId)
            ->where('user_id', $userId)
            ->where('goods_id', $goodsId)
            ->find();

        if (!$order) {
            return $this->error('订单不存在或无权限评价');
        }

        if (!in_array($order->status, [Order::STATUS_DELIVERED, Order::STATUS_COMPLETED])) {
            return $this->error('该订单当前状态不允许评价');
        }

        // 验证是否已评价过（同一订单+同一商品只能评价一次）
        $exists = GoodsReview::where('order_id', $orderId)
            ->where('user_id', $userId)
            ->count();

        if ($exists > 0) {
            return $this->error('该订单已评价过，不能重复提交');
        }

        // 处理 images 字段：支持 JSON 字符串或数组
        if (is_string($images)) {
            $images = json_decode($images, true) ?: [];
        }
        if (!is_array($images)) {
            $images = [];
        }

        // 创建评价记录，status=0 待审核，status=1 已通过
        $review = new GoodsReview();
        $review->order_id   = $orderId;
        $review->goods_id   = $goodsId;
        $review->user_id    = $userId;
        $review->rating     = $rating;
        $review->content    = $content;
        $review->images     = $images;
        $review->status     = 0; // 默认待审核
        $review->created_at = date('Y-m-d H:i:s');
        $review->save();

        return $this->success(['id' => $review->id], '评价提交成功，等待审核');
    }

    /**
     * 我的评价列表（当前用户，分页，携带商品信息）
     */
    public function myReviews()
    {
        $userId = $this->request->userId;
        if (!$userId) {
            return $this->error('请先登录', 401);
        }

        $pageSize = (int) $this->request->param('page_size', 15);
        $pageSize = max(1, min(100, $pageSize));

        $reviews = GoodsReview::where('user_id', $userId)
            ->with(['goods'])
            ->order('id', 'desc')
            ->paginate($pageSize);

        return $this->paginate($reviews);
    }

    /**
     * 商品公开评价列表
     *
     * 参数：goods_id（必填），分页
     * 只返回 status=1（已审核通过）的评价
     */
    public function goodsReviews()
    {
        $goodsId  = (int) $this->request->param('goods_id', 0);
        $pageSize = (int) $this->request->param('page_size', 15);
        $pageSize = max(1, min(100, $pageSize));

        if (!$goodsId) {
            return $this->error('商品ID不能为空');
        }

        $reviews = GoodsReview::where('goods_id', $goodsId)
            ->where('status', 1)
            ->with(['user'])
            ->order('id', 'desc')
            ->paginate($pageSize);

        return $this->paginate($reviews);
    }
}
