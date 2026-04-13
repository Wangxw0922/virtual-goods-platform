<?php

namespace app\admin\controller;

use app\common\model\Withdrawal;
use app\common\model\Merchant;
use app\common\model\FundFlow;
use app\common\service\MerchantService;
use think\App;
use think\facade\Db;

/**
 * 管理后台 - 提现管理控制器
 */
class WithdrawalController extends \app\BaseController
{
    use \app\api\ApiResponse;

    protected $merchantService;

    public function __construct(App $app, MerchantService $merchantService)
    {
        parent::__construct($app);
        $this->merchantService = $merchantService;
    }

    /**
     * 提现申请列表
     */
    public function list()
    {
        $status   = $this->request->param('status', '');
        $pageSize = (int) $this->request->param('page_size', 10);

        $query = Withdrawal::with(['merchant', 'merchant.user'])->order('id', 'desc');

        if ($status !== '') {
            $query->where('status', (int) $status);
        }

        $result = $query->paginate($pageSize);

        return $this->paginate($result);
    }

    /**
     * 平台余额概览
     */
    public function platformBalance()
    {
        $totalBalance = Merchant::sum('balance') ?? 0;
        $totalFrozen  = Merchant::sum('frozen_balance') ?? 0;
        $pendingCount = Withdrawal::where('status', Withdrawal::STATUS_PENDING)->count();
        $pendingAmount = Withdrawal::where('status', Withdrawal::STATUS_PENDING)->sum('amount') ?? 0;

        return $this->success([
            'total_balance'  => round((float) $totalBalance, 2),
            'total_frozen'   => round((float) $totalFrozen, 2),
            'pending_count'  => $pendingCount,
            'pending_amount' => round((float) $pendingAmount, 2),
        ]);
    }

    /**
     * 审核提现申请
     */
    public function audit()
    {
        $id     = $this->request->param('id', 0);
        $action = $this->request->param('action', '');
        $remark = $this->request->param('remark', '');

        if (!$id) {
            return $this->error('提现申请 ID 不能为空', 400);
        }

        if (!in_array($action, ['approve', 'reject'])) {
            return $this->error('action 参数无效，必须为 approve 或 reject', 400);
        }

        $withdrawal = Withdrawal::find($id);
        if (!$withdrawal) {
            return $this->error('提现申请不存在', 404);
        }

        if ($withdrawal->status !== Withdrawal::STATUS_PENDING) {
            return $this->error('该申请已被审核，无法重复操作', 400);
        }

        $merchant = Merchant::find($withdrawal->merchant_id);
        if (!$merchant) {
            return $this->error('关联商家不存在', 404);
        }

        $adminId = $this->request->adminId ?? 0;

        Db::startTrans();
        try {
            if ($action === 'approve') {
                $withdrawal->status      = Withdrawal::STATUS_PAID;
                $withdrawal->reviewed_by = $adminId;
                $withdrawal->reviewed_at = date('Y-m-d H:i:s');
                $withdrawal->remark      = $remark;
                $withdrawal->save();

                $balanceBefore            = $merchant->frozen_balance;
                $merchant->frozen_balance = bcsub((string) $merchant->frozen_balance, (string) $withdrawal->amount, 2);
                $merchant->save();

                FundFlow::record(
                    $merchant->id,
                    FundFlow::TYPE_WITHDRAWAL,
                    -$withdrawal->amount,
                    $balanceBefore,
                    $merchant->frozen_balance,
                    $withdrawal->id,
                    'withdrawal',
                    "提现申请 #{$withdrawal->id} 审核打款"
                );

            } else {
                $withdrawal->status      = Withdrawal::STATUS_REJECTED;
                $withdrawal->reviewed_by = $adminId;
                $withdrawal->reviewed_at = date('Y-m-d H:i:s');
                $withdrawal->remark      = $remark;
                $withdrawal->save();

                $balanceBefore            = $merchant->balance;
                $merchant->balance        = bcadd((string) $merchant->balance, (string) $withdrawal->amount, 2);
                $merchant->frozen_balance = bcsub((string) $merchant->frozen_balance, (string) $withdrawal->amount, 2);
                $merchant->save();
            }

            Db::commit();
            return $this->success([], '审核完成');

        } catch (\Exception $e) {
            Db::rollback();
            return $this->error($e->getMessage());
        }
    }

    /**
     * 导出支付宝打款文件（CSV）
     * 支付宝批量转账格式：收款账号,真实姓名,转账金额,备注
     */
    public function exportAlipay()
    {
        $ids = $this->request->param('ids', '');

        $query = Withdrawal::with(['merchant', 'merchant.user'])
            ->where('channel', Withdrawal::CHANNEL_ALIPAY)
            ->where('status', Withdrawal::STATUS_PENDING)
            ->order('id', 'asc');

        if ($ids) {
            $idArr = array_filter(array_map('intval', explode(',', $ids)));
            if ($idArr) {
                $query->whereIn('id', $idArr);
            }
        }

        $withdrawals = $query->select();

        $lines = ["收款账号,真实姓名,转账金额,备注"];
        foreach ($withdrawals as $w) {
            $account = $this->decryptAccountField($w->account_info);
            $alipayNo = $account['alipay_account'] ?? $account['account_no'] ?? '';
            $realName = $account['real_name'] ?? ($w->merchant->user->username ?? '');
            $lines[] = implode(',', [
                $alipayNo,
                $realName,
                $w->actual_amount,
                "提现申请#{$w->id}",
            ]);
        }

        return response(implode("\n", $lines), 200, [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="alipay_' . date('YmdHis') . '.csv"',
        ]);
    }

    /**
     * 导出银行卡打款文件（CSV）
     */
    public function exportBank()
    {
        $ids = $this->request->param('ids', '');

        $query = Withdrawal::with(['merchant', 'merchant.user'])
            ->where('channel', Withdrawal::CHANNEL_BANK)
            ->where('status', Withdrawal::STATUS_PENDING)
            ->order('id', 'asc');

        if ($ids) {
            $idArr = array_filter(array_map('intval', explode(',', $ids)));
            if ($idArr) {
                $query->whereIn('id', $idArr);
            }
        }

        $withdrawals = $query->select();

        $lines = ["收款银行,收款户名,收款账号,转账金额,备注"];
        foreach ($withdrawals as $w) {
            $account = $this->decryptAccountField($w->account_info);
            $bankName = $account['bank_name'] ?? '';
            $realName = $account['real_name'] ?? ($w->merchant->user->username ?? '');
            $cardNo   = $account['card_no'] ?? $account['account_no'] ?? '';
            $lines[]  = implode(',', [
                $bankName,
                $realName,
                $cardNo,
                $w->actual_amount,
                "提现申请#{$w->id}",
            ]);
        }

        return response(implode("\n", $lines), 200, [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="bank_' . date('YmdHis') . '.csv"',
        ]);
    }

    /**
     * 解密账户信息字段
     */
    private function decryptAccountField($accountInfo): array
    {
        if (empty($accountInfo)) return [];

        if (is_array($accountInfo)) return $accountInfo;

        // 尝试 JSON 解析
        $decoded = json_decode($accountInfo, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        // 尝试 AES 解密
        try {
            $decrypted = $this->merchantService->decryptAccount($accountInfo);
            $parsed = json_decode($decrypted, true);
            return is_array($parsed) ? $parsed : ['account_no' => $decrypted];
        } catch (\Exception $e) {
            return ['account_no' => $accountInfo];
        }
    }
}
