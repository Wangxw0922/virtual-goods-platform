<?php

namespace app\admin\controller;

use app\common\model\AfterSale;
use app\common\service\AfterSaleService;
use think\App;

/**
 * 管理后台 - 售后管理控制器
 */
class AfterSaleController extends \app\BaseController
{
    use \app\api\ApiResponse;

    protected $afterSaleService;

    public function __construct(App $app, AfterSaleService $afterSaleService)
    {
        parent::__construct($app);
        $this->afterSaleService = $afterSaleService;
    }

    /**
     * 售后申请列表
     */
    public function index()
    {
        $status   = $this->request->param('status', '');
        $pageSize = (int) $this->request->param('page_size', 10);

        $query = AfterSale::with(['order', 'merchant'])->order('id', 'desc');

        if ($status !== '') {
            $query->where('status', (int) $status);
        }

        $result = $query->paginate($pageSize);

        return $this->paginate($result);
    }

    /**
     * 售后详情
     */
    public function detail($id)
    {
        $afterSale = AfterSale::where('id', $id)
            ->with(['order', 'merchant', 'user', 'arbitrator'])
            ->find();

        if (!$afterSale) {
            return $this->error('售后申请不存在', 404);
        }

        return $this->success($afterSale);
    }

    /**
     * 管理员仲裁
     */
    public function arbitrate()
    {
        $id           = $this->request->param('id', 0);
        $supportBuyer = $this->request->param('support_buyer', false);
        $remark       = $this->request->param('remark', '');

        if (!$id) {
            return $this->error('售后申请 ID 不能为空', 400);
        }

        // 读取当前管理员 ID（由 AdminAuth 中间件注入，暂设默认值1）
        $adminId = $this->request->adminId ?? 1;

        try {
            $this->afterSaleService->arbitrate(
                (int) $id,
                (bool) $supportBuyer,
                $remark,
                (int) $adminId
            );

            return $this->success([], '仲裁完成');

        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
