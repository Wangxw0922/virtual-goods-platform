<?php

namespace app\admin\controller;

use app\BaseController;
use app\api\ApiResponse;
use app\common\model\Admin;

/**
 * 管理后台 - 管理员管理控制器
 */
class AdminManageController extends BaseController
{
    use ApiResponse;

    /**
     * 管理员列表
     */
    public function index()
    {
        try {
            $list = Admin::order('id', 'asc')->select();

            return $this->success($list->toArray());
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 新增管理员
     * POST 参数：username(必填，唯一), password(必填), real_name(必填), role(必填)
     */
    public function create()
    {
        try {
            $params = $this->request->post();

            if (empty($params['username'])) {
                return $this->error('用户名不能为空', 400);
            }
            if (empty($params['password'])) {
                return $this->error('密码不能为空', 400);
            }
            if (empty($params['real_name'])) {
                return $this->error('真实姓名不能为空', 400);
            }
            if (empty($params['role'])) {
                return $this->error('角色不能为空', 400);
            }
            if (!in_array((int) $params['role'], [Admin::ROLE_SUPER_ADMIN, Admin::ROLE_NORMAL_ADMIN])) {
                return $this->error('角色值无效，必须为 1 或 2', 400);
            }

            // 检查用户名唯一性
            $exists = Admin::where('username', trim($params['username']))->find();
            if ($exists) {
                return $this->error('用户名已存在', 400);
            }

            $now  = date('Y-m-d H:i:s');
            $data = [
                'username'   => trim($params['username']),
                'password'   => Admin::hashPassword($params['password']),
                'real_name'  => trim($params['real_name']),
                'role'       => (int) $params['role'],
                'status'     => Admin::STATUS_NORMAL,
                'created_at' => $now,
            ];

            $admin = new Admin();
            $admin->save($data);

            // 重新查询以应用 hidden 属性（隐藏 password）
            $result = Admin::find($admin->id);

            return $this->success($result->toArray());
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 更新管理员
     * POST 参数：real_name, role（不允许修改 username 和 password）
     */
    public function update($id)
    {
        try {
            $id = (int) $id;
            if (!$id) {
                return $this->error('ID 无效', 400);
            }

            $currentAdminId = (int) ($this->request->adminId ?? 0);

            $admin = Admin::find($id);
            if (!$admin) {
                return $this->error('管理员不存在', 404);
            }

            // 不能操作自己
            if ($currentAdminId === $admin->id) {
                return $this->error('不能操作自己的账号', 400);
            }

            $params = $this->request->post();

            if (isset($params['real_name'])) {
                if (empty(trim($params['real_name']))) {
                    return $this->error('真实姓名不能为空', 400);
                }
                $admin->real_name = trim($params['real_name']);
            }
            if (isset($params['role'])) {
                if (!in_array((int) $params['role'], [Admin::ROLE_SUPER_ADMIN, Admin::ROLE_NORMAL_ADMIN])) {
                    return $this->error('角色值无效，必须为 1 或 2', 400);
                }
                $admin->role = (int) $params['role'];
            }

            $admin->save();

            // 重新查询以应用 hidden 属性
            $result = Admin::find($admin->id);

            return $this->success($result->toArray());
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 切换管理员状态（0/1）
     * 不能操作超级管理员，不能操作自己
     */
    public function toggleStatus($id)
    {
        try {
            $id = (int) $id;
            if (!$id) {
                return $this->error('ID 无效', 400);
            }

            $currentAdminId = (int) ($this->request->adminId ?? 0);

            $admin = Admin::find($id);
            if (!$admin) {
                return $this->error('管理员不存在', 404);
            }

            // 不能操作超级管理员
            if ($admin->isSuperAdmin()) {
                return $this->error('不能操作超级管理员账号', 400);
            }

            // 不能操作自己
            if ($currentAdminId === $admin->id) {
                return $this->error('不能操作自己的账号', 400);
            }

            $admin->status = ($admin->status == Admin::STATUS_NORMAL)
                ? Admin::STATUS_DISABLED
                : Admin::STATUS_NORMAL;
            $admin->save();

            return $this->success([
                'id'     => $admin->id,
                'status' => $admin->status,
            ]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 删除管理员
     * 不能删除超级管理员，不能删除自己
     */
    public function delete($id)
    {
        try {
            $id = (int) $id;
            if (!$id) {
                return $this->error('ID 无效', 400);
            }

            $currentAdminId = (int) ($this->request->adminId ?? 0);

            $admin = Admin::find($id);
            if (!$admin) {
                return $this->error('管理员不存在', 404);
            }

            // 不能删除超级管理员
            if ($admin->isSuperAdmin()) {
                return $this->error('不能删除超级管理员', 400);
            }

            // 不能删除自己
            if ($currentAdminId === $admin->id) {
                return $this->error('不能删除自己的账号', 400);
            }

            $admin->delete();

            return $this->success([], '删除成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
