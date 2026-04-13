<?php

namespace app\common\model;

use think\Model;

/**
 * 登录日志模型
 */
class LoginLog extends Model
{
    protected $table = 'login_logs';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $type = [
        'id' => 'integer',
        'user_id' => 'integer',
        'admin_id' => 'integer',
        'merchant_id' => 'integer',
        'status' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * 记录登录日志
     */
    public static function record($userId = null, $adminId = null, $merchantId = null, $status = 1, $failReason = '')
    {
        $log = new self();
        $log->user_id = $userId;
        $log->admin_id = $adminId;
        $log->merchant_id = $merchantId;
        $log->ip = request()->ip();
        $log->user_agent = request()->header('user-agent');
        $log->status = $status;
        $log->fail_reason = $failReason;
        $log->created_at = date('Y-m-d H:i:s');
        return $log->save();
    }
}
