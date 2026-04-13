<?php

namespace app\common\model;

use think\Model;

/**
 * 提现申请模型
 */
class Withdrawal extends Model
{
    protected $table = 'withdrawals';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $type = [
        'id' => 'integer',
        'merchant_id' => 'integer',
        'amount' => 'decimal:2',
        'fee_amount' => 'decimal:2',
        'actual_amount' => 'decimal:2',
        'status' => 'integer',
        'reviewed_by' => 'integer',
        'reviewed_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    /**
     * 状态常量
     */
    const STATUS_PENDING = 0;     // 待审核
    const STATUS_PAID = 1;        // 已打款
    const STATUS_REJECTED = 2;    // 拒绝

    /**
     * 提现渠道常量
     */
    const CHANNEL_ALIPAY = 'alipay';
    const CHANNEL_BANK = 'bank';
    const CHANNEL_USDT = 'usdt';

    /**
     * 关联商家
     */
    public function merchant()
    {
        return $this->belongsTo(Merchant::class, 'merchant_id', 'id');
    }

    /**
     * 关联审核管理员
     */
    public function reviewer()
    {
        return $this->belongsTo(Admin::class, 'reviewed_by', 'id');
    }

    /**
     * 获取状态文字
     */
    public function getStatusTextAttr($value, $data)
    {
        return [
            self::STATUS_PENDING => '待审核',
            self::STATUS_PAID => '已打款',
            self::STATUS_REJECTED => '已拒绝',
        ][$data['status']] ?? '';
    }
}
