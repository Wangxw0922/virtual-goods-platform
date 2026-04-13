<?php

namespace app\api\middleware;

use think\facade\Cache;
use think\Response;

/**
 * 频率限制中间件
 */
class RateLimit
{
    /**
     * 处理请求
     */
    public function handle($request, \Closure $next, int $maxRequests = 60, int $expire = 60)
    {
        // 获取请求标识（IP + 路由）
        $key = 'rate_limit:' . $this->getRequestKey($request);

        // 获取当前请求次数
        $count = Cache::get($key, 0);

        if ($count >= $maxRequests) {
            return $this->error('请求过于频繁，请稍后再试', 429);
        }

        // 增加计数
        Cache::inc($key);
        Cache::tag($key)->expire($expire);

        return $next($request);
    }

    /**
     * 获取请求标识
     */
    protected function getRequestKey($request): string
    {
        $ip = $request->ip();
        $path = $request->path();
        return md5($ip . ':' . $path);
    }

    /**
     * 错误响应
     */
    protected function error(string $message, int $code = 429): Response
    {
        return json([
            'code' => $code,
            'msg' => $message,
            'data' => [],
        ])->code($code);
    }
}
