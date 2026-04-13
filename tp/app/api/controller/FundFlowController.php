<?php

namespace app\api\controller;

use app\common\model\FundFlow;
use app\common\model\Merchant;

/**
 * 资金流水控制器（商家端）
 */
class FundFlowController extends ApiController
{
    /**
     * 商家资金流水列表（含汇总统计）
     */
    public function index()
    {
        $userId = $this->request->userId;

        $merchant = Merchant::where('user_id', $userId)->find();
        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $type      = $this->request->param('type', '');
        $startDate = $this->request->param('start_date', '');
        $endDate   = $this->request->param('end_date', '');
        $pageSize  = $this->request->param('page_size', 20);

        // 构建基础查询（用于分页列表）
        $query = FundFlow::where('merchant_id', $merchant->id);

        if ($type !== '') {
            $query->where('type', (int)$type);
        }

        if ($startDate !== '') {
            $query->where('created_at', '>=', $startDate . ' 00:00:00');
        }

        if ($endDate !== '') {
            $query->where('created_at', '<=', $endDate . ' 23:59:59');
        }

        // 分页列表
        $paginator = (clone $query)->order('id', 'desc')->paginate($pageSize);

        // 汇总统计（在同一筛选条件下）
        $statsQuery = FundFlow::where('merchant_id', $merchant->id);

        if ($type !== '') {
            $statsQuery->where('type', (int)$type);
        }

        if ($startDate !== '') {
            $statsQuery->where('created_at', '>=', $startDate . ' 00:00:00');
        }

        if ($endDate !== '') {
            $statsQuery->where('created_at', '<=', $endDate . ' 23:59:59');
        }

        $allAmounts = $statsQuery->column('amount');

        $totalIncome  = 0;
        $totalExpense = 0;

        foreach ($allAmounts as $amount) {
            $amount = (float)$amount;
            if ($amount > 0) {
                $totalIncome += $amount;
            } else {
                $totalExpense += abs($amount);
            }
        }

        $netIncome = $totalIncome - $totalExpense;

        return json([
            'code' => 0,
            'msg'  => 'success',
            'data' => [
                'list'  => $paginator->items(),
                'stats' => [
                    'total_income'  => round($totalIncome, 2),
                    'total_expense' => round($totalExpense, 2),
                    'net_income'    => round($netIncome, 2),
                ],
                'pagination' => [
                    'page'     => $paginator->currentPage(),
                    'per_page' => $paginator->listRows(),
                    'total'    => $paginator->total(),
                ],
            ],
        ]);
    }
}
