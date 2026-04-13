<?php

namespace app\common\model;

use think\Model;

/**
 * 操作日志模型
 */
class OperationLog extends Model
{
    protected $table = 'operation_logs';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $type = [
        'id' => 'integer',
        'user_id' => 'integer',
        'admin_id' => 'integer',
        'merchant_id' => 'integer',
        'target_id' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * 记录操作日志
     */
    public static function record($action, $targetType = null, $targetId = null, $userId = null, $adminId = null, $merchantId = null, $remark = '')
    {
        $log = new self();
        $log->user_id = $userId;
        $log->admin_id = $adminId;
        $log->merchant_id = $merchantId;
        $log->action = $action;
        $log->target_type = $targetType;
        $log->target_id = $targetId;
        $log->ip = request()->ip();
        $log->user_agent = request()->header('user-agent');
        $log->remark = $remark;
        $log->created_at = date('Y-m-d H:i:s');
        return $log->save();
    }
}
