<?php

namespace app\admin\controller;

use app\common\service\AdminNoticeService;

class AdminNoticeController extends \app\BaseController
{
    use \app\api\ApiResponse;

    private AdminNoticeService $service;

    public function __construct(\think\App $app)
    {
        parent::__construct($app);
        $this->service = new AdminNoticeService();
    }

    /**
     * 通知列表
     */
    public function index()
    {
        $page     = (int) $this->request->param('page', 1);
        $pageSize = min((int) $this->request->param('page_size', 20), 100);
        $isRead   = (int) $this->request->param('is_read', -1);

        $data = $this->service->getList($page, $pageSize, $isRead);
        return $this->success($data);
    }

    /**
     * 未读数量
     */
    public function unreadCount()
    {
        return $this->success(['count' => $this->service->getUnreadCount()]);
    }

    /**
     * 标记已读
     */
    public function markRead()
    {
        $ids = $this->request->param('ids', []);
        if (is_string($ids)) {
            $ids = array_filter(array_map('intval', explode(',', $ids)));
        }
        $this->service->markRead((array) $ids);
        return $this->success([], '已标记为已读');
    }
}
