<?php

namespace app\api\controller;

use app\common\model\Withdrawal;
use app\common\model\Merchant;
use app\common\model\FundFlow;
use think\facade\Db;

/**
 * 商家提现控制器
 */
class WithdrawalController extends ApiController
{
    /**
     * 申请提现
     */
    public function apply()
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        if ($merchant->status != Merchant::STATUS_NORMAL) {
            return $this->error('店铺未通过审核，无法提现');
        }

        $amount = $this->request->param('amount', 0);
        $channel = $this->request->param('channel', '');
        $accountName = $this->request->param('account_name', '');
        $accountNo = $this->request->param('account_no', '');
        $bankName = $this->request->param('bank_name', '');
        $remark = $this->request->param('remark', '');

        if ($amount <= 0) {
            return $this->error('提现金额必须大于0');
        }

        if (!in_array($channel, [Withdrawal::CHANNEL_ALIPAY, Withdrawal::CHANNEL_BANK, Withdrawal::CHANNEL_USDT])) {
            return $this->error('不支持的提现方式');
        }

        if (!$accountName || !$accountNo) {
            return $this->error('请填写收款账户信息');
        }

        if ($merchant->balance < $amount) {
            return $this->error('可用余额不足，当前余额：' . $merchant->balance);
        }

        // 最低提现金额
        if ($amount < 10) {
            return $this->error('最低提现金额为10元');
        }

        // 检查是否有待审核的提现申请
        $pendingCount = Withdrawal::where('merchant_id', $merchant->id)
            ->where('status', Withdrawal::STATUS_PENDING)
            ->count();

        if ($pendingCount > 0) {
            return $this->error('您有待审核的提现申请，请等待处理后再申请');
        }

        // 手续费率（暂定1%，后续可从系统配置读取）
        $feeRate = 0.01;
        $feeAmount = round($amount * $feeRate, 2);
        $actualAmount = $amount - $feeAmount;

        Db::startTrans();
        try {
            // 冻结商家余额
            $balanceBefore = $merchant->balance;
            $merchant->balance -= $amount;
            $merchant->frozen_balance += $amount;
            $merchant->save();

            // 记录资金流水
            FundFlow::record(
                $merchant->id,
                FundFlow::TYPE_WITHDRAWAL,
                -$amount,
                $balanceBefore,
                $merchant->balance,
                null,
                'withdrawal',
                "申请提现 {$amount} 元"
            );

            $withdrawal = new Withdrawal();
            $withdrawal->merchant_id = $merchant->id;
            $withdrawal->amount = $amount;
            $withdrawal->fee_amount = $feeAmount;
            $withdrawal->actual_amount = $actualAmount;
            $withdrawal->channel = $channel;
            $withdrawal->account_name = $accountName;
            $withdrawal->account_no = $accountNo;
            $withdrawal->bank_name = $bankName;
            $withdrawal->remark = $remark;
            $withdrawal->status = Withdrawal::STATUS_PENDING;
            $withdrawal->created_at = date('Y-m-d H:i:s');
            $withdrawal->save();

            Db::commit();

            return $this->success([
                'withdrawal_id' => $withdrawal->id,
                'amount' => $amount,
                'fee_amount' => $feeAmount,
                'actual_amount' => $actualAmount,
            ], '提现申请已提交，等待审核打款');

        } catch (\Exception $e) {
            Db::rollback();
            return $this->error($e->getMessage());
        }
    }

    /**
     * 提现记录列表
     */
    public function list()
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $status = $this->request->param('status', '');
        $pageSize = $this->request->param('page_size', 10);

        $query = Withdrawal::where('merchant_id', $merchant->id);

        if ($status !== '') {
            $query->where('status', $status);
        }

        $list = $query->order('id', 'desc')->paginate($pageSize);

        return $this->paginate($list);
    }

    /**
     * 提现详情
     */
    public function detail($id)
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $withdrawal = Withdrawal::where('id', $id)
            ->where('merchant_id', $merchant->id)
            ->find();

        if (!$withdrawal) {
            return $this->error('提现记录不存在');
        }

        return $this->success($withdrawal);
    }
}
