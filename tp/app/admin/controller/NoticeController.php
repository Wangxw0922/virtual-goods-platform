<?php

namespace app\admin\controller;

use app\BaseController;
use app\api\ApiResponse;
use app\common\model\Notice;

/**
 * 管理后台 - 公告管理控制器
 */
class NoticeController extends BaseController
{
    use ApiResponse;

    /**
     * 公告列表
     * GET 参数：type, status, page, page_size
     */
    public function index()
    {
        try {
            $type     = $this->request->get('type', '');
            $status   = $this->request->get('status', '');
            $pageSize = (int) $this->request->get('page_size', 10);

            $query = Notice::order('sort', 'asc')->order('id', 'desc');

            if ($type !== '') {
                $query->where('type', (int) $type);
            }

            if ($status !== '') {
                $query->where('status', (int) $status);
            }

            $result = $query->paginate($pageSize);

            return $this->paginate($result);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 新增公告
     * POST 参数：title(必填), content(必填), type(必填), status, sort, published_at
     */
    public function create()
    {
        try {
            $params = $this->request->post();

            if (empty($params['title'])) {
                return $this->error('标题不能为空', 400);
            }
            if (empty($params['content'])) {
                return $this->error('内容不能为空', 400);
            }
            if (empty($params['type'])) {
                return $this->error('公告类型不能为空', 400);
            }
            if (!in_array((int) $params['type'], [Notice::TYPE_PLATFORM, Notice::TYPE_SETTLEMENT, Notice::TYPE_MERCHANT])) {
                return $this->error('公告类型无效，必须为 1/2/3', 400);
            }

            $data = [
                'title'        => trim($params['title']),
                'content'      => $params['content'],
                'type'         => (int) $params['type'],
                'status'       => isset($params['status']) ? (int) $params['status'] : 1,
                'sort'         => isset($params['sort']) ? (int) $params['sort'] : 0,
                'published_at' => !empty($params['published_at']) ? $params['published_at'] : date('Y-m-d H:i:s'),
            ];

            $notice = Notice::create($data);

            return $this->success($notice->toArray());
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 更新公告
     * POST 参数：title, content, type, status, sort, published_at
     */
    public function update($id)
    {
        try {
            $id = (int) $id;
            if (!$id) {
                return $this->error('ID 无效', 400);
            }

            $notice = Notice::find($id);
            if (!$notice) {
                return $this->error('公告不存在', 404);
            }

            $params = $this->request->post();

            if (isset($params['title'])) {
                if (empty(trim($params['title']))) {
                    return $this->error('标题不能为空', 400);
                }
                $notice->title = trim($params['title']);
            }
            if (isset($params['content'])) {
                if (empty($params['content'])) {
                    return $this->error('内容不能为空', 400);
                }
                $notice->content = $params['content'];
            }
            if (isset($params['type'])) {
                if (!in_array((int) $params['type'], [Notice::TYPE_PLATFORM, Notice::TYPE_SETTLEMENT, Notice::TYPE_MERCHANT])) {
                    return $this->error('公告类型无效，必须为 1/2/3', 400);
                }
                $notice->type = (int) $params['type'];
            }
            if (isset($params['status'])) {
                $notice->status = (int) $params['status'];
            }
            if (isset($params['sort'])) {
                $notice->sort = (int) $params['sort'];
            }
            if (isset($params['published_at'])) {
                $notice->published_at = $params['published_at'];
            }

            $notice->save();

            return $this->success($notice->toArray());
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 删除公告
     */
    public function delete($id)
    {
        try {
            $id = (int) $id;
            if (!$id) {
                return $this->error('ID 无效', 400);
            }

            $notice = Notice::find($id);
            if (!$notice) {
                return $this->error('公告不存在', 404);
            }

            $notice->delete();

            return $this->success([], '删除成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
