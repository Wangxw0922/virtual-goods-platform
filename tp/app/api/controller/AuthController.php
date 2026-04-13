<?php

namespace app\api\controller;

use app\common\model\User;
use app\common\model\Merchant;
use app\common\model\LoginLog;
use app\api\middleware\JwtAuth;

/**
 * 认证控制器 - 登录、注册
 */
class AuthController extends ApiController
{
    /**
     * 用户登录
     */
    public function login()
    {
        $username = $this->request->param('username', '');
        $password = $this->request->param('password', '');

        if (!$username || !$password) {
            return $this->error('请输入用户名和密码');
        }

        // 查找用户
        $user = User::where(function ($q) use ($username) {
            $q->where('username', $username)
              ->whereOr('email', $username)
              ->whereOr('phone', $username);
        })->find();

        if (!$user) {
            LoginLog::record(null, null, null, 0, '用户不存在');
            return $this->error('用户不存在');
        }

        if ($user->status != User::STATUS_NORMAL) {
            return $this->error('账号已被禁用');
        }

        // 验证密码
        if (!$user->verifyPassword($password)) {
            LoginLog::record($user->id, null, null, 0, '密码错误');
            return $this->error('密码错误');
        }

        // 生成 Token
        $token = JwtAuth::generateToken($user->id, $user->username);

        // 更新登录信息
        $user->last_login_at = date('Y-m-d H:i:s');
        $user->last_login_ip = $this->request->ip();
        $user->save();

        // 记录登录日志
        LoginLog::record($user->id, null, null, 1);

        // 检查是否是已审核通过的商家
        $isMerchant = Merchant::where('user_id', $user->id)
            ->where('status', Merchant::STATUS_NORMAL)
            ->count() > 0;

        return $this->success([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'avatar' => $user->avatar,
                'is_merchant' => $isMerchant,
            ],
        ]);
    }

    /**
     * 用户注册
     */
    public function register()
    {
        $username = $this->request->param('username', '');
        $email = $this->request->param('email', '');
        $password = $this->request->param('password', '');
        $verifyCode = $this->request->param('verify_code', '');

        // 参数验证
        if (!$username || !$email || !$password) {
            return $this->error('请填写完整的注册信息');
        }

        if (strlen($password) < 6) {
            return $this->error('密码长度至少 6 位');
        }

        // 检查用户名是否已存在
        if (User::checkUsernameExists($username)) {
            return $this->error('用户名已存在');
        }

        // 检查邮箱是否已存在
        if (User::checkEmailExists($email)) {
            return $this->error('邮箱已被注册');
        }

        // TODO: 验证邮箱验证码

        // 创建用户
        $user = new User();
        $user->username = $username;
        $user->email = $email;
        $user->password = User::hashPassword($password);
        $user->register_ip = $this->request->ip();
        $user->save();

        // 生成 Token
        $token = JwtAuth::generateToken($user->id, $user->username);

        return $this->success([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
            ],
        ], '注册成功');
    }

    /**
     * 发送邮箱验证码
     */
    public function sendVerifyCode()
    {
        $email = $this->request->param('email', '');

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->error('请输入有效的邮箱地址');
        }

        // 生成验证码
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // TODO: 发送邮件
        // 存储验证码到 Redis，5 分钟过期
        cache('verify_code:' . $email, $code, 300);

        return $this->success(['message' => '验证码已发送']);
    }

    /**
     * 退出登录
     */
    public function logout()
    {
        // 客户端删除 Token 即可，服务端可选择将 Token 加入黑名单
        return $this->success([], '已退出登录');
    }

    /**
     * 获取当前用户信息
     */
    public function userInfo()
    {
        $userId = $this->request->userId;
        $user = User::find($userId);

        if (!$user) {
            return $this->error('用户不存在');
        }

        $merchant = Merchant::where('user_id', $userId)->find();

        return $this->success([
            'user' => $user,
            'merchant' => $merchant,
        ]);
    }

    /**
     * 修改密码
     * 需要携带有效 Token（JWT 中间件注入 $request->userId）
     */
    public function changePassword()
    {
        $userId = $this->request->userId;
        if (!$userId) {
            return $this->error('请先登录', 401);
        }

        $oldPassword = $this->request->param('old_password', '');
        $newPassword = $this->request->param('new_password', '');

        if (!$oldPassword || !$newPassword) {
            return $this->error('请填写旧密码和新密码');
        }

        if (strlen($newPassword) < 6) {
            return $this->error('新密码长度至少 6 位');
        }

        $user = User::find($userId);
        if (!$user) {
            return $this->error('用户不存在');
        }

        // 验证旧密码（User 模型使用 password 字段，password_verify 校验）
        if (!$user->verifyPassword($oldPassword)) {
            return $this->error('旧密码不正确');
        }

        // 更新新密码
        $user->password = User::hashPassword($newPassword);
        $user->save();

        return $this->success([], '密码修改成功');
    }

    /**
     * 登录日志列表（分页）
     * 需要携带有效 Token
     */
    public function loginLogs()
    {
        $userId = $this->request->userId;
        if (!$userId) {
            return $this->error('请先登录', 401);
        }

        $pageSize = (int) $this->request->param('page_size', 20);
        $pageSize = max(1, min(100, $pageSize));

        // LoginLog 模型存在，直接查询
        $logs = LoginLog::where('user_id', $userId)
            ->order('id', 'desc')
            ->paginate($pageSize);

        return $this->paginate($logs);
    }
}
