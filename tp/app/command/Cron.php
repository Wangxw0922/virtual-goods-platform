<?php
// +----------------------------------------------------------------------
// | 定时任务命令
// +----------------------------------------------------------------------

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;
use app\common\service\OrderService;
use app\common\service\SettlementService;

/**
 * 定时任务命令
 */
class Cron extends Command
{
    protected function configure()
    {
        $this->setName('cron')
            ->addArgument('action', 'optional', '任务类型：order/settle/all')
            ->setDescription('运行定时任务');
    }

    protected function execute(Input $input, Output $output)
    {
        $action = $input->getArgument('action') ?: 'all';

        $output->writeln('开始执行定时任务：' . $action);

        switch ($action) {
            case 'order':
                // 关闭超时订单 + 自动确认收货
                $this->runOrderTasks($output);
                break;

            case 'settle':
                // 夜间结算
                $this->runSettleTask($output);
                break;

            case 'all':
                // 全部任务
                $this->runOrderTasks($output);
                $this->runSettleTask($output);
                break;

            default:
                $output->writeln('未知的任务类型');
                return;
        }

        $output->writeln('定时任务执行完成');
    }

    /**
     * 执行订单相关任务
     */
    protected function runOrderTasks(Output $output)
    {
        $orderService = new OrderService();

        // 关闭超时订单（30 分钟未支付）
        $closedCount = $orderService->closeTimeoutOrders(30);
        $output->writeln("关闭超时订单：{$closedCount} 个");

        // 自动确认收货（发货后 7 天）
        $confirmedCount = $orderService->autoConfirmOrders(7);
        $output->writeln("自动确认收货：{$confirmedCount} 个");
    }

    /**
     * 执行结算任务
     */
    protected function runSettleTask(Output $output)
    {
        $settlementService = new SettlementService();

        // 执行昨日结算
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $results = $settlementService->dailySettle($yesterday);

        $output->writeln("结算日期：{$yesterday}");
        $output->writeln("完成结算商家：" . count($results) . " 个");

        foreach ($results as $result) {
            $output->writeln(
                "  - {$result['merchant_name']}: " .
                "总额¥{$result['total_amount']} / " .
                "手续费¥{$result['fee_amount']} / " .
                "实结¥{$result['settle_amount']}"
            );
        }
    }
}
