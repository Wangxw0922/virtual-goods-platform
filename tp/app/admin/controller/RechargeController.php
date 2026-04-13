<?php

namespace app\admin\controller;

use app\BaseController;
use app\api\ApiResponse;
use app\common\model\RechargeOrder;

/**
 * 管理后台 - 充值记录控制器（只读）
 */
class RechargeController extends BaseController
{
    use ApiResponse;

    /**
     * 充值记录列表（含统计）
     * GET 参数：user_id, order_sn, status, payment_channel, page, page_size
     */
    public function index()
    {
        try {
            $userId         = $this->request->get('user_id', '');
            $orderSn        = $this->request->get('order_sn', '');
            $status         = $this->request->get('status', '');
            $paymentChannel = $this->request->get('payment_channel', '');
            $page           = (int) $this->request->get('page', 1);
            $pageSize       = (int) $this->request->get('page_size', 10);

            // ---------- 列表查询 ----------
            $query = RechargeOrder::with(['user'])
                ->order('id', 'desc');

            if ($userId !== '') {
                $query->where('user_id', (int) $userId);
            }
            if ($orderSn !== '') {
                $query->where('order_sn', 'like', '%' . $orderSn . '%');
            }
            if ($status !== '') {
                $query->where('status', (int) $status);
            }
            if ($paymentChannel !== '') {
                $query->where('payment_channel', $paymentChannel);
            }

            $paginator = $query->paginate([
                'list_rows' => $pageSize,
                'page'      => $page,
            ]);

            // 格式化列表，展示 username
            $list = [];
            foreach ($paginator->items() as $item) {
                $row             = $item->toArray();
                $row['username'] = $item->user ? $item->user->username : '';
                $list[]          = $row;
            }

            // ---------- 今日统计 ----------
            $todayStart = date('Y-m-d 00:00:00');
            $todayEnd   = date('Y-m-d 23:59:59');

            $todayBase    = RechargeOrder::where('status', RechargeOrder::STATUS_PAID)
                ->whereBetween('paid_at', [$todayStart, $todayEnd]);
            $todayAmount  = (clone $todayBase)->sum('amount');
            $todayCount   = (clone $todayBase)->count();

            // ---------- 本月统计 ----------
            $monthStart  = date('Y-m-01 00:00:00');
            $monthEnd    = date('Y-m-t 23:59:59');

            $monthBase   = RechargeOrder::where('status', RechargeOrder::STATUS_PAID)
                ->whereBetween('paid_at', [$monthStart, $monthEnd]);
            $monthAmount = (clone $monthBase)->sum('amount');
            $monthCount  = (clone $monthBase)->count();

            return json([
                'code' => 0,
                'msg'  => 'success',
                'data' => [
                    'list'  => $list,
                    'stats' => [
                        'today_amount' => round((float) $todayAmount, 2),
                        'today_count'  => (int) $todayCount,
                        'month_amount' => round((float) $monthAmount, 2),
                        'month_count'  => (int) $monthCount,
                    ],
                ],
                'pagination' => [
                    'page'     => $paginator->currentPage(),
                    'per_page' => $paginator->listRows(),
                    'total'    => $paginator->total(),
                ],
            ]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
