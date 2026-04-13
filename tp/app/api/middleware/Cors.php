<?php

namespace app\api\middleware;

use think\Response;

/**
 * CORS 跨域中间件
 */
class Cors
{
    /**
     * 处理请求
     */
    public function handle($request, \Closure $next)
    {
        // 处理预检请求
        if ($request->isOptions()) {
            return $this->createCorsResponse();
        }

        // 处理实际请求
        $response = $next($request);

        // 添加 CORS 头
        return $this->addCorsHeaders($response);
    }

    /**
     * 创建 CORS 响应
     */
    protected function createCorsResponse(): Response
    {
        return $this->addCorsHeaders(response('', 204));
    }

    /**
     * 添加 CORS 头
     */
    protected function addCorsHeaders(Response $response): Response
    {
        $response->header('Access-Control-Allow-Origin', '*');
        $response->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
        $response->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With');
        $response->header('Access-Control-Max-Age', '86400');

        return $response;
    }
}
