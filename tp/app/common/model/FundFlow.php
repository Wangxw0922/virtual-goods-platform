<?php

namespace app\common\model;

use think\Model;

/**
 * 资金流水模型
 */
class FundFlow extends Model
{
    protected $table = 'fund_flows';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $type = [
        'id' => 'integer',
        'merchant_id' => 'integer',
        'user_id' => 'integer',
        'type' => 'integer',
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'relation_id' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * 类型常量
     */
    const TYPE_SALE = 1;           // 销售收入
    const TYPE_SETTLEMENT = 2;     // 结算
    const TYPE_WITHDRAWAL = 3;     // 提现
    const TYPE_WITHDRAWAL_FEE = 4; // 提现手续费
    const TYPE_REFUND = 5;         // 退款
    const TYPE_RECHARGE = 6;       // 充值

    /**
     * 关联商家
     */
    public function merchant()
    {
        return $this->belongsTo(Merchant::class, 'merchant_id', 'id');
    }

    /**
     * 关联用户
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * 记录流水
     */
    public static function record($merchantId, $type, $amount, $balanceBefore, $balanceAfter, $relationId = null, $relationType = null, $remark = '')
    {
        $flow = new self();
        $flow->merchant_id = $merchantId;
        $flow->type = $type;
        $flow->amount = $amount;
        $flow->balance_before = $balanceBefore;
        $flow->balance_after = $balanceAfter;
        $flow->relation_id = $relationId;
        $flow->relation_type = $relationType;
        $flow->remark = $remark;
        $flow->created_at = date('Y-m-d H:i:s');
        return $flow->save();
    }
}
