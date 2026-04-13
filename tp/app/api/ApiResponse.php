<?php

namespace app\api;

use think\Response;

/**
 * 统一响应 Trait
 */
trait ApiResponse
{
    /**
     * 成功响应
     */
    protected function success($data = [], string $message = 'success'): Response
    {
        return json([
            'code' => 0,
            'msg' => $message,
            'data' => $data,
        ]);
    }

    /**
     * 失败响应
     */
    protected function error(string $message = 'error', int $code = 500, $data = []): Response
    {
        return json([
            'code' => $code,
            'msg' => $message,
            'data' => $data,
        ])->code($code);
    }

    /**
     * 分页响应
     */
    protected function paginate($data, string $message = 'success'): Response
    {
        return json([
            'code' => 0,
            'msg' => $message,
            'data' => $data->items() ?? $data,
            'pagination' => [
                'page' => $data->currentPage() ?? 1,
                'per_page' => $data->listRows() ?? 15,
                'total' => $data->total() ?? 0,
            ],
        ]);
    }
}
