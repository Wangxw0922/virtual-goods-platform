<?php

namespace app\api\controller;

use app\common\model\Goods;
use app\common\model\CardItem;
use app\common\service\AdminNoticeService;
use think\facade\Db;
use think\exception\ValidateException;

/**
 * 商品管理控制器（商家后台）
 */
class GoodsManageController extends ApiController
{
    /**
     * 商品列表
     */
    public function index()
    {
        $userId = $this->request->userId;
        $merchant = \app\common\model\Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $status = $this->request->param('status', '');
        $keyword = $this->request->param('keyword', '');

        $query = Goods::where('merchant_id', $merchant->id);

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($keyword) {
            $query->where('name', 'like', '%' . $keyword . '%');
        }

        $goods = $query->order('id', 'desc')->paginate(20);

        return $this->paginate($goods);
    }

    /**
     * 创建商品
     */
    public function create()
    {
        $userId = $this->request->userId;
        $merchant = \app\common\model\Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $data = $this->request->only([
            'category_id', 'name', 'description', 'cover_image',
            'price', 'original_price', 'type', 'delivery_type',
            'seo_title', 'seo_keywords', 'seo_description',
            'card_send_order', 'stock_deduct_type', 'stock_display_type',
            'min_buy_qty', 'limit_buy_qty', 'is_hidden',
            'stock_warning', 'cost_price', 'fee_bear',
            'coupon_disabled', 'sort_weight', 'query_password',
            'usage_guide',
            'save_to_warehouse',
        ]);

        // 参数验证
        if (!$data['name'] || !$data['price']) {
            return $this->error('请填写商品名称和价格');
        }

        Db::startTrans();
        try {
            $goods = new Goods();
            $goods->merchant_id = $merchant->id;
            $goods->category_id = $data['category_id'] ?? null;
            $goods->name = $data['name'];
            $goods->description = $data['description'] ?? '';
            $goods->cover_image = $data['cover_image'] ?? '';
            $goods->price = $data['price'];
            $goods->original_price = $data['original_price'] ?? $data['price'];
            $goods->type = $data['type'] ?? Goods::TYPE_ONE_TIME;
            $goods->delivery_type = $data['delivery_type'] ?? Goods::DELIVERY_AUTO;
            $goods->card_send_order    = (int)($data['card_send_order']    ?? Goods::CARD_SEND_ORDER_SEQ);
            $goods->stock_deduct_type  = (int)($data['stock_deduct_type']  ?? Goods::STOCK_DEDUCT_ON_PAY);
            $goods->stock_display_type = (int)($data['stock_display_type'] ?? Goods::STOCK_DISPLAY_ACTUAL);
            $goods->min_buy_qty        = max(1, (int)($data['min_buy_qty']   ?? 1));
            $goods->limit_buy_qty      = max(0, (int)($data['limit_buy_qty'] ?? 0));
            $goods->is_hidden          = (int)($data['is_hidden']          ?? 0);
            $goods->stock_warning      = max(0, (int)($data['stock_warning'] ?? 0));
            $goods->cost_price         = max(0, (float)($data['cost_price'] ?? 0));
            $goods->fee_bear           = (int)($data['fee_bear']           ?? Goods::FEE_BEAR_MERCHANT);
            $goods->coupon_disabled    = (int)($data['coupon_disabled']    ?? 0);
            $goods->sort_weight        = (int)($data['sort_weight']        ?? 0);
            $goods->query_password     = trim($data['query_password']      ?? '');
            $goods->usage_guide        = $data['usage_guide']              ?? '';
            $goods->status = !empty($data['save_to_warehouse'])
                ? Goods::STATUS_WAREHOUSE
                : Goods::STATUS_PENDING;
            $goods->save();

            Db::commit();
            return $this->success($goods, '商品提交成功，请等待审核');

        } catch (\Exception $e) {
            Db::rollback();
            return $this->error($e->getMessage());
        }
    }

    /**
     * 更新商品
     */
    public function update($id)
    {
        $userId = $this->request->userId;
        $merchant = \app\common\model\Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $goods = Goods::where('id', $id)->where('merchant_id', $merchant->id)->find();
        if (!$goods) {
            return $this->error('商品不存在');
        }

        $data = $this->request->only([
            'category_id', 'name', 'description', 'cover_image',
            'price', 'original_price', 'type', 'delivery_type',
            'seo_title', 'seo_keywords', 'seo_description',
            'card_send_order', 'stock_deduct_type', 'stock_display_type',
            'min_buy_qty', 'limit_buy_qty', 'is_hidden',
            'stock_warning', 'cost_price', 'fee_bear',
            'coupon_disabled', 'sort_weight', 'query_password',
            'usage_guide',
        ]);

        foreach ($data as $key => $value) {
            if ($value !== null) {
                $goods->$key = $value;
            }
        }

        $goods->card_send_order    = (int)($data['card_send_order']    ?? $goods->card_send_order);
        $goods->stock_deduct_type  = (int)($data['stock_deduct_type']  ?? $goods->stock_deduct_type);
        $goods->stock_display_type = (int)($data['stock_display_type'] ?? $goods->stock_display_type);
        $goods->min_buy_qty        = max(1, (int)($data['min_buy_qty']   ?? $goods->min_buy_qty));
        $goods->limit_buy_qty      = max(0, (int)($data['limit_buy_qty'] ?? $goods->limit_buy_qty));
        $goods->is_hidden          = (int)($data['is_hidden']          ?? $goods->is_hidden);
        $goods->stock_warning      = max(0, (int)($data['stock_warning'] ?? $goods->stock_warning));
        $goods->cost_price         = max(0, (float)($data['cost_price'] ?? $goods->cost_price));
        $goods->fee_bear           = (int)($data['fee_bear']           ?? $goods->fee_bear);
        $goods->coupon_disabled    = (int)($data['coupon_disabled']    ?? $goods->coupon_disabled);
        $goods->sort_weight        = (int)($data['sort_weight']        ?? $goods->sort_weight);
        $goods->query_password     = isset($data['query_password']) ? trim($data['query_password']) : $goods->query_password;
        $goods->usage_guide        = $data['usage_guide']              ?? $goods->usage_guide;

        // 修改后重新进入审核状态
        if ($goods->status == Goods::STATUS_ON_SALE) {
            $goods->status = Goods::STATUS_PENDING;
        }

        $goods->save();

        return $this->success($goods, '保存成功');
    }

    /**
     * 删除商品
     */
    public function delete($id)
    {
        $userId = $this->request->userId;
        $merchant = \app\common\model\Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $goods = Goods::where('id', $id)->where('merchant_id', $merchant->id)->find();
        if (!$goods) {
            return $this->error('商品不存在');
        }

        $goods->delete();

        return $this->success([], '删除成功');
    }

    /**
     * 商品详情
     */
    public function detail($id)
    {
        $userId = $this->request->userId;
        $merchant = \app\common\model\Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $goods = Goods::with('category')->where('id', $id)->where('merchant_id', $merchant->id)->find();
        if (!$goods) {
            return $this->error('商品不存在');
        }

        return $this->success($goods);
    }

    /**
     * 更新商品状态
     * - status=1: 商户上架（需当前 status=2）
     * - status=2: 商户下架（需当前 status=1）
     * - status=0: 商户申请重新上架（需当前 status=2，重置为待审核）
     */
    public function updateStatus($id)
    {
        $userId   = $this->request->userId;
        $merchant = \app\common\model\Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $goods = Goods::where('id', $id)->where('merchant_id', $merchant->id)->find();
        if (!$goods) {
            return $this->error('商品不存在');
        }

        $status = (int) $this->request->param('status', -1);

        // 申请重新上架
        if ($status === 0) {
            // 已在审核中，禁止重复提交
            if ($goods->status === Goods::STATUS_PENDING) {
                return $this->error('商品正在审核中，请勿重复提交');
            }
            // 只有已下架(2)或仓库中(4)的商品可提交审核
            if (!in_array($goods->status, [Goods::STATUS_OFF_SALE, Goods::STATUS_WAREHOUSE], true)) {
                return $this->error('只有已下架或仓库中的商品才能提交审核');
            }
            // relist_note 仅对下架商品（status=2）必填；仓库商品直接提审不需要
            if ($goods->status === Goods::STATUS_OFF_SALE) {
                $relistNote = trim($this->request->param('relist_note', ''));
                if (empty($relistNote)) {
                    return $this->error('请填写针对下架原因的改动说明');
                }
                $goods->relist_note = $relistNote;
            }
            $goods->status = Goods::STATUS_PENDING;
            $goods->save();

            // 通知管理员（无论是下架重新上架还是仓库首次提审，均发通知）
            try {
                (new AdminNoticeService())->createRelistNotice(
                    $merchant->id,
                    (int) $goods->id,
                    $goods->name,
                    $merchant->shop_name
                );
            } catch (\Exception $e) {
                // 通知失败不影响主流程
            }

            return $this->success([], '已提交审核，等待管理员审核');
        }

        // 普通上下架：只允许 1 或 2
        if (!in_array($status, [1, 2], true)) {
            return $this->error('无效的状态值');
        }

        // 上架：需当前已审核（status=1 或 2）
        if ($status === 1 && !in_array($goods->status, [1, 2], true)) {
            return $this->error('商品尚未审核通过，无法上架');
        }

        $goods->status = $status;
        $goods->save();

        return $this->success([], $status === 1 ? '上架成功' : '下架成功');
    }

    /**
     * 批量导入卡密
     */
    public function importCards()
    {
        $userId = $this->request->userId;
        $merchant = \app\common\model\Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $goodsId = $this->request->param('goods_id', 0);
        $cardsText = $this->request->param('cards_text', '');

        if (!$goodsId) {
            return $this->error('请选择商品');
        }

        $goods = Goods::where('id', $goodsId)->where('merchant_id', $merchant->id)->find();
        if (!$goods) {
            return $this->error('商品不存在');
        }

        // 解析卡密文本
        $lines = preg_split('/\r\n|\r|\n/', trim($cardsText));
        $lines = array_filter($lines);

        if (empty($lines)) {
            return $this->error('请输入卡密内容');
        }

        $success = 0;
        $skipped = 0;

        Db::startTrans();
        try {
            foreach ($lines as $line) {
                $line = trim($line);

                // 检查是否已存在（防止重复导入）
                $exists = CardItem::where('goods_id', $goodsId)
                    ->where('card_no', $this->encrypt($line))
                    ->count() > 0;

                if ($exists) {
                    $skipped++;
                    continue;
                }

                $cardItem = new CardItem();
                $cardItem->goods_id = $goodsId;
                $cardItem->goods_type = $goods->type;
                $cardItem->card_no = $this->encrypt($line);
                $cardItem->status = CardItem::STATUS_UNSOLD;
                $cardItem->save();

                $success++;
            }

            // 更新商品库存
            $stock = CardItem::where('goods_id', $goodsId)
                ->where('status', CardItem::STATUS_UNSOLD)
                ->count();
            $goods->stock = $stock;
            $goods->save();

            Db::commit();

            return $this->success([
                'success' => $success,
                'skipped' => $skipped,
            ], "导入完成：成功 {$success} 条，跳过 {$skipped} 条");

        } catch (\Exception $e) {
            Db::rollback();
            return $this->error($e->getMessage());
        }
    }

    /**
     * AES 加密
     */
    protected function encrypt(string $data): string
    {
        $key = env('CARD_ENCRYPTION_KEY', 'default_key_123456');
        $iv = openssl_random_pseudo_bytes(16);
        $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        return base64_encode($iv . $encrypted);
    }

    /**
     * 卡密列表
     */
    public function cardList()
    {
        $userId = $this->request->userId;
        $merchant = \app\common\model\Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        $goodsId = $this->request->param('goods_id', '');
        $status = $this->request->param('status', '');
        $pageSize = $this->request->param('page_size', 20);

        // 获取商家所有商品ID
        $goodsIds = Goods::where('merchant_id', $merchant->id)->column('id');

        if (empty($goodsIds)) {
            return $this->paginate([]);
        }

        $query = CardItem::whereIn('goods_id', $goodsIds);

        if ($goodsId !== '') {
            $query->where('goods_id', $goodsId);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $cards = $query->with(['goods' => function($q) {
                $q->field('id, name');
            }])
            ->order('id', 'desc')
            ->paginate($pageSize);

        // 解密卡密内容
        foreach ($cards as &$card) {
            if ($card['card_no']) {
                $card['card_no'] = $this->decrypt($card['card_no']);
            }
            if ($card['card_secret']) {
                $card['card_secret'] = $this->decrypt($card['card_secret']);
            }
        }

        return $this->paginate($cards);
    }

    /**
     * 删除单条卡密
     */
    public function deleteCard($id)
    {
        $userId = $this->request->userId;
        $merchant = \app\common\model\Merchant::where('user_id', $userId)->find();

        if (!$merchant) {
            return $this->error('您还不是商家');
        }

        // 确保卡密属于该商家的商品
        $goodsIds = Goods::where('merchant_id', $merchant->id)->column('id');
        $card = CardItem::whereIn('goods_id', $goodsIds)->where('id', $id)->find();

        if (!$card) {
            return $this->error('卡密不存在');
        }

        if ($card->status == CardItem::STATUS_SOLD) {
            return $this->error('已售出的卡密不能删除');
        }

        Db::startTrans();
        try {
            $card->delete();

            // 更新商品库存
            $goods = Goods::find($card->goods_id);
            if ($goods) {
                $goods->stock = CardItem::where('goods_id', $goods->id)
                    ->where('status', CardItem::STATUS_UNSOLD)
                    ->count();
                $goods->save();
            }

            Db::commit();
            return $this->success([], '删除成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error($e->getMessage());
        }
    }

    /**
     * AES 解密
     */
    protected function decrypt(string $data): string
    {
        $key = env('CARD_ENCRYPTION_KEY', 'default_key_123456');

        // 兼容两种加密格式
        $decoded = base64_decode($data);

        // 检查是否是新的加密格式（IV + encrypted_data）
        if (strlen($decoded) > 16) {
            $iv = substr($decoded, 0, 16);
            $encrypted = substr($decoded, 16);
            $decrypted = openssl_decrypt($encrypted, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
            if ($decrypted !== false) {
                return $decrypted;
            }
        }

        // 尝试旧格式（纯 base64 的加密数据）
        try {
            $encrypted = base64_decode($data);
            if ($encrypted === false) {
                return $data;
            }
            // 尝试使用零 IV 解密（旧格式）
            $iv = str_repeat("\0", 16);
            $decrypted = openssl_decrypt($encrypted, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
            return $decrypted !== false ? $decrypted : $data;
        } catch (\Exception $e) {
            return $data;
        }
    }
}
