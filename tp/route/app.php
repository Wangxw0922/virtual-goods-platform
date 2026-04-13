<?php
// +----------------------------------------------------------------------
// | 发卡平台 API 路由配置
// +----------------------------------------------------------------------
use think\facade\Route;

// CORS 由 app/middleware.php 中的全局 AllowCrossDomain 中间件统一处理
// 兜底 OPTIONS 预检路由，统一返回 204（跨域 POST/PUT/DELETE 的浏览器预检）
Route::options('<path>', function () {
    return response('', 204);
})->pattern(['path' => '[\w\W]+']);

// 后台入口：统一通过 /admin 访问管理后台前端页面
Route::get('admin', function () {
    $adminHtml = root_path() . 'public/admin.html';
    if (!is_file($adminHtml)) {
        return response('admin.html not found', 404);
    }
    return response(file_get_contents($adminHtml), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
});

// ------------------------------------------------------------------------
// 官网前台 API
// ------------------------------------------------------------------------

// 认证相关
Route::post('api/auth/login', '\app\api\controller\AuthController@login');
Route::post('api/auth/register', '\app\api\controller\AuthController@register');
Route::post('api/auth/sendVerifyCode', '\app\api\controller\AuthController@sendVerifyCode');

// 验证码
Route::get('api/captcha', '\app\api\controller\CaptchaController@index');
Route::post('api/captcha/verify', '\app\api\controller\CaptchaController@verify');
Route::group('api/auth', function () {
    Route::post('logout', '\app\api\controller\AuthController@logout');
    Route::get('userInfo', '\app\api\controller\AuthController@userInfo');
    Route::post('changePassword', '\app\api\controller\AuthController@changePassword');
    Route::get('loginLogs', '\app\api\controller\AuthController@loginLogs');
})->middleware(\app\api\middleware\JwtAuth::class);

// 公开 FAQ 列表（无需登录）
Route::get('api/faqs', '\app\admin\controller\FaqController@index');

// 商品相关（公开）
Route::group('api/goods', function () {
    Route::get('index', '\app\api\controller\GoodsController@index');
    Route::get('detail/:id', '\app\api\controller\GoodsController@detail');
    Route::get('categories', '\app\api\controller\GoodsController@categories');
    Route::get('search', '\app\api\controller\GoodsController@search');
    Route::get('shop/:slug', '\app\api\controller\GoodsController@shopInfo');
});

// 订单相关（需登录）
Route::group('api/order', function () {
    Route::post('create', '\app\api\controller\OrderController@create');
    Route::get('detail/:id', '\app\api\controller\OrderController@detail');
    Route::post('queryBySn', '\app\api\controller\OrderController@queryBySn');
    Route::post('cancel/:id', '\app\api\controller\OrderController@cancel');
    Route::get('myOrders', '\app\api\controller\OrderController@myOrders');
})->middleware(\app\api\middleware\JwtAuth::class);

// 游客订单查询（无需登录）
Route::post('api/order/queryByEmail', '\app\api\controller\OrderController@queryByEmail');

// 用户充值
Route::group('api/recharge', function () {
    Route::post('create', '\app\api\controller\RechargeController@create');
    Route::get('checkStatus/:orderSn', '\app\api\controller\RechargeController@checkStatus');
    Route::get('list', '\app\api\controller\RechargeController@list');
})->middleware(\app\api\middleware\JwtAuth::class);

// 充值回调和模拟支付（公开）
Route::any('api/recharge/callback/mock', '\app\api\controller\RechargeController@mockCallback');
Route::get('api/recharge/mock/pay', '\app\api\controller\RechargeController@mockPay');

// 提现管理（商家，需登录）
Route::group('api/merchant/withdrawal', function () {
    Route::post('apply', '\app\api\controller\WithdrawalController@apply');
    Route::get('list', '\app\api\controller\WithdrawalController@list');
    Route::get('detail/:id', '\app\api\controller\WithdrawalController@detail');
})->middleware(\app\api\middleware\JwtAuth::class);

// 优惠券管理（商家，需登录）
Route::group('api/merchant/coupon', function () {
    Route::get('index', '\app\api\controller\CouponController@index');
    Route::post('create', '\app\api\controller\CouponController@create');
    Route::get('detail/:id', '\app\api\controller\CouponController@detail');
    Route::post('toggle/:id', '\app\api\controller\CouponController@toggleStatus');
    Route::post('delete/:id', '\app\api\controller\CouponController@delete');
})->middleware(\app\api\middleware\JwtAuth::class);

// 资金流水（商家，需登录）
Route::group('api/merchant/fund-flow', function () {
    Route::get('index', '\app\api\controller\FundFlowController@index');
})->middleware(\app\api\middleware\JwtAuth::class);

// 售后管理（需登录）
Route::group('api/after-sale', function () {
    Route::post('create', '\app\api\controller\AfterSaleController@create');
    Route::get('merchant/list', '\app\api\controller\AfterSaleController@merchantList');
    Route::get('detail/:id', '\app\api\controller\AfterSaleController@detail');
    Route::post('reply/:id', '\app\api\controller\AfterSaleController@reply');
    Route::post('close/:id', '\app\api\controller\AfterSaleController@close');
    Route::post('cancel/:id', '\app\api\controller\AfterSaleController@cancel');
    Route::get(':id/messages', '\app\api\controller\AfterSaleController@messages');
    Route::post(':id/messages', '\app\api\controller\AfterSaleController@sendMessage');
})->middleware(\app\api\middleware\JwtAuth::class);

// 支付相关
Route::group('api/payment', function () {
    Route::post('create', '\app\api\controller\PaymentController@create');
    Route::post('checkStatus/:orderSn', '\app\api\controller\PaymentController@checkStatus');
    // 模拟支付页面
    Route::get('mock/pay', '\app\api\controller\PaymentController@mockPay');
});

// 支付回调（公开）
Route::any('api/payment/callback/alipay', '\app\api\controller\PaymentController@alipayCallback');
Route::any('api/payment/callback/wechat', '\app\api\controller\PaymentController@wechatCallback');
Route::any('api/payment/callback/epay', '\app\api\controller\PaymentController@epayCallback');
Route::any('api/payment/callback/usdt', '\app\api\controller\PaymentController@usdtCallback');
Route::any('api/payment/callback/mock', '\app\api\controller\PaymentController@mockCallback');

// 商家相关（需登录）
Route::group('api/merchant', function () {
    Route::post('apply', '\app\api\controller\MerchantController@apply');
    Route::get('info', '\app\api\controller\MerchantController@info');
    Route::post('upload-image', '\app\api\controller\MerchantController@uploadImage');
    Route::post('update', '\app\api\controller\MerchantController@update');
    Route::get('dashboard', '\app\api\controller\MerchantController@dashboard');
    Route::post('withdraw', '\app\api\controller\MerchantController@withdraw');
    Route::get('orders', '\app\api\controller\MerchantController@orders');
    Route::get('orders/exportCards', '\app\api\controller\MerchantController@exportCards');
    Route::post('manualDeliver', '\app\api\controller\MerchantController@manualDeliver');
    Route::post('shop/close', '\app\api\controller\MerchantController@closeShop');
    Route::post('shop/open', '\app\api\controller\MerchantController@openShop');
})->middleware(\app\api\middleware\JwtAuth::class);

// 限时折扣（商家）
Route::group('api/merchant/flash-sales', function () {
    Route::get('index', '\app\api\controller\FlashSaleController@index');
    Route::post('create', '\app\api\controller\FlashSaleController@create');
    Route::post('stop/:id', '\app\api\controller\FlashSaleController@stop');
    Route::post('delete/:id', '\app\api\controller\FlashSaleController@delete');
})->middleware(\app\api\middleware\JwtAuth::class);

// 商品管理（商家后台）
Route::group('api/goods/manage', function () {
    Route::get('index', '\app\api\controller\GoodsManageController@index');
    Route::get('detail/:id', '\app\api\controller\GoodsManageController@detail');
    Route::post('create', '\app\api\controller\GoodsManageController@create');
    Route::post('update/:id', '\app\api\controller\GoodsManageController@update');
    Route::post('updateStatus/:id', '\app\api\controller\GoodsManageController@updateStatus');
    Route::post('delete/:id', '\app\api\controller\GoodsManageController@delete');
    Route::post('importCards', '\app\api\controller\GoodsManageController@importCards');
    Route::get('cardList', '\app\api\controller\GoodsManageController@cardList');
    Route::post('deleteCard/:id', '\app\api\controller\GoodsManageController@deleteCard');
})->middleware(\app\api\middleware\JwtAuth::class);

// 平台固定分类（无需登录）
Route::get('api/categories/platform', '\app\api\controller\CategoryController@platform');

// 商家分类管理
Route::group('api/merchant/categories', function () {
    Route::get('index', '\app\api\controller\CategoryController@index');
    Route::post('create', '\app\api\controller\CategoryController@create');
    Route::post('update/:id', '\app\api\controller\CategoryController@update');
    Route::post('delete/:id', '\app\api\controller\CategoryController@delete');
})->middleware(\app\api\middleware\JwtAuth::class);

// 商家店铺模板
Route::group('api/merchant/template', function () {
    Route::get('get', '\app\api\controller\MerchantController@getTemplate');
    Route::post('save', '\app\api\controller\MerchantController@saveTemplate');
})->middleware(\app\api\middleware\JwtAuth::class);

// 商品评价（需登录）
Route::group('api/review', function () {
    Route::post('create', '\app\api\controller\ReviewController@create');
    Route::get('myReviews', '\app\api\controller\ReviewController@myReviews');
})->middleware(\app\api\middleware\JwtAuth::class);

// 商品评价（公开）
Route::get('api/review/goodsReviews', '\app\api\controller\ReviewController@goodsReviews');

// ------------------------------------------------------------------------
// 管理后台 API
// ------------------------------------------------------------------------

// 管理员认证（无需登录）
Route::post('admin/api/auth/login', '\app\admin\controller\AuthController@login');
Route::any('admin/api/auth/logout', '\app\admin\controller\AuthController@logout');

Route::group('admin/api', function () {
    // 认证
    Route::get('auth/info', '\app\admin\controller\AuthController@info');

    // 仪表盘 & 统计
    Route::get('dashboard', '\app\admin\controller\DashboardController@index');
    Route::get('dashboard/pendingCounts', '\app\admin\controller\DashboardController@pendingCounts');
    Route::get('dashboard/transactionStats', '\app\admin\controller\DashboardController@transactionStats');
    Route::get('dashboard/merchantStats', '\app\admin\controller\DashboardController@merchantStats');
    Route::get('dashboard/goodsStats', '\app\admin\controller\DashboardController@goodsStats');

    // 商家管理
    Route::get('merchants', '\app\admin\controller\MerchantManageController@index');
    Route::get('merchants/:id', '\app\admin\controller\MerchantManageController@detail');
    Route::post('merchants/audit', '\app\admin\controller\MerchantManageController@audit');
    Route::post('merchants/:id/disable', '\app\admin\controller\MerchantManageController@disable');
    Route::post('merchants/:id/enable', '\app\admin\controller\MerchantManageController@enable');
    Route::post('merchants/:id/loginAs', '\app\admin\controller\MerchantManageController@loginAs');
    Route::post('merchants/:id/remark', '\app\admin\controller\MerchantManageController@updateRemark');

    // 商品管理
    Route::get('goods', '\app\admin\controller\GoodsManageController@index');
    Route::get('goods/:id', '\app\admin\controller\GoodsManageController@detail');
    Route::post('goods/:id/approve', '\app\admin\controller\GoodsManageController@approve');
    Route::post('goods/:id/reject', '\app\admin\controller\GoodsManageController@reject');
    Route::post('goods/:id/offline', '\app\admin\controller\GoodsManageController@offline');

    // 订单管理
    Route::get('orders', '\app\admin\controller\OrderController@index');
    Route::get('orders/:id', '\app\admin\controller\OrderController@detail');
    Route::post('orders/:id/reDeliver', '\app\admin\controller\OrderController@reDeliver');
    Route::post('orders/:id/refund', '\app\admin\controller\OrderController@refund');

    // 用户管理
    Route::get('users', '\app\admin\controller\UserController@index');
    Route::get('users/:id', '\app\admin\controller\UserController@detail');
    Route::post('users/updateStatus', '\app\admin\controller\UserController@updateStatus');

    // 提现管理
    Route::get('withdrawals', '\app\admin\controller\WithdrawalController@list');
    Route::post('withdrawals/audit', '\app\admin\controller\WithdrawalController@audit');
    Route::get('withdrawals/platformBalance', '\app\admin\controller\WithdrawalController@platformBalance');
    Route::get('withdrawals/exportAlipay', '\app\admin\controller\WithdrawalController@exportAlipay');
    Route::get('withdrawals/exportBank', '\app\admin\controller\WithdrawalController@exportBank');

    // 售后/投诉管理
    Route::get('after-sales', '\app\admin\controller\AfterSaleController@index');
    Route::get('after-sales/:id', '\app\admin\controller\AfterSaleController@detail');
    Route::post('after-sales/arbitrate', '\app\admin\controller\AfterSaleController@arbitrate');

    // 运营管理 - 公告
    Route::get('notices', '\app\admin\controller\NoticeController@index');
    Route::post('notices/create', '\app\admin\controller\NoticeController@create');
    Route::post('notices/update/:id', '\app\admin\controller\NoticeController@update');
    Route::post('notices/delete/:id', '\app\admin\controller\NoticeController@delete');

    // 运营管理 - FAQ
    Route::get('faqs', '\app\admin\controller\FaqController@index');
    Route::post('faqs/create', '\app\admin\controller\FaqController@create');
    Route::post('faqs/update/:id', '\app\admin\controller\FaqController@update');
    Route::post('faqs/delete/:id', '\app\admin\controller\FaqController@delete');

    // 运营管理 - 新闻
    Route::get('news', '\app\admin\controller\NewsController@index');
    Route::post('news/create', '\app\admin\controller\NewsController@create');
    Route::post('news/update/:id', '\app\admin\controller\NewsController@update');
    Route::post('news/delete/:id', '\app\admin\controller\NewsController@delete');

    // 充值记录（只读）
    Route::get('recharge', '\app\admin\controller\RechargeController@index');

    // 管理员管理
    Route::get('admins', '\app\admin\controller\AdminManageController@index');
    Route::post('admins/create', '\app\admin\controller\AdminManageController@create');
    Route::post('admins/update/:id', '\app\admin\controller\AdminManageController@update');
    Route::post('admins/toggleStatus/:id', '\app\admin\controller\AdminManageController@toggleStatus');
    Route::post('admins/delete/:id', '\app\admin\controller\AdminManageController@delete');

    // 系统设置
    Route::get('settings', '\app\admin\controller\SettingController@index');
    Route::post('settings/save', '\app\admin\controller\SettingController@save');

    // 佣金费率
    Route::get('fee-rate/global', '\app\admin\controller\FeeRateController@getGlobal');
    Route::post('fee-rate/saveGlobal', '\app\admin\controller\FeeRateController@saveGlobal');
    Route::post('fee-rate/saveRules', '\app\admin\controller\FeeRateController@saveRules');
    Route::get('fee-rate/merchants', '\app\admin\controller\FeeRateController@getMerchants');
    Route::post('fee-rate/saveMerchantRate', '\app\admin\controller\FeeRateController@saveMerchantRate');

    // 买家黑名单 & 白名单
    Route::get('blacklist', '\app\admin\controller\BlacklistController@index');
    Route::post('blacklist/create', '\app\admin\controller\BlacklistController@create');
    Route::post('blacklist/delete/:id', '\app\admin\controller\BlacklistController@delete');
    Route::post('blacklist/toggle/:id', '\app\admin\controller\BlacklistController@toggle');
    Route::get('whitelist', '\app\admin\controller\BlacklistController@whitelist');
    Route::post('whitelist/create', '\app\admin\controller\BlacklistController@createWhitelist');
    Route::get('blacklist/intercepts', '\app\admin\controller\BlacklistController@intercepts');

    // 全平台资金流水
    Route::get('fund-flows', '\app\admin\controller\AdminFundFlowController@index');

    // 结算记录
    Route::get('settlements', '\app\admin\controller\SettlementController@index');
    Route::get('settlements/:id', '\app\admin\controller\SettlementController@detail');

    // 站内信管理
    Route::get('messages', '\app\admin\controller\MessageController@index');
    Route::post('messages/send', '\app\admin\controller\MessageController@send');
    Route::get('messages/merchant-search', '\app\admin\controller\MessageController@merchantSearch');

    // 管理员通知
    Route::get('admin-notices', '\app\admin\controller\AdminNoticeController@index');
    Route::get('admin-notices/unread-count', '\app\admin\controller\AdminNoticeController@unreadCount');
    Route::post('admin-notices/mark-read', '\app\admin\controller\AdminNoticeController@markRead');

})->middleware(\app\admin\middleware\AdminAuth::class);

// 商户站内信
Route::group('api/merchant/messages', function () {
    Route::get('', '\app\api\controller\MerchantMessageController@index');
    Route::get('unread-count', '\app\api\controller\MerchantMessageController@unreadCount');
    Route::post('read', '\app\api\controller\MerchantMessageController@markRead');
    Route::post('delete', '\app\api\controller\MerchantMessageController@delete');
})->middleware(\app\api\middleware\JwtAuth::class);

// ------------------------------------------------------------------------
// 默认路由
// ------------------------------------------------------------------------
Route::get('/', function () {
    return json([
        'code' => 0,
        'msg' => 'welcome',
        'data' => [
            'version' => '1.0.0',
            'name' => '发卡平台 API',
        ]
    ]);
});
