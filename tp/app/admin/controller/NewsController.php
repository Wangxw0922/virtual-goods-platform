<?php

namespace app\admin\controller;

use app\BaseController;
use app\api\ApiResponse;
use app\common\model\News;

/**
 * 管理后台 - 新闻管理控制器
 */
class NewsController extends BaseController
{
    use ApiResponse;

    /**
     * 新闻列表
     * GET 参数：status, page, page_size
     */
    public function index()
    {
        try {
            $status   = $this->request->get('status', '');
            $pageSize = (int) $this->request->get('page_size', 10);

            $query = News::order('published_at', 'desc');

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
     * 新增新闻
     * POST 参数：title(必填), content(必填), cover_image, status, published_at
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

            $data = [
                'title'        => trim($params['title']),
                'content'      => $params['content'],
                'cover_image'  => $params['cover_image'] ?? '',
                'status'       => isset($params['status']) ? (int) $params['status'] : 1,
                'published_at' => !empty($params['published_at']) ? $params['published_at'] : date('Y-m-d H:i:s'),
                'view_count'   => 0,
            ];

            $news = News::create($data);

            return $this->success($news->toArray());
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 更新新闻
     * POST 参数：title, content, cover_image, status, published_at
     */
    public function update($id)
    {
        try {
            $id = (int) $id;
            if (!$id) {
                return $this->error('ID 无效', 400);
            }

            $news = News::find($id);
            if (!$news) {
                return $this->error('新闻不存在', 404);
            }

            $params = $this->request->post();

            if (isset($params['title'])) {
                if (empty(trim($params['title']))) {
                    return $this->error('标题不能为空', 400);
                }
                $news->title = trim($params['title']);
            }
            if (isset($params['content'])) {
                if (empty($params['content'])) {
                    return $this->error('内容不能为空', 400);
                }
                $news->content = $params['content'];
            }
            if (isset($params['cover_image'])) {
                $news->cover_image = $params['cover_image'];
            }
            if (isset($params['status'])) {
                $news->status = (int) $params['status'];
            }
            if (isset($params['published_at'])) {
                $news->published_at = $params['published_at'];
            }

            $news->save();

            return $this->success($news->toArray());
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 删除新闻
     */
    public function delete($id)
    {
        try {
            $id = (int) $id;
            if (!$id) {
                return $this->error('ID 无效', 400);
            }

            $news = News::find($id);
            if (!$news) {
                return $this->error('新闻不存在', 404);
            }

            $news->delete();

            return $this->success([], '删除成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
