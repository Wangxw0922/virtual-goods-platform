<?php

namespace app\admin\controller;

use app\common\model\Admin;
use app\common\model\LoginLog;
use app\admin\middleware\AdminAuth;
use think\facade\Cache;

/**
 * 管理后台 - 认证控制器
 */
class AuthController extends \app\BaseController
{
    use \app\api\ApiResponse;

    /**
     * 管理员登录
     */
    public function login()
    {
        $username = $this->request->param('username', '');
        $password = $this->request->param('password', '');
        $captcha = $this->request->param('captcha', '');
        $captchaKey = $this->request->param('captcha_key', '');

        // 验证验证码
        if (!$captchaKey || !$captcha) {
            return $this->error('请输入验证码');
        }

        $storedCode = Cache::get('captcha:' . $captchaKey);
        if (!$storedCode) {
            return $this->error('验证码已过期，请刷新重试');
        }

        if (strtolower($captcha) !== $storedCode) {
            return $this->error('验证码错误');
        }

        // 验证成功后删除验证码，防止重复使用
        Cache::delete('captcha:' . $captchaKey);

        if (!$username || !$password) {
            return $this->error('请输入用户名和密码');
        }

        $admin = Admin::where('username', $username)->find();

        if (!$admin) {
            LoginLog::record(null, null, null, 0, '管理员不存在');
            return $this->error('管理员账号不存在');
        }

        if ($admin->status != Admin::STATUS_NORMAL) {
            return $this->error('管理员账号已被禁用');
        }

        if (!$admin->verifyPassword($password)) {
            LoginLog::record(null, $admin->id, null, 0, '密码错误');
            return $this->error('密码错误');
        }

        // 生成 Token
        $token = AdminAuth::generateToken($admin->id);

        // 更新登录信息
        $admin->last_login_at = date('Y-m-d H:i:s');
        $admin->last_login_ip = $this->request->ip();
        $admin->save();

        // 记录登录日志
        LoginLog::record(null, $admin->id, null, 1);

        return $this->success([
            'token' => $token,
            'admin' => [
                'id' => $admin->id,
                'username' => $admin->username,
                'real_name' => $admin->real_name,
                'role' => $admin->role,
                'role_name' => $admin->role_name,
            ],
        ]);
    }

    /**
     * 退出登录
     */
    public function logout()
    {
        return $this->success([], '已退出登录');
    }

    /**
     * 获取当前管理员信息
     */
    public function info()
    {
        $adminId = $this->request->adminId;
        $admin = Admin::find($adminId);

        return $this->success($admin);
    }
}
