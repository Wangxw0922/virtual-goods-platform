# 发卡平台后端 API (ThinkPHP 8)

## 项目结构

```
tp/
├── app/
│   ├── api/                    # 前台 API
│   │   ├── controller/         # API 控制器
│   │   ├── middleware/         # API 中间件
│   │   └── ApiResponse.php     # 统一响应 Trait
│   ├── admin/                  # 管理后台 API
│   │   ├── controller/
│   │   └── middleware/
│   └── common/                 # 公共模块
│       ├── model/              # 数据模型（26 个）
│       ├── service/            # 业务服务层（9 个）
│       ├── payment/            # 支付网关驱动（4 个）
│       ├── event/              # 事件定义
│       └── listener/           # 事件监听器（5 个）
├── config/                     # 配置文件
├── route/
│   └── app.php                # 路由配置
├── command/
│   └── Cron.php               # 定时任务
└── .env                       # 环境配置
```

## 快速开始

### 1. 安装依赖

```bash
cd tp
composer install
```

### 2. 配置数据库

编辑 `.env` 文件：

```env
APP_DEBUG = true
DB_TYPE = mysql
DB_HOST = 127.0.0.1
DB_NAME = new-faka
DB_USER = root
DB_PASS = your_password
DB_PORT = 3306
DB_CHARSET = utf8mb4
```

### 3. 导入数据库

```bash
mysql -u root -p new-faka < ../database/faka_platform.sql
```

### 4. 设置权限

```bash
chmod -R 777 runtime/
chmod -R 777 public/
```

### 5. 启动服务

```bash
php think run
```

访问 `http://localhost:8000`

## 核心功能

### 已创建的数据模型（26 个）

| 模型 | 说明 |
|------|------|
| User | 用户 |
| Admin | 管理员 |
| Merchant | 商家 |
| Goods | 商品 |
| Category | 分类 |
| CardItem | 卡密 |
| Order | 订单 |
| OrderCard | 订单卡密关联 |
| PaymentLog | 支付记录 |
| Settlement | 结算记录 |
| Withdrawal | 提现申请 |
| AfterSale | 售后/投诉 |
| Coupon | 优惠券 |
| CouponUse | 优惠券使用记录 |
| FundFlow | 资金流水 |
| GoodsReview | 商品评价 |
| ShopTemplate | 店铺模板 |
| Notice | 公告通知 |
| Faq | 常见问题 |
| BannedGood | 禁售商品 |
| News | 新闻 |
| Setting | 网站配置 |
| OperationLog | 操作日志 |
| LoginLog | 登录日志 |
| RechargeOrder | 充值订单 |
| BuyerBlacklist | 买家黑名单 |

### 已创建的服务层（9 个）

| 服务 | 功能 |
|------|------|
| OrderService | 订单创建、取消、超时关闭、自动确认 |
| PaymentService | 支付处理、回调验证、退款 |
| CardService | 自动发货、手动发货、卡密加密 |
| MerchantService | 商家管理、审核、提现 |
| SettlementService | 夜间自动结算 |
| CouponService | 优惠券生成、验证、使用 |
| AfterSaleService | 售后处理、仲裁 |
| NotifyService | 邮件通知 |

### 支付网关（4 个）

- AlipayDriver - 支付宝
- WechatPayDriver - 微信支付
- EpayDriver - 易支付
- UsdtDriver - USDT

### API 接口

#### 前台 API

```
POST   /api/auth/login              登录
POST   /api/auth/register           注册
GET    /api/goods/index             商品列表
GET    /api/goods/detail/:id        商品详情
POST   /api/order/create            创建订单
GET    /api/order/myOrders          我的订单
POST   /api/payment/create          创建支付
POST   /api/merchant/apply          申请商家
```

#### 管理后台 API

```
POST   /admin/api/auth/login        管理员登录
GET    /admin/api/dashboard         仪表盘
GET    /admin/api/merchants         商家列表
POST   /admin/api/merchants/audit   审核商家
GET    /admin/api/goods             商品列表
POST   /admin/api/goods/:id/approve 审核通过
```

## 定时任务

```bash
# 每分钟执行
* * * * * cd /path/to/tp && php think cron all
```

## 下一步

1. 运行 `composer install` 安装依赖
2. 导入数据库 SQL 文件
3. 配置支付参数
4. 开发前端 Vue 应用
