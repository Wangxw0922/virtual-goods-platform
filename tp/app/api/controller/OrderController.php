<?php

namespace app\api\controller;

use app\common\model\Order;
use app\common\model\OrderCard;
use app\common\service\OrderService;
use app\api\middleware\JwtAuth;
use think\App;

/**
 * 订单控制器
 */
class OrderController extends ApiController
{
    protected $orderService;

    public function __construct(App $app, OrderService $orderService)
    {
        parent::__construct($app);
        $this->orderService = $orderService;
    }

    /**
     * 创建订单
     */
    public function create()
    {
        $goodsId = $this->request->param('goods_id', 0);
        $quantity = $this->request->param('quantity', 1);
        $buyerEmail = $this->request->param('buyer_email', '');
        $buyerPhone = $this->request->param('buyer_phone', '');
        $couponCode = $this->request->param('coupon_code', '');
        $remark = $this->request->param('remark', '');

        if (!$goodsId) {
            return $this->error('请选择商品');
        }

        if ($quantity < 1) {
            return $this->error('购买数量至少为 1');
        }

        // 获取用户 ID（如果已登录）
        $userId = $this->request->userId ?? null;

        // 游客必须提供邮箱
        if (!$userId && !$buyerEmail) {
            return $this->error('请输入邮箱以便接收卡密');
        }

        try {
            $result = $this->orderService->create([
                'goods_id' => $goodsId,
                'quantity' => $quantity,
                'buyer_email' => $buyerEmail,
                'buyer_phone' => $buyerPhone,
                'coupon_code' => $couponCode,
                'remark' => $remark,
            ], $userId);

            return $this->success($result, '订单创建成功');

        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 订单详情
     */
    public function detail($id)
    {
        $userId = $this->request->userId ?? null;

        $order = Order::where('id', $id)
            ->with(['goods', 'merchant', 'orderCards.cardItem', 'user'])
            ->find();

        if (!$order) {
            return $this->error('订单不存在');
        }

        // 权限检查：只能查看自己的订单
        if ($userId && $order->user_id != $userId) {
            return $this->error('无权查看该订单');
        }

        return $this->success($order);
    }

    /**
     * 根据订单号查询
     */
    public function queryBySn()
    {
        $orderSn = $this->request->param('order_sn', '');
        $email = $this->request->param('email', '');

        if (!$orderSn) {
            return $this->error('请输入订单号');
        }

        $order = Order::where('order_sn', $orderSn)
            ->where('buyer_email', $email)
            ->with(['goods', 'merchant', 'orderCards.cardItem'])
            ->find();

        if (!$order) {
            return $this->error('订单不存在或邮箱不匹配');
        }

        return $this->success($order);
    }

    /**
     * 我的订单列表
     */
    public function myOrders()
    {
        $userId = $this->request->userId;
        if (!$userId) {
            return $this->error('请先登录', 401);
        }

        $status = $this->request->param('status', '');
        $pageSize = $this->request->param('page_size', 20);

        $query = Order::where('user_id', $userId);

        if ($status !== '') {
            $query->where('status', $status);
        }

        $orders = $query->with(['goods', 'merchant'])
            ->order('id', 'desc')
            ->paginate($pageSize);

        return $this->paginate($orders);
    }

    /**
     * 取消订单
     */
    public function cancel($id)
    {
        $userId = $this->request->userId;

        try {
            $this->orderService->cancel($id, $userId);
            return $this->success([], '订单已取消');

        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 游客订单查询（凭邮箱）
     */
    public function queryByEmail()
    {
        $email = $this->request->param('email', '');

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->error('请输入有效的邮箱地址');
        }

        // TODO: 添加滑块验证码验证

        $orders = Order::where('buyer_email', $email)
            ->with(['goods', 'merchant'])
            ->order('id', 'desc')
            ->limit(20)
            ->select();

        return $this->success($orders);
    }
}
