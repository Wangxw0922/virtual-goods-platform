<?php

namespace app\api\controller;

use app\common\model\AfterSale;
use app\common\model\AfterSaleMessage;
use app\common\model\Order;
use app\common\model\Merchant;
use app\common\service\AfterSaleService;
use think\App;

/**
 * 售后/投诉控制器（商家视角 + 用户视角）
 */
class AfterSaleController extends ApiController
{
    protected $afterSaleService;

    public function __construct(App $app, AfterSaleService $afterSaleService)
    {
        parent::__construct($app);
        $this->afterSaleService = $afterSaleService;
    }

    /**
     * 发起售后申请（用户）
     */
    public function create()
    {
        $userId = $this->request->userId;
        if (!$userId) {
            return $this->error('请先登录', 401);
        }

        $orderId = $this->request->param('order_id', 0);
        $type = $this->request->param('type', 0);
        $reason = $this->request->param('reason', '');
        $images = $this->request->param('images', []);

        if (!$orderId) {
            return $this->error('请选择订单');
        }

        if (!in_array($type, [AfterSale::TYPE_REFUND, AfterSale::TYPE_EXCHANGE, AfterSale::TYPE_COMPLAINT])) {
            return $this->error('请选择售后类型');
        }

        if (!$reason) {
            return $this->error('请填写原因');
        }

        // 验证订单属于该用户
        $order = Order::where('id', $orderId)->find();
        if (!$order) {
            return $this->error('订单不存在');
        }

        if ($order->user_id && $order->user_id != $userId) {
            return $this->error('无权操作该订单');
        }

        try {
            $afterSale = $this->afterSaleService->create($orderId, $userId, [
                'type' => $type,
                'reason' => $reason,
                'images' => $images,
            ]);

            return $this->success($afterSale, '售后申请已提交');

        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 售后列表（商家视角）
     */
    public function merchantList()
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $status = $this->request->param('status', '');
        $pageSize = $this->request->param('page_size', 10);

        $query = AfterSale::where('merchant_id', $merchant->id)
            ->with(['order']);

        if ($status !== '') {
            $query->where('status', $status);
        }

        $list = $query->order('id', 'desc')->paginate($pageSize);

        return $this->paginate($list);
    }

    /**
     * 售后详情
     */
    public function detail($id)
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $afterSale = AfterSale::where('id', $id)
            ->where('merchant_id', $merchant->id)
            ->with(['order'])
            ->find();

        if (!$afterSale) {
            return $this->error('售后记录不存在');
        }

        return $this->success($afterSale);
    }

    /**
     * 商家回复售后
     */
    public function reply($id)
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $reply = $this->request->param('reply', '');
        if (!$reply) {
            return $this->error('请填写回复内容');
        }

        $afterSale = AfterSale::where('id', $id)
            ->where('merchant_id', $merchant->id)
            ->find();

        if (!$afterSale) {
            return $this->error('售后记录不存在');
        }

        try {
            $this->afterSaleService->merchantReply($id, $reply);
            return $this->success([], '回复成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 关闭售后（商家关闭）
     */
    public function close($id)
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $afterSale = AfterSale::where('id', $id)
            ->where('merchant_id', $merchant->id)
            ->find();

        if (!$afterSale) {
            return $this->error('售后记录不存在');
        }

        if (!in_array($afterSale->status, [AfterSale::STATUS_PENDING, AfterSale::STATUS_MERCHANT_HANDLING])) {
            return $this->error('该售后申请无法关闭');
        }

        $afterSale->status = AfterSale::STATUS_REJECTED;
        $afterSale->save();

        return $this->success([], '已关闭');
    }

    /**
     * 获取协商消息记录
     */
    public function messages($id)
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();

        // 允许买家或商家查看
        $afterSale = AfterSale::where('id', $id)->find();
        if (!$afterSale) return $this->error('售后记录不存在');

        if ($merchant) {
            if ($afterSale->merchant_id != $merchant->id) return $this->error('无权查看');
        } else {
            if ($afterSale->user_id != $userId) return $this->error('无权查看');
        }

        $messages = AfterSaleMessage::where('after_sale_id', $id)
            ->order('id', 'asc')
            ->select();

        return $this->success($messages);
    }

    /**
     * 发送协商消息
     */
    public function sendMessage($id)
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();

        $afterSale = AfterSale::where('id', $id)->find();
        if (!$afterSale) return $this->error('售后记录不存在');

        if (in_array($afterSale->status, [AfterSale::STATUS_COMPLETED, AfterSale::STATUS_REJECTED])) {
            return $this->error('该售后已结束，无法继续协商');
        }

        $content = $this->request->param('content', '');
        $images  = $this->request->param('images', []);
        if (!$content) return $this->error('请输入消息内容');

        $senderType = $merchant ? AfterSaleMessage::SENDER_MERCHANT : AfterSaleMessage::SENDER_BUYER;

        $msg = new AfterSaleMessage();
        $msg->after_sale_id = $id;
        $msg->sender_type   = $senderType;
        $msg->sender_id     = $userId;
        $msg->content       = $content;
        $msg->images        = $images ?: null;
        $msg->created_at    = date('Y-m-d H:i:s');
        $msg->save();

        // 更新售后状态
        if ($afterSale->status == AfterSale::STATUS_PENDING && $senderType == AfterSaleMessage::SENDER_MERCHANT) {
            $afterSale->status = AfterSale::STATUS_MERCHANT_HANDLING;
            $afterSale->save();
        }

        return $this->success($msg, '发送成功');
    }

    /**
     * 用户取消售后申请
     */
    public function cancel($id)
    {
        $userId = $this->request->userId;
        if (!$userId) {
            return $this->error('请先登录', 401);
        }

        try {
            $this->afterSaleService->cancel($id, $userId);
            return $this->success([], '已取消');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
