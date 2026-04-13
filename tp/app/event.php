<?php
// 事件定义文件
return [
    'bind'      => [
        // 绑定事件类
        'PaymentSuccess' => \app\common\event\PaymentSuccess::class,
    ],

    'listen'    => [
        // 系统事件
        'AppInit'  => [],
        'HttpRun'  => [],
        'HttpEnd'  => [],
        'LogLevel' => [],
        'LogWrite' => [],

        // 支付成功事件监听器
        'PaymentSuccess' => [
            \app\common\listener\AutoDeliverCard::class,      // 自动发货
            \app\common\listener\SendEmailNotify::class,      // 发送邮件通知
            \app\common\listener\IncreaseMerchantBalance::class, // 增加商家待结算金额
            \app\common\listener\IncreaseSalesCount::class,   // 增加商品销量
            \app\common\listener\WriteOrderLog::class,        // 写入订单日志
        ],
    ],

    'subscribe' => [
        // 事件订阅者
    ],
];
