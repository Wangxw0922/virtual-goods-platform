<?php

namespace app\api\controller;

use app\common\model\Merchant;
use app\common\model\Goods;
use app\common\model\Order;
use app\common\model\CardItem;
use app\common\model\OrderCard;
use app\common\service\MerchantService;
use app\api\middleware\JwtAuth;
use think\App;
use think\facade\Filesystem;
use think\facade\Db;

/**
 * 商家后台控制器
 */
class MerchantController extends ApiController
{
    protected $merchantService;

    public function __construct(App $app, MerchantService $merchantService)
    {
        parent::__construct($app);
        $this->merchantService = $merchantService;
    }

    /**
     * 申请成为商家
     */
    public function apply()
    {
        $userId = $this->request->userId;
        if (!$userId) {
            return $this->error('请先登录', 401);
        }

        $shopName = $this->request->param('shop_name', '');
        $shopSlug = $this->request->param('shop_slug', '');
        $contactQq = $this->request->param('contact_qq', '');
        $contactWechat = $this->request->param('contact_wechat', '');
        $contactPhone = $this->request->param('contact_phone', '');

        if (!$shopName || !$shopSlug) {
            return $this->error('请填写完整的店铺信息');
        }

        try {
            $merchant = $this->merchantService->create($userId, [
                'shop_name' => $shopName,
                'shop_slug' => $shopSlug,
                'contact_qq' => $contactQq,
                'contact_wechat' => $contactWechat,
                'contact_phone' => $contactPhone,
            ]);

            return $this->success($merchant, '申请提交成功，请等待审核');

        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 获取商家信息
     */
    public function info()
    {
        $userId = $this->request->userId;
        if (!$userId) {
            return $this->error('请先登录', 401);
        }

        $merchant = Merchant::where('user_id', $userId)->find();
        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        return $this->success($merchant);
    }

    /**
     * 更新店铺信息
     */
    public function update()
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $data = $this->request->only([
            'shop_name', 'shop_slug', 'shop_logo', 'shop_banner',
            'shop_notice', 'contact_qq', 'contact_wechat', 'contact_phone',
            'contact_email', 'social_weibo', 'custom_btn_text', 'custom_btn_url',
            'show_category', 'show_sales', 'fee_bearer_default',
            'template_id', 'template_config', 'seo_title',
            'seo_keywords', 'seo_description',
        ]);

        try {
            $this->merchantService->update($merchant->id, $data);
            return $this->success([], '保存成功');

        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 上传商家店铺图片
     */
    public function uploadImage()
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $file = $this->request->file('file');
        if (!$file) {
            return $this->error('请选择要上传的图片', 400);
        }

        try {
            // 手动校验文件类型和大小
            $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $ext = strtolower($file->getOriginalExtension() ?: $file->extension());
            
            if (!in_array($ext, $allowedExts, true)) {
                return $this->error('仅支持 jpg, jpeg, png, gif, webp 格式的图片', 400);
            }
            
            if ($file->getSize() > 2 * 1024 * 1024) {
                return $this->error('图片大小不能超过 2MB', 400);
            }

            $path = Filesystem::disk('public')->putFile('uploads/merchant', $file);
            $url = '/storage/' . str_replace('\\', '/', $path);

            return $this->success([
                'path' => $url,
            ], '上传成功');
        } catch (\Exception $e) {
            return $this->error('上传失败: ' . $e->getMessage(), 400);
        }
    }

    /**
     * 商家仪表盘数据
     */
    public function dashboard()
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        if ($merchant->status != Merchant::STATUS_NORMAL) {
            return $this->error('您的店铺尚未通过审核');
        }

        $stats = $this->merchantService->getStatistics($merchant->id, 'today');

        // 最近10笔订单
        $recentOrders = Order::where('merchant_id', $merchant->id)
            ->with(['goods'])
            ->order('id', 'desc')
            ->limit(10)
            ->select()
            ->each(function ($order) {
                $order->goods_name = $order->goods->name ?? '-';
                $order->amount = $order->pay_amount;
                return $order;
            });

        return $this->success([
            'merchant' => $merchant,
            'stats' => $stats,
            'orders' => $recentOrders,
        ]);
    }

    /**
     * 商家订单列表
     */
    public function orders()
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $status = $this->request->param('status', '');
        $keyword = $this->request->param('keyword', '');
        $cardContent = $this->request->param('card_content', '');
        $startDate = $this->request->param('start_date', '');
        $endDate = $this->request->param('end_date', '');
        $pageSize = $this->request->param('page_size', 20);

        $query = Order::where('merchant_id', $merchant->id);

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('order_sn', 'like', '%' . $keyword . '%')
                  ->whereOr('buyer_email', 'like', '%' . $keyword . '%');
            });
        }

        // 卡密反查：通过 order_cards → card_items 反向查找订单
        if ($cardContent) {
            $orderIds = OrderCard::alias('oc')
                ->join('card_items ci', 'oc.card_item_id = ci.id')
                ->where(function ($q) use ($cardContent) {
                    $q->where('ci.card_no', 'like', '%' . $cardContent . '%')
                      ->whereOr('ci.card_secret', 'like', '%' . $cardContent . '%');
                })
                ->column('oc.order_id');
            if (empty($orderIds)) {
                return $this->success([
                    'data' => [],
                    'pagination' => ['total' => 0, 'current_page' => 1, 'per_page' => $pageSize],
                ]);
            }
            $query->whereIn('id', $orderIds);
        }

        if ($startDate) {
            $query->where('created_at', '>=', $startDate . ' 00:00:00');
        }

        if ($endDate) {
            $query->where('created_at', '<=', $endDate . ' 23:59:59');
        }

        $orders = $query->with(['goods', 'orderCards.cardItem'])
            ->order('id', 'desc')
            ->paginate($pageSize);

        return $this->paginate($orders);
    }

    /**
     * 导出已发卡密（CSV）
     */
    public function exportCards()
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();
        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $orderId = $this->request->param('order_id', 0);

        $query = OrderCard::alias('oc')
            ->join('orders o', 'oc.order_id = o.id')
            ->join('card_items ci', 'oc.card_item_id = ci.id')
            ->where('o.merchant_id', $merchant->id);

        if ($orderId) {
            $query->where('oc.order_id', $orderId);
        }

        $rows = $query->field('o.order_sn, ci.card_no, ci.card_secret, oc.created_at')->select();

        $lines = ["订单号,卡号,卡密,发卡时间"];
        foreach ($rows as $row) {
            $lines[] = implode(',', [
                $row['order_sn'],
                $row['card_no'],
                $row['card_secret'] ?? '',
                $row['created_at'],
            ]);
        }

        $csv = implode("\n", $lines);
        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="cards_' . date('YmdHis') . '.csv"',
        ]);
    }

    /**
     * 手动发货
     */
    public function manualDeliver()
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $orderId = $this->request->param('order_id', 0);
        $cardText = $this->request->param('card_no', '');
        $remark = $this->request->param('remark', '');

        if (!$orderId || !$cardText) {
            return $this->error('请填写发货信息');
        }

        $order = Order::where('id', $orderId)
            ->where('merchant_id', $merchant->id)
            ->find();

        if (!$order) {
            return $this->error('订单不存在');
        }

        if ($order->status != Order::STATUS_PAID) {
            return $this->error('订单状态不正确，无法发货');
        }

        if ($order->deliver_type != Goods::DELIVERY_MANUAL) {
            return $this->error('该订单不是手动发货类型');
        }

        Db::startTrans();
        try {
            // 解析卡密文本（每行一条）
            $lines = preg_split('/\r\n|\r|\n/', trim($cardText));
            $lines = array_filter($lines);

            if (count($lines) < $order->quantity) {
                throw new \Exception('卡密数量不足，需要 ' . $order->quantity . ' 条');
            }

            foreach ($lines as $index => $line) {
                if ($index >= $order->quantity) break;

                $line = trim($line);
                $parts = explode(',', $line, 2);
                $cardNo = trim($parts[0]);
                $cardSecret = isset($parts[1]) ? trim($parts[1]) : '';

                // 创建卡密记录
                $cardItem = new CardItem();
                $cardItem->goods_id = $order->goods_id;
                $cardItem->goods_type = $order->goods->type ?? 1;
                $cardItem->card_no = $this->encryptCard($cardNo);
                $cardItem->card_secret = $cardSecret ? $this->encryptCard($cardSecret) : '';
                $cardItem->status = CardItem::STATUS_SOLD;
                $cardItem->order_id = $order->id;
                $cardItem->sold_at = date('Y-m-d H:i:s');
                $cardItem->save();

                // 创建订单卡密关联
                $orderCard = new OrderCard();
                $orderCard->order_id = $order->id;
                $orderCard->card_item_id = $cardItem->id;
                $orderCard->save();
            }

            // 更新订单状态
            $order->status = Order::STATUS_DELIVERED;
            $order->delivered_at = date('Y-m-d H:i:s');
            $order->remark = $remark ?: $order->remark;
            $order->save();

            Db::commit();

            return $this->success([], '发货成功');

        } catch (\Exception $e) {
            Db::rollback();
            return $this->error($e->getMessage());
        }
    }

    /**
     * 获取店铺模板配置
     *
     * 优先从 merchants.template_config 字段读取（该字段在 Merchant 模型中已定义为 array 类型）。
     * 若字段为空，则返回内置默认值。
     */
    public function getTemplate()
    {
        $userId = $this->request->userId;
        if (!$userId) {
            return $this->error('请先登录', 401);
        }

        $merchant = Merchant::where('user_id', $userId)->find();
        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        // 内置默认模板配置
        $default = [
            'template'       => 'default',
            'primary_color'  => '#409EFF',
            'bg_color'       => '#ffffff',
            'banner_enabled' => true,
            'banner_text'    => '欢迎光临 XX 店',
            'banner_image'   => '',
            'layout'         => 'grid',
        ];

        // template_config 字段已由模型自动转为数组，为空时使用默认值
        $config = !empty($merchant->template_config)
            ? array_merge($default, (array) $merchant->template_config)
            : $default;

        return $this->success($config);
    }

    /**
     * 保存店铺模板配置
     *
     * 将前端传入的配置合并后写入 merchants.template_config 字段。
     * 支持部分更新：只传需要修改的字段即可，其余字段保留原值。
     *
     * 接收参数（均可选）：
     *   template       - 模板标识，如 "default" / "classic" / "minimal"
     *   primary_color  - 主题色，如 "#409EFF"
     *   banner_enabled - 是否启用横幅，布尔值
     *   layout         - 布局方式，如 "grid" / "list"
     */
    public function saveTemplate()
    {
        $userId = $this->request->userId;
        if (!$userId) {
            return $this->error('请先登录', 401);
        }

        $merchant = Merchant::where('user_id', $userId)->find();
        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        // 只允许更新白名单内的字段，防止任意字段写入
        $allowedKeys = [
            'template',
            'primary_color',
            'bg_color',
            'banner_enabled',
            'banner_text',
            'banner_image',
            'layout',
        ];
        $input = $this->request->only($allowedKeys);

        if (array_key_exists('show_notice', $this->request->param())) {
            $input['banner_enabled'] = $this->request->param('show_notice');
        }

        if (empty($input)) {
            return $this->error('没有提交任何有效的配置项');
        }

        // 对各字段做基础类型校验
        if (isset($input['template']) && !is_string($input['template'])) {
            return $this->error('template 参数格式错误');
        }

        if (isset($input['primary_color'])) {
            // 简单校验十六进制颜色值
            if (!preg_match('/^#[0-9A-Fa-f]{3}([0-9A-Fa-f]{3})?$/', $input['primary_color'])) {
                return $this->error('primary_color 格式错误，请使用十六进制颜色值（如 #409EFF）');
            }
        }

        if (isset($input['bg_color'])) {
            if (!preg_match('/^#[0-9A-Fa-f]{3}([0-9A-Fa-f]{3})?$/', $input['bg_color'])) {
                return $this->error('bg_color 格式错误，请使用十六进制颜色值（如 #FFFFFF）');
            }
        }

        if (isset($input['banner_enabled'])) {
            // 接受字符串 "true"/"false" 或布尔值
            $input['banner_enabled'] = filter_var($input['banner_enabled'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($input['banner_enabled'] === null) {
                return $this->error('banner_enabled 参数格式错误，请传 true 或 false');
            }
        }

        if (isset($input['layout']) && !in_array($input['layout'], ['grid', 'list'], true)) {
            return $this->error('layout 只支持 "grid" 或 "list"');
        }

        if (isset($input['banner_text']) && !is_string($input['banner_text'])) {
            return $this->error('banner_text 参数格式错误');
        }

        if (isset($input['banner_image']) && !is_string($input['banner_image'])) {
            return $this->error('banner_image 参数格式错误');
        }

        // 与现有配置合并后保存
        $existing = !empty($merchant->template_config) ? (array) $merchant->template_config : [];
        $merged   = array_merge($existing, $input);

        $merchant->template_config = $merged;
        $merchant->save();

        return $this->success(['config' => $merged], '模板配置保存成功');
    }

    /**
     * 一键打烊
     */
    public function closeShop()
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();
        if (!$merchant) return $this->error('您还不是商家');

        $reason = $this->request->param('reason', '');
        $merchant->is_closed = 1;
        $merchant->closed_reason = $reason;
        $merchant->save();
        return $this->success([], '已打烊');
    }

    /**
     * 恢复营业
     */
    public function openShop()
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();
        if (!$merchant) return $this->error('您还不是商家');

        $merchant->is_closed = 0;
        $merchant->closed_reason = '';
        $merchant->save();
        return $this->success([], '已恢复营业');
    }

    /**
     * 卡密加密
     */
    protected function encryptCard(string $data): string
    {
        $key = env('CARD_ENCRYPTION_KEY', 'default_key_123456');
        $iv = openssl_random_pseudo_bytes(16);
        $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        return base64_encode($iv . $encrypted);
    }
}
