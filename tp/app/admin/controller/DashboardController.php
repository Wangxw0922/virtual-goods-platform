<?php

namespace app\admin\controller;

use app\common\model\Order;
use app\common\model\Merchant;
use app\common\model\Goods;
use app\common\model\AfterSale;
use app\common\model\Withdrawal;

/**
 * 管理后台 - 仪表盘控制器
 */
class DashboardController extends \app\BaseController
{
    use \app\api\ApiResponse;

    /**
     * 仪表盘数据
     */
    public function index()
    {
        // 今日数据
        $todayStart = date('Y-m-d 00:00:00');
        $paidStatuses = [
            Order::STATUS_PAID,
            Order::STATUS_DELIVERED,
            Order::STATUS_COMPLETED,
        ];

        // 今日订单数
        $todayOrders = Order::where('created_at', '>=', $todayStart)
            ->where('status', 'in', $paidStatuses)
            ->count();

        // 今日销售额
        $todayAmount = Order::where('created_at', '>=', $todayStart)
            ->where('status', 'in', $paidStatuses)
            ->sum('pay_amount');

        // 累计交易数
        $totalOrders = Order::where('status', 'in', $paidStatuses)->count();

        // 累计收入
        $totalIncome = Order::where('status', 'in', $paidStatuses)->sum('pay_amount');

        // 总商家数
        $totalMerchants = Merchant::count();

        // 总用户数（通过订单去重计算）
        $totalUsers = Order::distinct('user_id')->count();

        // 待审核商家
        $pendingMerchants = Merchant::where('status', Merchant::STATUS_PENDING)->count();

        // 待处理提现
        $pendingWithdrawals = \app\common\model\Withdrawal::where('status', 0)->count();

        return $this->success([
            'today_orders' => $todayOrders,
            'today_amount' => $todayAmount ?? 0,
            'total_orders' => $totalOrders,
            'total_income' => $totalIncome ?? 0,
            'total_merchants' => $totalMerchants,
            'total_users' => $totalUsers,
            'pending_merchants' => $pendingMerchants,
            'pending_withdrawals' => $pendingWithdrawals,
        ]);
    }

    /**
     * 待处理事项数量（供铃铛下拉轮询）
     */
    public function pendingCounts()
    {
        $afterSale     = AfterSale::whereIn('status', [
            AfterSale::STATUS_PENDING,
            AfterSale::STATUS_MERCHANT_HANDLING,
            AfterSale::STATUS_ADMIN_ARBITRATING,
        ])->count();
        $withdrawal    = Withdrawal::where('status', Withdrawal::STATUS_PENDING)->count();
        $goodsReview   = Goods::where('status', Goods::STATUS_PENDING)->count();
        $merchantReview = Merchant::where('status', Merchant::STATUS_PENDING)->count();

        return $this->success([
            'after_sale'      => $afterSale,
            'withdrawal'      => $withdrawal,
            'goods_review'    => $goodsReview,
            'merchant_review' => $merchantReview,
            'total'           => $afterSale + $withdrawal + $goodsReview + $merchantReview,
        ]);
    }

    /**
     * 交易统计
     */
    public function transactionStats()
    {
        $days = max(1, (int) $this->request->param('days', 7));
        $startDate = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
        $paidStatuses = [
            Order::STATUS_PAID,
            Order::STATUS_DELIVERED,
            Order::STATUS_COMPLETED,
        ];

        $stats = Order::where('created_at', '>=', $startDate)
            ->where('status', 'in', $paidStatuses)
            ->field("DATE(created_at) as date, SUM(pay_amount) as amount, COUNT(*) as count")
            ->group("DATE(created_at)")
            ->order('date', 'asc')
            ->select();

        return $this->success($stats);
    }

    /**
     * 商户交易统计 - 按商户汇总交易额和订单数
     */
    public function merchantStats()
    {
        $days      = max(1, (int) $this->request->param('days', 30));
        $pageSize  = (int) $this->request->param('page_size', 20);
        $startDate = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
        $paidStatuses = [Order::STATUS_PAID, Order::STATUS_DELIVERED, Order::STATUS_COMPLETED];

        $stats = Order::alias('o')
            ->join('merchants m', 'o.merchant_id = m.id')
            ->where('o.created_at', '>=', $startDate)
            ->where('o.status', 'in', $paidStatuses)
            ->field('m.id as merchant_id, m.shop_name, SUM(o.pay_amount) as total_amount, COUNT(o.id) as order_count')
            ->group('o.merchant_id')
            ->order('total_amount', 'desc')
            ->paginate($pageSize);

        return $this->paginate($stats);
    }

    /**
     * 商品交易统计 - 按商品汇总销量和销售额
     */
    public function goodsStats()
    {
        $days      = max(1, (int) $this->request->param('days', 30));
        $pageSize  = (int) $this->request->param('page_size', 20);
        $startDate = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
        $paidStatuses = [Order::STATUS_PAID, Order::STATUS_DELIVERED, Order::STATUS_COMPLETED];

        $stats = Order::alias('o')
            ->join('goods g', 'o.goods_id = g.id')
            ->where('o.created_at', '>=', $startDate)
            ->where('o.status', 'in', $paidStatuses)
            ->field('g.id as goods_id, g.name as goods_name, SUM(o.quantity) as total_qty, SUM(o.pay_amount) as total_amount, COUNT(o.id) as order_count')
            ->group('o.goods_id')
            ->order('total_qty', 'desc')
            ->paginate($pageSize);

        return $this->paginate($stats);
    }
}
