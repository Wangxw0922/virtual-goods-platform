<?php

namespace app\common\service;

use app\common\model\Order;
use app\common\model\Merchant;
use app\common\model\User;

/**
 * 通知服务 - 邮件、短信等
 */
class NotifyService
{
    /**
     * 发送订单通知邮件给买家
     *
     * @param Order $order 订单
     * @param array $cards 卡密列表
     * @return bool
     */
    public static function sendOrderNotify(Order $order, array $cards): bool
    {
        $to = $order->buyer_email;
        $subject = '订单支付成功 - 发卡平台';

        $cardList = '';
        foreach ($cards as $card) {
            $cardList .= "卡密：{$card['card_no']}\n";
            if ($card['card_secret']) {
                $cardList .= "密码：{$card['card_secret']}\n";
            }
            $cardList .= "-------------------\n";
        }

        $html = self::buildOrderEmailHtml($order, $cardList);

        return self::sendMail($to, $subject, $html);
    }

    /**
     * 发送商家订单通知
     *
     * @param Order $order 订单
     * @return bool
     */
    public static function sendMerchantOrderNotify(Order $order): bool
    {
        $merchant = Merchant::find($order->merchant_id);
        if (!$merchant) {
            return false;
        }

        $user = User::find($merchant->user_id);
        if (!$user || !$user->email) {
            return false;
        }

        $to = $user->email;
        $subject = '新订单通知 - ' . $order->goods->name;

        $html = self::buildMerchantOrderEmailHtml($order);

        return self::sendMail($to, $subject, $html);
    }

    /**
     * 发送商家审核通过通知
     *
     * @param Merchant $merchant
     * @return bool
     */
    public static function sendMerchantAuditPass(Merchant $merchant): bool
    {
        $user = User::find($merchant->user_id);
        if (!$user || !$user->email) {
            return false;
        }

        $to = $user->email;
        $subject = '商家审核通过通知 - 发卡平台';

        $html = <<<HTML
        <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
            <h2>恭喜！您的商家申请已审核通过</h2>
            <p>亲爱的 {$user->username}：</p>
            <p>您的店铺 <strong>{$merchant->shop_name}</strong> 已通过审核，现在可以开始销售商品了！</p>
            <p>店铺地址：<a href="{$_SERVER['HTTP_HOST']}/shop/{$merchant->shop_slug}">{$_SERVER['HTTP_HOST']}/shop/{$merchant->shop_slug}</a></p>
            <p>请尽快登录商家后台完善商品信息。</p>
        </div>
        HTML;

        return self::sendMail($to, $subject, $html);
    }

    /**
     * 发送商家审核拒绝通知
     *
     * @param Merchant $merchant
     * @return bool
     */
    public static function sendMerchantAuditReject(Merchant $merchant): bool
    {
        $user = User::find($merchant->user_id);
        if (!$user || !$user->email) {
            return false;
        }

        $to = $user->email;
        $subject = '商家审核结果通知 - 发卡平台';

        $html = <<<HTML
        <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
            <h2>商家审核结果通知</h2>
            <p>亲爱的 {$user->username}：</p>
            <p>很遗憾，您的店铺 <strong>{$merchant->shop_name}</strong> 未能通过审核。</p>
            <p>请修改资料后重新提交审核。</p>
        </div>
        HTML;

        return self::sendMail($to, $subject, $html);
    }

    /**
     * 发送结算通知邮件
     *
     * @param Merchant $merchant
     * @param array $settlementData 结算数据
     * @return bool
     */
    public static function sendSettlementNotify(Merchant $merchant, array $settlementData): bool
    {
        $user = User::find($merchant->user_id);
        if (!$user || !$user->email) {
            return false;
        }

        $to = $user->email;
        $subject = '结算通知 - ' . date('Y-m-d', strtotime($settlementData['period_date']));

        $html = <<<HTML
        <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
            <h2>结算通知</h2>
            <p>亲爱的 {$user->username}：</p>
            <p>您的店铺 <strong>{$merchant->shop_name}</strong> 已完成结算：</p>
            <table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
                <tr><td style="padding: 8px; border: 1px solid #ddd;">结算日期</td><td style="padding: 8px; border: 1px solid #ddd;">{$settlementData['period_date']}</td></tr>
                <tr><td style="padding: 8px; border: 1px solid #ddd;">订单数量</td><td style="padding: 8px; border: 1px solid #ddd;">{$settlementData['order_count']}</td></tr>
                <tr><td style="padding: 8px; border: 1px solid #ddd;">销售总额</td><td style="padding: 8px; border: 1px solid #ddd;">¥{$settlementData['total_amount']}</td></tr>
                <tr><td style="padding: 8px; border: 1px solid #ddd;">手续费</td><td style="padding: 8px; border: 1px solid #ddd;">¥{$settlementData['fee_amount']}</td></tr>
                <tr><td style="padding: 8px; border: 1px solid #ddd;">实结金额</td><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold; color: #f56c6c;">¥{$settlementData['settle_amount']}</td></tr>
            </table>
            <p>当前可提现余额：¥{$merchant->balance}</p>
        </div>
        HTML;

        return self::sendMail($to, $subject, $html);
    }

    /**
     * 发送提现结果通知
     *
     * @param Merchant $merchant
     * @param bool $approved 是否通过
     * @param string $remark 备注
     * @return bool
     */
    public static function sendWithdrawalNotify(Merchant $merchant, bool $approved, string $remark = ''): bool
    {
        $user = User::find($merchant->user_id);
        if (!$user || !$user->email) {
            return false;
        }

        $to = $user->email;
        $subject = $approved ? '提现申请已通过' : '提现申请被拒绝';

        if ($approved) {
            $html = <<<HTML
            <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
                <h2 style="color: #67c23a;">提现申请已通过</h2>
                <p>亲爱的 {$user->username}：</p>
                <p>您的提现申请已审核通过，款项已打款至您的账户。</p>
            </div>
            HTML;
        } else {
            $html = <<<HTML
            <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
                <h2 style="color: #f56c6c;">提现申请被拒绝</h2>
                <p>亲爱的 {$user->username}：</p>
                <p>您的提现申请未通过审核。</p>
                <p>原因：{$remark}</p>
                <p>金额已退回您的余额账户。</p>
            </div>
            HTML;
        }

        return self::sendMail($to, $subject, $html);
    }

    /**
     * 构建订单邮件 HTML
     */
    protected static function buildOrderEmailHtml(Order $order, string $cardList): string
    {
        return <<<HTML
        <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
            <h2>订单支付成功</h2>
            <p>感谢您购买 <strong>{$order->goods->name}</strong>！</p>

            <div style="background: #f5f5f5; padding: 15px; margin: 20px 0; border-radius: 4px;">
                <p><strong>订单号：</strong> {$order->order_sn}</p>
                <p><strong>商品名称：</strong> {$order->goods->name}</p>
                <p><strong>购买数量：</strong> {$order->quantity}</p>
                <p><strong>实付金额：</strong> ¥{$order->pay_amount}</p>
                <p><strong>购买时间：</strong> {$order->paid_at}</p>
            </div>

            <div style="background: #fff7e6; padding: 15px; margin: 20px 0; border-radius: 4px; border-left: 4px solid #faad14;">
                <h3 style="margin-top: 0;">卡密信息</h3>
                <pre style="white-space: pre-wrap; word-wrap: break-word;">{$cardList}</pre>
            </div>

            <p style="color: #999; font-size: 12px;">请妥善保管以上卡密信息，如有问题请联系商家或平台客服。</p>
        </div>
        HTML;
    }

    /**
     * 构建商家订单邮件 HTML
     */
    protected static function buildMerchantOrderEmailHtml(Order $order): string
    {
        $deliverTypeText = $order->deliver_type == 1 ? '自动发货' : '手动发货';
        return <<<HTML
        <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
            <h2>新订单通知</h2>
            <p>您有一笔新订单：</p>

            <div style="background: #f5f5f5; padding: 15px; margin: 20px 0; border-radius: 4px;">
                <p><strong>订单号：</strong> {$order->order_sn}</p>
                <p><strong>商品名称：</strong> {$order->goods->name}</p>
                <p><strong>购买数量：</strong> {$order->quantity}</p>
                <p><strong>订单金额：</strong> ¥{$order->pay_amount}</p>
                <p><strong>发货方式：</strong> {$deliverTypeText}</p>
            </div>

            <p>如为手动发货，请尽快处理订单。</p>
        </div>
        HTML;
    }

    /**
     * 发送邮件
     *
     * @param string $to 收件人
     * @param string $subject 主题
     * @param string $html HTML 内容
     * @return bool
     */
    protected static function sendMail(string $to, string $subject, string $html): bool
    {
        // TODO: 对接 TP8 邮件服务或 PHPMailer
        // 当前仅记录日志，实际发送需要配置 SMTP
        \think\facade\Log::info("Send mail to {$to}, subject: {$subject}");
        return true;
    }

    /**
     * 发送短信（预留）
     */
    public static function sendSms(string $phone, string $content): bool
    {
        \think\facade\Log::info("Send SMS to {$phone}: {$content}");
        return true;
    }
}
