<?php

namespace app\common\model;

use think\Model;

/**
 * 结算记录模型
 */
class Settlement extends Model
{
    protected $table = 'settlements';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $type = [
        'id' => 'integer',
        'merchant_id' => 'integer',
        'period_date' => 'date',
        'total_amount' => 'decimal:2',
        'fee_amount' => 'decimal:2',
        'settle_amount' => 'decimal:2',
        'order_count' => 'integer',
        'status' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * 状态常量
     */
    const STATUS_PENDING = 0;     // 待处理
    const STATUS_COMPLETED = 1;   // 已完成

    /**
     * 关联商家
     */
    public function merchant()
    {
        return $this->belongsTo(Merchant::class, 'merchant_id', 'id');
    }
}
