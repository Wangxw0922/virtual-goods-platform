<?php

namespace app\admin\controller;

use app\BaseController;
use app\api\ApiResponse;
use app\common\model\Faq;

/**
 * 管理后台 - FAQ 管理控制器
 */
class FaqController extends BaseController
{
    use ApiResponse;

    /**
     * FAQ 列表
     * GET 参数：category, status, page, page_size
     */
    public function index()
    {
        try {
            $category = $this->request->get('category', '');
            $status   = $this->request->get('status', '');
            $pageSize = (int) $this->request->get('page_size', 10);

            $query = Faq::order('sort', 'asc')->order('id', 'desc');

            if ($category !== '') {
                $query->where('category', $category);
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
     * 新增 FAQ
     * POST 参数：category(必填), question(必填), answer(必填), sort, status
     */
    public function create()
    {
        try {
            $params = $this->request->post();

            if (empty($params['category'])) {
                return $this->error('分类不能为空', 400);
            }
            if (empty($params['question'])) {
                return $this->error('问题不能为空', 400);
            }
            if (empty($params['answer'])) {
                return $this->error('答案不能为空', 400);
            }

            $now  = date('Y-m-d H:i:s');
            $data = [
                'category'   => trim($params['category']),
                'question'   => trim($params['question']),
                'answer'     => $params['answer'],
                'sort'       => isset($params['sort']) ? (int) $params['sort'] : 0,
                'status'     => isset($params['status']) ? (int) $params['status'] : 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $faq = new Faq();
            $faq->save($data);

            return $this->success($faq->toArray());
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 更新 FAQ
     * POST 参数：category, question, answer, sort, status
     */
    public function update($id)
    {
        try {
            $id = (int) $id;
            if (!$id) {
                return $this->error('ID 无效', 400);
            }

            $faq = Faq::find($id);
            if (!$faq) {
                return $this->error('FAQ 不存在', 404);
            }

            $params = $this->request->post();

            if (isset($params['category'])) {
                if (empty(trim($params['category']))) {
                    return $this->error('分类不能为空', 400);
                }
                $faq->category = trim($params['category']);
            }
            if (isset($params['question'])) {
                if (empty(trim($params['question']))) {
                    return $this->error('问题不能为空', 400);
                }
                $faq->question = trim($params['question']);
            }
            if (isset($params['answer'])) {
                if (empty($params['answer'])) {
                    return $this->error('答案不能为空', 400);
                }
                $faq->answer = $params['answer'];
            }
            if (isset($params['sort'])) {
                $faq->sort = (int) $params['sort'];
            }
            if (isset($params['status'])) {
                $faq->status = (int) $params['status'];
            }

            $faq->updated_at = date('Y-m-d H:i:s');
            $faq->save();

            return $this->success($faq->toArray());
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 删除 FAQ
     */
    public function delete($id)
    {
        try {
            $id = (int) $id;
            if (!$id) {
                return $this->error('ID 无效', 400);
            }

            $faq = Faq::find($id);
            if (!$faq) {
                return $this->error('FAQ 不存在', 404);
            }

            $faq->delete();

            return $this->success([], '删除成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
