# Virtual Goods Platform（多商户发卡平台）

> 多商户虚拟商品自动发卡平台 —— 支持卡密、激活码、账号等数字商品的在线销售与自动交付。

[![PHP](https://img.shields.io/badge/PHP-8.0%2B-blue)](https://www.php.net/)
[![ThinkPHP](https://img.shields.io/badge/ThinkPHP-8.x-orange)](https://www.thinkphp.cn/)
[![Vue](https://img.shields.io/badge/Vue-3.x-brightgreen)](https://vuejs.org/)
[![License](https://img.shields.io/badge/License-Apache%202.0-blue)](tp/LICENSE.txt)

---

## 功能特性

### 买家端
- 商户独立店铺，支持多套店铺模板（简约白 / 暗黑风）
- 商品分类、搜索、优惠券、秒杀活动
- 多种支付方式（微信 / 支付宝 / 虚拟货币 / Mock 测试）
- 付款后自动发货（卡密一次性 / 可重复使用两种模式）
- 订单查询、售后申诉

### 商户端
- 商户注册、资质审核、店铺独立配置
- 商品管理（富文本描述、库存、价格分级）
- 订单管理、售后处理
- 资金流水、提现申请
- 站内消息、公告通知

### 管理端
- 商户审核、禁用、费率配置
- 全站订单、用户、财务监控
- 平台充值、结算管理
- FAQ / 公告 / 新闻发布
- 黑名单管理、操作日志

---

## 技术栈

| 层级 | 技术 |
|------|------|
| 后端框架 | ThinkPHP 8.x (PHP 8.0+) |
| 数据库 | MySQL 5.7+ (InnoDB, utf8mb4) |
| 前端框架 | Vue 3 + Vue Router 5 + Pinia |
| UI 组件 | Element Plus + TailwindCSS 3 |
| 图表 | ECharts 6 |
| 富文本编辑器 | WangEditor 5 |
| 认证 | JWT（前台 API）+ Session（管理后台）|
| 加密 | AES-256-CBC（卡密内容、支付密钥、提现账户）|
| 构建工具 | Vite 7 |

---

## 项目结构

```
virtual-goods-platform/
├── tp/                     # ThinkPHP 8 后端
│   ├── app/
│   │   ├── api/            # 前台 + 商户 API
│   │   │   ├── controller/ # 17 个控制器
│   │   │   └── middleware/ # JWT 认证、跨域、限流
│   │   ├── admin/          # 管理后台 API
│   │   │   ├── controller/ # 17 个控制器
│   │   │   └── middleware/ # Session 认证
│   │   └── common/
│   │       ├── model/      # 30 个数据模型
│   │       ├── service/    # 10 个业务服务类
│   │       ├── payment/    # 多支付驱动（微信/支付宝/Mock）
│   │       ├── event/      # PaymentSuccess 事件
│   │       └── listener/   # 自动发货、邮件通知、余额结算、日志
│   ├── route/app.php       # 全部路由定义
│   ├── public/             # Web 根目录（前端构建产物输出至此）
│   └── .example.env        # 环境变量模板
│
├── vue/                    # Vue 3 多页面前端（MPA）
│   ├── src/
│   │   ├── entries/
│   │   │   ├── index/      # 主站 + 用户中心 + 商品店铺
│   │   │   ├── merchant/   # 商户后台
│   │   │   └── admin/      # 管理后台
│   │   ├── shared/
│   │   │   ├── api/        # Axios 实例 + 各模块 API
│   │   │   ├── components/ # 公共组件
│   │   │   ├── composables/# useConfirm、useToast
│   │   │   ├── stores/     # Pinia 状态管理
│   │   │   └── styles/     # 全局 CSS + CSS Variables
│   │   └── templates/      # 商店模板（template-01 简约白 / template-02 暗黑）
│   ├── index.html          # 主站入口
│   ├── admin.html          # 管理后台入口
│   ├── merchant.html       # 商户后台入口
│   └── vite.config.js
│
└── database/
    └── new-faka.sql        # 完整数据库结构
```

---

## 快速开始

### 环境要求

- PHP 8.0+（推荐 8.1）
- MySQL 5.7+ 或 MariaDB 10.5+
- Composer 2.x
- Node.js 18+
- Web 服务器：Nginx / Apache / phpStudy

### 1. 克隆仓库

```bash
git clone https://github.com/YOUR_USERNAME/virtual-goods-platform.git
cd virtual-goods-platform
```

### 2. 导入数据库

```bash
# ⚠️ 【需修改】将 your_password 替换为你的 MySQL root 密码
mysql -u root -p -e "CREATE DATABASE \`new-faka\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p new-faka < database/new-faka.sql
```

### 3. 配置后端

```bash
cd tp
composer install
cp .example.env .env
```

编辑 `tp/.env`：

```ini
APP_DEBUG = false

# ⚠️ 【需修改】填写你的数据库连接信息
DB_TYPE  = mysql
DB_HOST  = 127.0.0.1
DB_NAME  = new-faka
DB_USER  = root
DB_PASS  = your_password
DB_PORT  = 3306
DB_CHARSET = utf8

DEFAULT_LANG = zh-cn
```

### 4. 构建前端

```bash
cd vue
npm install

# ⚠️ 【需修改】如果部署到线上，先在 vue/.env.production 中设置：
# VITE_API_BASE_URL=https://your-domain.com
npm run build   # 构建产物输出到 tp/public/
```

### 5. 配置 Web 服务器

将网站**根目录**指向 `tp/public/`。

**Nginx 示例（⚠️ 将 `demo.yourdomain.com` 替换为你的实际域名）：**

```nginx
server {
    listen 80;
    server_name demo.yourdomain.com;   # ⚠️ 【需修改】

    root /path/to/virtual-goods-platform/tp/public;  # ⚠️ 【需修改】
    index index.php index.html;

    location / {
        if (!-e $request_filename) {
            rewrite ^(.*)$ /index.php?s=$1 last;
        }
    }

    location ~ \.php$ {
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

**Apache（`.htaccess` 已内置，无需额外配置伪静态）**

### 6. 配置定时任务

```bash
# ⚠️ 【需修改】将路径替换为实际部署路径
* * * * * cd /path/to/virtual-goods-platform/tp && php think cron all
```

定时任务说明：
- 每分钟：关闭超时未支付订单（30 分钟超时）
- 每天 23:55：执行商户结算
- 发货 7 天后：自动确认收货

### 7. 访问

| 路径 | 说明 |
|------|------|
| `/` | 主站 + 用户中心 |
| `/admin` | 管理后台 |
| `/merchant` | 商户后台 |

---

## 支付对接

系统内置多种支付驱动，在管理后台「支付渠道」中配置：

| 渠道 | 说明 |
|------|------|
| `mock` | 开发/测试专用，无需真实支付网关 |
| 微信支付 | Native / JSAPI，需填写商户号和密钥 |
| 支付宝 | PC / H5，需填写 AppID 和私钥 |

**Mock 支付测试：**
1. 管理后台启用 `mock` 支付渠道
2. 下单后访问 `/api/payment/mock/pay?order_sn=ORDER_SN` 模拟支付

---

## 业务流程

```
买家下单 → 创建订单（待支付）
  → 支付成功回调
  → PaymentSuccess 事件触发
      ├── AutoDeliverCard       自动发卡
      ├── SendEmailNotify       发送邮件通知
      ├── IncreaseMerchantBalance  商户余额入账
      ├── IncreaseSalesCount    更新销量
      └── WriteOrderLog         写入操作日志
```

---

## 开发说明

### 后端规范

- Controller 只做参数校验 + Service 调用，不写业务逻辑
- 多表写操作必须使用 `Db::transaction()`
- 所有余额变动同步写入 `fund_flows` 表（不可变审计日志）
- API 统一返回：`{ "code": 0, "msg": "success", "data": {} }`

### 前端开发

```bash
cd vue
npm run dev   # 本地开发服务器，需要后端服务同时运行
npm run build # 构建生产产物 → tp/public/
```

---

## License

[Apache 2.0](tp/LICENSE.txt)
