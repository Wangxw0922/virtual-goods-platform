<?php

namespace app\admin\controller;

use app\common\model\Merchant;
use app\common\service\MerchantMessageService;

class MessageController extends \app\BaseController
{
    use \app\api\ApiResponse;

    private MerchantMessageService $service;

    public function __construct(\think\App $app)
    {
        parent::__construct($app);
        $this->service = new MerchantMessageService();
    }

    /**
     * 已发送消息列表
     */
    public function index()
    {
        $page       = (int) $this->request->param('page', 1);
        $pageSize   = min((int) $this->request->param('page_size', 20), 100);
        $merchantId = (int) $this->request->param('merchant_id', 0);
        $type       = (int) $this->request->param('type', 0);

        $data = $this->service->getAdminMessageList($page, $pageSize, $merchantId, $type);
        return $this->success($data);
    }

    /**
     * 手动发送站内信
     */
    public function send()
    {
        $merchantId = (int) $this->request->param('merchant_id', 0);
        $title      = trim($this->request->param('title', ''));
        $content    = trim($this->request->param('content', ''));
        $adminId    = $this->request->adminId;  // AdminAuth 中间件注入

        if (!$merchantId) {
            return $this->error('请选择商户');
        }
        if (empty($title)) {
            return $this->error('请填写消息标题');
        }
        if (empty($content)) {
            return $this->error('请填写消息内容');
        }

        try {
            $this->service->sendManualMessage($merchantId, (int) $adminId, $title, $content);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }

        return $this->success([], '发送成功');
    }

    /**
     * 搜索商户列表（供发信表单的下拉搜索）
     */
    public function merchantSearch()
    {
        $keyword = trim($this->request->param('keyword', ''));

        $query = Merchant::where('status', 1);
        if ($keyword) {
            $query->where('shop_name', 'like', "%{$keyword}%");
        }

        $list = $query->field('id, shop_name')->limit(20)->select()->toArray();
        return $this->success($list);
    }
}
