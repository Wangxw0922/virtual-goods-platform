<?php
// 初始化脚本 - 用于设置管理员密码

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use app\common\model\Admin;

/**
 * 管理员密码重置命令
 */
class ResetAdminPassword extends Command
{
    protected function configure()
    {
        $this->setName('admin:reset-password')
            ->addArgument('username', 'optional', '管理员用户名', 'admin')
            ->addArgument('password', 'optional', '新密码', 'admin123')
            ->setDescription('重置管理员密码');
    }

    protected function execute(Input $input, Output $output)
    {
        $username = $input->getArgument('username');
        $password = $input->getArgument('password');

        $admin = Admin::where('username', $username)->find();

        if (!$admin) {
            // 创建管理员
            $admin = new Admin();
            $admin->username = $username;
            $admin->password = password_hash($password, PASSWORD_BCRYPT);
            $admin->role = Admin::ROLE_SUPER_ADMIN;
            $admin->status = Admin::STATUS_NORMAL;
            $admin->save();

            $output->writeln("管理员账号已创建：{$username}");
        } else {
            // 更新密码
            $admin->password = password_hash($password, PASSWORD_BCRYPT);
            $admin->save();

            $output->writeln("管理员密码已重置：{$username}");
        }

        $output->writeln("用户名：{$username}");
        $output->writeln("密码：{$password}");
        $output->writeln("请登录管理后台：http://localhost:8000/admin.html");
    }
}
