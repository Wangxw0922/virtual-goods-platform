<?php

namespace app\admin\controller;

use app\BaseController;
use app\api\ApiResponse;
use app\common\model\Settlement;

/**
 * 管理后台 - 结算记录控制器
 */
class SettlementController extends BaseController
{
    use ApiResponse;

    /**
     * 结算记录列表
     * GET 参数：merchant_id, status, period_date, page, page_size
     */
    public function index()
    {
        try {
            $merchantId = $this->request->get('merchant_id', '');
            $status     = $this->request->get('status', '');
            $periodDate = $this->request->get('period_date', '');
            $pageSize   = (int) $this->request->get('page_size', 10);

            $query = Settlement::with('merchant')->order('id', 'desc');

            if ($merchantId !== '') {
                $query->where('merchant_id', (int) $merchantId);
            }

            if ($status !== '') {
                $query->where('status', (int) $status);
            }

            if ($periodDate !== '') {
                $query->where('period_date', $periodDate);
            }

            $result = $query->paginate($pageSize);

            return $this->paginate($result);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 结算详情（含商家信息）
     */
    public function detail($id)
    {
        try {
            $id = (int) $id;
            if (!$id) {
                return $this->error('ID 无效', 400);
            }

            $settlement = Settlement::with('merchant')->find($id);
            if (!$settlement) {
                return $this->error('结算记录不存在', 404);
            }

            $data = $settlement->toArray();

            // 附加商家名称，方便前端直接使用
            $data['merchant_name'] = $settlement->merchant ? $settlement->merchant->name : '';

            return $this->success($data);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
