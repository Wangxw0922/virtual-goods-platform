<?php

namespace app\api\controller;

use app\common\model\Merchant;
use app\common\service\MerchantMessageService;

class MerchantMessageController extends ApiController
{
    private MerchantMessageService $service;

    protected function initialize(): void
    {
        $this->service = new MerchantMessageService();
    }

    /**
     * 获取当前商户的 Merchant 模型
     */
    private function currentMerchant(): ?\app\common\model\Merchant
    {
        $userId   = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();
        return $merchant;
    }

    /**
     * 消息列表（分页）
     */
    public function index()
    {
        $merchant = $this->currentMerchant();
        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $page     = (int) $this->request->param('page', 1);
        $pageSize = min((int) $this->request->param('page_size', 20), 100);

        $data = $this->service->getMerchantMessageList((int) $merchant->id, $page, $pageSize);
        return $this->success($data);
    }

    /**
     * 未读消息数量（供前端 30 秒轮询）
     */
    public function unreadCount()
    {
        $merchant = $this->currentMerchant();
        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $count = $this->service->getUnreadCount((int) $merchant->id);
        return $this->success(['count' => $count]);
    }

    /**
     * 标记已读
     * ids 为空数组 = 全部已读（有意设计）
     */
    public function markRead()
    {
        $merchant = $this->currentMerchant();
        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $ids = $this->request->param('ids/a', []);
        $this->service->markRead((int) $merchant->id, $ids);
        return $this->success([], '已标记');
    }

    /**
     * 批量删除消息（ids 必须非空）
     */
    public function delete()
    {
        $merchant = $this->currentMerchant();
        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $ids = $this->request->param('ids/a', []);
        if (empty($ids)) {
            return $this->error('请选择要删除的消息');
        }

        $this->service->deleteMessages((int) $merchant->id, $ids);
        return $this->success([], '已删除');
    }
}
