<?php

namespace app\api\middleware;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use think\facade\Request;
use think\Response;

/**
 * JWT 认证中间件
 */
class JwtAuth
{
    protected $secretKey;

    public function __construct()
    {
        $this->secretKey = env('JWT_SECRET', 'default_jwt_secret_key_2026');
    }

    /**
     * 处理请求
     */
    public function handle($request, \Closure $next)
    {
        // 获取 Token
        $token = $this->getTokenFromRequest($request);

        if (!$token) {
            return $this->error('未登录或 Token 已过期', 401);
        }

        try {
            // 验证并解析 Token
            $payload = $this->verifyToken($token);

            // 将用户信息注入请求
            $request->user = $payload;
            $request->userId = $payload->sub;

        } catch (\Exception $e) {
            return $this->error('Token 无效或已过期', 401);
        }

        return $next($request);
    }

    /**
     * 从请求中获取 Token
     */
    protected function getTokenFromRequest($request): ?string
    {
        // 从 Authorization Header 获取
        $authorization = $request->header('authorization');
        if ($authorization && strpos($authorization, 'Bearer ') === 0) {
            return substr($authorization, 7);
        }

        // 从 query 参数获取
        $token = $request->get('token');
        if ($token) {
            return $token;
        }

        return null;
    }

    /**
     * 验证 Token
     */
    protected function verifyToken(string $token)
    {
        return JWT::decode($token, new Key($this->secretKey, 'HS256'));
    }

    /**
     * 生成 Token
     */
    public static function generateToken(int $userId, string $username, int $expiresIn = 7200): string
    {
        $secretKey = env('JWT_SECRET', 'default_jwt_secret_key_2026');
        $issuedAt = time();
        $expire = $issuedAt + $expiresIn;

        $payload = [
            'iat' => $issuedAt,
            'exp' => $expire,
            'sub' => $userId,
            'username' => $username,
        ];

        return JWT::encode($payload, $secretKey, 'HS256');
    }

    /**
     * 刷新 Token
     */
    public static function refreshToken(string $token): string
    {
        $secretKey = env('JWT_SECRET', 'default_jwt_secret_key_2026');

        try {
            $payload = JWT::decode($token, new Key($secretKey, 'HS256'));

            // 生成新 Token
            $payload->iat = time();
            $payload->exp = time() + 7200;

            return JWT::encode((array) $payload, $secretKey, 'HS256');
        } catch (\Exception $e) {
            throw new \RuntimeException('Token 已过期，无法刷新');
        }
    }

    /**
     * 错误响应
     */
    protected function error(string $message, int $code = 401): Response
    {
        return json([
            'code' => $code,
            'msg' => $message,
            'data' => [],
        ])->code($code);
    }
}
