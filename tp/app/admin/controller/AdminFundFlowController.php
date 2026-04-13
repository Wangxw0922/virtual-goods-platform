<?php

namespace app\admin\controller;

use app\BaseController;
use app\api\ApiResponse;
use app\common\model\FundFlow;

/**
 * 管理后台 - 资金流水控制器
 */
class AdminFundFlowController extends BaseController
{
    use ApiResponse;

    /**
     * 资金流水列表
     * GET 参数：merchant_id, type, relation_type, date_start, date_end, page, page_size
     *
     * 返回额外统计字段（基于当前筛选条件）：
     *   total_income  — 收入合计（amount > 0）
     *   total_expense — 支出合计（amount < 0，绝对值）
     *   net_income    — 净收入 = total_income + total_expense（原始带符号求和）
     */
    public function index()
    {
        try {
            $merchantId   = $this->request->get('merchant_id', '');
            $type         = $this->request->get('type', '');
            $relationType = $this->request->get('relation_type', '');
            $dateStart    = $this->request->get('date_start', '');
            $dateEnd      = $this->request->get('date_end', '');
            $pageSize     = (int) $this->request->get('page_size', 10);

            // 公共筛选条件闭包，用于复用
            $applyFilters = function ($query) use ($merchantId, $type, $relationType, $dateStart, $dateEnd) {
                if ($merchantId !== '') {
                    $query->where('merchant_id', (int) $merchantId);
                }
                if ($type !== '') {
                    $query->where('type', (int) $type);
                }
                if ($relationType !== '') {
                    $query->where('relation_type', $relationType);
                }
                if ($dateStart !== '') {
                    $query->where('created_at', '>=', $dateStart . ' 00:00:00');
                }
                if ($dateEnd !== '') {
                    $query->where('created_at', '<=', $dateEnd . ' 23:59:59');
                }
                return $query;
            };

            // 分页列表（关联商家）
            $listQuery = FundFlow::with('merchant')->order('id', 'desc');
            $applyFilters($listQuery);
            $paginator = $listQuery->paginate($pageSize);

            // 在 items 上附加商家名称
            $items = [];
            foreach ($paginator->items() as $item) {
                $row                = $item->toArray();
                $row['merchant_name'] = $item->merchant ? $item->merchant->name : '';
                $items[]            = $row;
            }

            // 统计收入、支出、净收入
            $baseQuery    = FundFlow::order('id', 'desc');
            $applyFilters($baseQuery);
            // clone 前先转为独立查询对象
            $incomeQuery  = FundFlow::order('id', 'desc');
            $applyFilters($incomeQuery);
            $incomeQuery->where('amount', '>', 0);
            $totalIncome  = round((float) $incomeQuery->sum('amount'), 2);

            $expenseQuery = FundFlow::order('id', 'desc');
            $applyFilters($expenseQuery);
            $expenseQuery->where('amount', '<', 0);
            $totalExpense = round((float) $expenseQuery->sum('amount'), 2);

            $netIncome = round($totalIncome + $totalExpense, 2);

            return json([
                'code' => 0,
                'msg'  => 'success',
                'data' => $items,
                'pagination' => [
                    'page'     => $paginator->currentPage(),
                    'per_page' => $paginator->listRows(),
                    'total'    => $paginator->total(),
                ],
                'stats' => [
                    'total_income'  => $totalIncome,
                    'total_expense' => $totalExpense,
                    'net_income'    => $netIncome,
                ],
            ]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
