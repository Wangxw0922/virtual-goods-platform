<?php

namespace app\middleware;

use think\Response;

/**
 * 全局跨域中间件
 * 支持多子域名（如 www.ka.com / admin.ka.com / merchant.ka.com）
 */
class AllowCors
{
    /**
     * 允许的来源域名（精确匹配或通配符）
     * 生产环境请改为你的实际域名
     */
    protected array $allowOrigins = [
        // 本地开发
        'http://localhost:5173',
        'http://localhost:5174',
        'http://localhost:8080',
        // 生产域名（按实际修改）
        'http://www.ka.com',
        'http://admin.ka.com',
        'http://merchant.ka.com',
        'https://www.ka.com',
        'https://admin.ka.com',
        'https://merchant.ka.com',
    ];

    public function handle($request, \Closure $next): Response
    {
        $origin = $request->header('origin', '');

        // 判断 origin 是否在允许列表中
        $allowOrigin = $this->resolveOrigin($origin);

        // OPTIONS 预检请求直接返回 204，不走业务逻辑
        if ($request->isOptions()) {
            return response('', 204)->header($this->buildHeaders($allowOrigin));
        }

        $response = $next($request);

        // 给所有响应加上跨域头
        $response->header($this->buildHeaders($allowOrigin));

        return $response;
    }

    /**
     * 从允许列表中匹配 origin
     * 未匹配时返回空字符串（不添加 Allow-Origin 头）
     */
    protected function resolveOrigin(string $origin): string
    {
        if (empty($origin)) {
            return '';
        }

        // 精确匹配
        if (in_array($origin, $this->allowOrigins, true)) {
            return $origin;
        }

        // 通配符：允许所有来源（开发/内网可用，生产慎用）
        if (in_array('*', $this->allowOrigins, true)) {
            return $origin;
        }

        return '';
    }

    /**
     * 构造跨域响应头
     * 注意：
     *   - 使用具体 origin 而不是 * 时，需同时设置 Vary: Origin
     *   - 不使用 withCredentials 时，不添加 Allow-Credentials
     */
    protected function buildHeaders(string $allowOrigin): array
    {
        $headers = [
            'Access-Control-Allow-Methods' => 'GET, POST, PUT, DELETE, OPTIONS',
            'Access-Control-Allow-Headers' => 'Authorization, Content-Type, X-Requested-With, Accept',
            'Access-Control-Max-Age'       => '86400',
        ];

        if ($allowOrigin !== '') {
            $headers['Access-Control-Allow-Origin'] = $allowOrigin;
            // origin 动态匹配时必须带 Vary: Origin，否则 CDN 可能缓存错误
            $headers['Vary'] = 'Origin';
        }

        // 允许前端 JS 读取自定义响应头（如验证码 key）
        $headers['Access-Control-Expose-Headers'] = 'X-Captcha-Key, Authorization';

        return $headers;
    }
}
