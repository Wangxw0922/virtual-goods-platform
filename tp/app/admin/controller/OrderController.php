<?php

namespace app\admin\controller;

use app\common\model\Order;
use app\common\model\Merchant;
use app\common\model\FundFlow;
use app\common\service\CardService;
use think\App;
use think\facade\Db;

/**
 * 管理后台 - 订单管理控制器
 */
class OrderController extends \app\BaseController
{
    use \app\api\ApiResponse;

    protected $cardService;

    public function __construct(App $app, CardService $cardService)
    {
        parent::__construct($app);
        $this->cardService = $cardService;
    }

    /**
     * 全平台订单列表
     */
    public function index()
    {
        $keyword    = $this->request->param('keyword', '');
        $merchantId = $this->request->param('merchant_id', '');
        $status     = $this->request->param('status', '');
        $pageSize   = (int) $this->request->param('page_size', 10);

        $query = Order::with(['goods', 'merchant'])->order('id', 'desc');

        if ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('order_sn', 'like', '%' . $keyword . '%')
                  ->whereOr('buyer_email', 'like', '%' . $keyword . '%');
            });
        }

        if ($merchantId !== '') {
            $query->where('merchant_id', (int) $merchantId);
        }

        if ($status !== '') {
            $query->where('status', (int) $status);
        }

        $result = $query->paginate($pageSize);

        return $this->paginate($result);
    }

    /**
     * 订单详情
     */
    public function detail($id)
    {
        $order = Order::where('id', $id)
            ->with(['goods', 'merchant', 'orderCards.cardItem'])
            ->find();

        if (!$order) {
            return $this->error('订单不存在', 404);
        }

        return $this->success($order);
    }

    /**
     * 补单 - 对已支付未发货的自动发货订单重新触发发货
     */
    public function reDeliver($id)
    {
        $order = Order::find($id);
        if (!$order) {
            return $this->error('订单不存在');
        }

        if ($order->status != Order::STATUS_PAID) {
            return $this->error('只能对"已支付待发货"状态的订单执行补单');
        }

        try {
            $this->cardService->autoDeliver($order->id);
            return $this->success([], '补单成功，卡密已重新发出');
        } catch (\Exception $e) {
            return $this->error('补单失败：' . $e->getMessage());
        }
    }

    /**
     * 退款 - 关闭订单，若商家余额已增加则扣回
     */
    public function refund($id)
    {
        $remark = $this->request->param('remark', '管理员退款');

        $order = Order::find($id);
        if (!$order) {
            return $this->error('订单不存在');
        }

        if (!in_array($order->status, [
            Order::STATUS_PAID,
            Order::STATUS_DELIVERED,
            Order::STATUS_COMPLETED,
        ])) {
            return $this->error('该订单状态无法退款');
        }

        Db::startTrans();
        try {
            $order->status      = Order::STATUS_CLOSED;
            $order->refunded_at = date('Y-m-d H:i:s');
            $order->save();

            // 若订单已结算（商家余额已增加），则扣回
            $merchant = Merchant::find($order->merchant_id);
            if ($merchant && in_array($order->status, [Order::STATUS_DELIVERED, Order::STATUS_COMPLETED])) {
                $deduct = $order->merchant_amount ?? $order->pay_amount;
                if ($deduct > 0 && $merchant->balance >= $deduct) {
                    $balanceBefore   = $merchant->balance;
                    $merchant->balance = bcsub((string) $merchant->balance, (string) $deduct, 2);
                    $merchant->save();

                    FundFlow::record(
                        $merchant->id,
                        FundFlow::TYPE_REFUND,
                        -$deduct,
                        $balanceBefore,
                        $merchant->balance,
                        $order->id,
                        'order',
                        "订单 {$order->order_sn} 退款：{$remark}"
                    );
                }
            }

            Db::commit();
            return $this->success([], '退款成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error($e->getMessage());
        }
    }
}
