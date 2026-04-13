<?php

namespace app\admin\controller;

use app\common\model\Merchant;
use app\common\service\MerchantService;
use app\api\middleware\JwtAuth;
use think\App;

/**
 * 管理后台 - 商家管理控制器
 */
class MerchantManageController extends \app\BaseController
{
    use \app\api\ApiResponse;

    protected $merchantService;

    public function __construct(App $app, MerchantService $merchantService)
    {
        parent::__construct($app);
        $this->merchantService = $merchantService;
    }

    /**
     * 商家列表
     */
    public function index()
    {
        $status  = $this->request->param('status', '');
        $keyword = $this->request->param('keyword', '');
        $pageSize = (int) $this->request->param('page_size', 20);

        $query = Merchant::with('user');

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($keyword) {
            $query->where('shop_name', 'like', '%' . $keyword . '%')
                ->whereOr('shop_slug', 'like', '%' . $keyword . '%');
        }

        $merchants = $query->order('id', 'desc')->paginate($pageSize);

        return $this->paginate($merchants);
    }

    /**
     * 商家详情
     */
    public function detail($id)
    {
        $merchant = Merchant::where('id', $id)
            ->with(['user', 'goods', 'withdrawals'])
            ->find();

        if (!$merchant) {
            return $this->error('商家不存在');
        }

        return $this->success($merchant);
    }

    /**
     * 审核商家
     */
    public function audit()
    {
        $id     = $this->request->param('id', 0);
        $status = $this->request->param('status', 0);

        if (!$id) {
            return $this->error('商家 ID 不能为空');
        }

        $adminId = $this->request->adminId;

        try {
            $this->merchantService->audit($id, $status, $adminId);
            return $this->success([], '审核完成');

        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 禁用商家
     */
    public function disable($id)
    {
        try {
            $this->merchantService->disable($id);
            return $this->success([], '已禁用');

        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 启用商家
     */
    public function enable($id)
    {
        try {
            $this->merchantService->enable($id);
            return $this->success([], '已启用');

        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 以商户身份登录 - 返回该商户的 JWT Token
     */
    public function loginAs($id)
    {
        $merchant = Merchant::where('id', $id)->with('user')->find();
        if (!$merchant) {
            return $this->error('商家不存在');
        }

        if (!$merchant->user) {
            return $this->error('商家关联用户不存在');
        }

        $token = JwtAuth::generateToken($merchant->user->id, $merchant->user->username);

        return $this->success([
            'token'    => $token,
            'username' => $merchant->user->username,
        ]);
    }

    /**
     * 更新商家备注（管理员内部备注）
     */
    public function updateRemark($id)
    {
        $remark = $this->request->param('remark', '');

        $merchant = Merchant::find($id);
        if (!$merchant) {
            return $this->error('商家不存在');
        }

        $merchant->admin_remark = $remark;
        $merchant->save();

        return $this->success([], '备注已保存');
    }
}
