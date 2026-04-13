<?php
// 重置管理员密码脚本
// 使用方法：浏览器访问 http://localhost:8000/init.php 或在命令行运行 php init.php

require __DIR__ . '/vendor/autoload.php';

use app\common\model\Admin;

// 初始化 ThinkPHP
$app = new think\App(__DIR__);
$app->initialize();

echo "=== 发卡平台 - 管理员密码重置工具 ===\n\n";

// 查找管理员
$admin = Admin::where('username', 'admin')->find();

$password = 'admin123';
$hash = password_hash($password, PASSWORD_BCRYPT);

if (!$admin) {
    // 创建管理员
    $admin = new Admin();
    $admin->username = 'admin';
    $admin->password = $hash;
    $admin->real_name = '超级管理员';
    $admin->role = 1; // 超级管理员
    $admin->status = 1;
    $admin->save();

    echo "✓ 管理员账号已创建\n";
} else {
    // 更新密码
    $admin->password = $hash;
    $admin->save();

    echo "✓ 管理员密码已重置\n";
}

echo "\n登录信息:\n";
echo "  用户名：admin\n";
echo "  密码：admin123\n";
echo "\n管理后台地址：http://localhost:8000/admin/api/auth/login\n";
echo "请使用 Postman 或其他工具测试登录接口\n";
echo "\n=== 完成 ===\n";
