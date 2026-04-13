<?php

namespace app\admin\middleware;

use app\common\model\Admin;
use think\facade\Request;
use think\Response;

/**
 * 管理员认证中间件
 */
class AdminAuth
{
    /**
     * 处理请求
     */
    public function handle($request, \Closure $next)
    {
        // 获取管理员 ID（从 session 或 token）
        $adminId = session('admin_id');

        if (!$adminId) {
            // 尝试从 Token 获取
            $token = Request::header('authorization');
            if ($token && strpos($token, 'Bearer ') === 0) {
                $adminId = $this->verifyAdminToken(substr($token, 7));
            }
        }

        if (!$adminId) {
            return $this->error('请先登录', 401);
        }

        // 验证管理员是否存在且状态正常
        $admin = Admin::find($adminId);
        if (!$admin || $admin->status != Admin::STATUS_NORMAL) {
            session('admin_id', null);
            return $this->error('管理员账号异常', 403);
        }

        // 将管理员信息注入请求
        $request->adminId = $adminId;
        $request->admin = $admin;

        return $next($request);
    }

    /**
     * 验证管理员 Token
     */
    protected function verifyAdminToken(string $token): ?int
    {
        // 简化实现：从 Redis 或其他缓存中验证
        // 实际应使用 JWT 或类似机制
        $key = 'admin_token:' . $token;
        $adminId = cache($key);

        return $adminId ? (int) $adminId : null;
    }

    /**
     * 生成管理员 Token
     */
    public static function generateToken(int $adminId): string
    {
        $token = md5(uniqid($adminId, true));
        // 存储到缓存，2 小时过期
        cache('admin_token:' . $token, $adminId, 86400);
        return $token;
    }

    /**
     * 错误响应
     */
    protected function error(string $message, int $code = 403): Response
    {
        return json([
            'code' => $code,
            'msg' => $message,
            'data' => [],
        ])->code($code);
    }
}
