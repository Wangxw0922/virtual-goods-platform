<?php

namespace app\admin\controller;

use app\common\model\User;

/**
 * 管理后台 - 用户管理控制器
 */
class UserController extends \app\BaseController
{
    use \app\api\ApiResponse;

    /**
     * 用户列表
     */
    public function index()
    {
        $keyword  = $this->request->param('keyword', '');
        $status   = $this->request->param('status', '');
        $pageSize = (int) $this->request->param('page_size', 10);

        $query = User::order('id', 'desc');

        if ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('username', 'like', '%' . $keyword . '%')
                  ->whereOr('email', 'like', '%' . $keyword . '%');
            });
        }

        if ($status !== '') {
            $query->where('status', (int) $status);
        }

        $result = $query->paginate($pageSize);

        return $this->paginate($result);
    }

    /**
     * 修改用户状态（启用/禁用）
     */
    public function updateStatus()
    {
        $id     = $this->request->param('id', 0);
        $status = $this->request->param('status', '');

        if (!$id) {
            return $this->error('用户 ID 不能为空', 400);
        }

        if (!in_array((string) $status, ['0', '1'], true)) {
            return $this->error('status 参数无效，0 为禁用，1 为启用', 400);
        }

        $user = User::find($id);
        if (!$user) {
            return $this->error('用户不存在', 404);
        }

        try {
            $user->status = (int) $status;
            $user->save();

            $msg = $status == User::STATUS_NORMAL ? '已启用' : '已禁用';
            return $this->success([], $msg);

        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 用户详情
     */
    public function detail($id)
    {
        $user = User::where('id', $id)->find();

        if (!$user) {
            return $this->error('用户不存在', 404);
        }

        return $this->success($user);
    }
}
