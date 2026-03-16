<?php

namespace app\admin\controller;

use app\common\model\Goods;
use app\common\model\Merchant;
use app\common\service\MerchantMessageService;
use think\facade\Db;

/**
 * 管理后台 - 商品管理控制器
 */
class GoodsManageController extends \app\BaseController
{
    use \app\api\ApiResponse;

    /**
     * 商品列表
     */
    public function index()
    {
        $status = $this->request->param('status', '');
        $merchantId = $this->request->param('merchant_id', 0);
        $keyword = $this->request->param('keyword', '');

        $query = Goods::with(['merchant', 'category']);

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($merchantId) {
            $query->where('merchant_id', $merchantId);
        }

        if ($keyword) {
            $query->where('name', 'like', '%' . $keyword . '%');
        }

        $goods = $query->order('id', 'desc')->paginate(20);

        return $this->paginate($goods);
    }

    /**
     * 商品详情
     */
    public function detail($id)
    {
        $goods = Goods::where('id', $id)
            ->with(['merchant', 'category', 'cardItems'])
            ->find();

        if (!$goods) {
            return $this->error('商品不存在');
        }

        return $this->success($goods);
    }

    /**
     * 审核通过
     */
    public function approve($id)
    {
        $goods = Goods::find($id);
        if (!$goods) {
            return $this->error('商品不存在');
        }

        $goods->status = Goods::STATUS_ON_SALE;
        $goods->save();

        return $this->success([], '审核通过');
    }

    /**
     * 审核拒绝
     */
    public function reject($id)
    {
        $goods = Goods::find($id);
        if (!$goods) {
            return $this->error('商品不存在');
        }

        $goods->status = Goods::STATUS_REJECTED;
        $goods->save();

        return $this->success([], '已拒绝');
    }

    /**
     * 下架商品（管理员操作，必填原因，原子事务）
     */
    public function offline($id)
    {
        $reason = $this->request->param('reason', '');
        if (empty(trim($reason))) {
            return $this->error('请填写下架原因');
        }

        $adminId = $this->request->adminId;  // AdminAuth 中间件注入

        if (!$adminId) {
            return $this->error('管理员身份异常，请重新登录');
        }

        try {
            Db::transaction(function () use ($id, $reason, $adminId) {
                /** @var \app\common\model\Goods $goods */
                $goods = Goods::where('id', $id)->lock(true)->find();  // SELECT ... FOR UPDATE

                if (!$goods) {
                    throw new \think\exception\ValidateException('商品不存在');
                }
                if ($goods->status !== Goods::STATUS_ON_SALE) {
                    throw new \think\exception\ValidateException('只有上架商品才能执行下架操作');
                }

                $goods->status = Goods::STATUS_OFF_SALE;
                $goods->save();

                (new MerchantMessageService())->createOfflineNotice(
                    (int) $goods->merchant_id,
                    (int) $adminId,
                    $goods->name,
                    (int) $goods->id,
                    $reason
                );
            });
        } catch (\think\exception\ValidateException $e) {
            return $this->error($e->getMessage());
        } catch (\Throwable $e) {
            // Log infrastructure errors but don't expose them
            return $this->error('操作失败，请稍后重试');
        }

        return $this->success([], '已下架');
    }
}
