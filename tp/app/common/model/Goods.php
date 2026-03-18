<?php

namespace app\common\model;

use think\Model;

/**
 * 商品模型
 */
class Goods extends Model
{
    protected $table = 'goods';
    protected $pk = 'id';

    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $type = [
        'id' => 'integer',
        'merchant_id' => 'integer',
        'category_id' => 'integer',
        'price' => 'decimal:2',
        'original_price' => 'decimal:2',
        'type' => 'integer',
        'delivery_type' => 'integer',
        'stock' => 'integer',
        'sales_count' => 'integer',
        'status' => 'integer',
        'sort' => 'integer',
        'offline_reason' => 'string',
        'relist_note'    => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'card_send_order'    => 'integer',
        'stock_deduct_type'  => 'integer',
        'stock_display_type' => 'integer',
        'min_buy_qty'        => 'integer',
        'limit_buy_qty'      => 'integer',
        'is_hidden'          => 'integer',
        'stock_warning'      => 'integer',
        'cost_price'         => 'decimal:2',
        'fee_bear'           => 'integer',
        'coupon_disabled'    => 'integer',
        'sort_weight'        => 'integer',
        'query_password'     => 'string',
        'usage_guide'        => 'string',
    ];

    /**
     * 商品类型常量
     */
    const TYPE_ONE_TIME = 1;      // 一次性卡密
    const TYPE_REPEATABLE = 2;    // 重复性商品

    /**
     * 发货类型常量
     */
    const DELIVERY_AUTO = 1;      // 自动发货
    const DELIVERY_MANUAL = 2;    // 手动发货

    /**
     * 商品状态常量
     */
    const STATUS_PENDING = 0;     // 待审核
    const STATUS_ON_SALE = 1;     // 上架
    const STATUS_OFF_SALE = 2;    // 下架
    const STATUS_REJECTED = 3;    // 审核拒绝

    /**
     * 发卡顺序
     */
    const CARD_SEND_ORDER_SEQ    = 1;  // 顺序
    const CARD_SEND_ORDER_RANDOM = 2;  // 随机
    const CARD_SEND_ORDER_CHOOSE = 3;  // 买家选号

    /**
     * 减库存时机
     */
    const STOCK_DEDUCT_ON_PAY   = 1;  // 付款后
    const STOCK_DEDUCT_ON_ORDER = 2;  // 拍下时

    /**
     * 库存展示
     */
    const STOCK_DISPLAY_ACTUAL = 1;  // 实际数量
    const STOCK_DISPLAY_RANGE  = 2;  // 范围描述

    /**
     * 手续费承担方
     */
    const FEE_BEAR_MERCHANT = 0;  // 商家承担
    const FEE_BEAR_BUYER    = 1;  // 买家承担

    /**
     * 仓库状态（不上架）
     */
    const STATUS_WAREHOUSE = 4;

    /**
     * 关联商家
     */
    public function merchant()
    {
        return $this->belongsTo(Merchant::class, 'merchant_id', 'id');
    }

    /**
     * 关联分类
     */
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    /**
     * 关联卡密
     */
    public function cardItems()
    {
        return $this->hasMany(CardItem::class, 'goods_id', 'id');
    }

    /**
     * 关联订单
     */
    public function orders()
    {
        return $this->hasMany(Order::class, 'goods_id', 'id');
    }

    /**
     * 关联评价
     */
    public function reviews()
    {
        return $this->hasMany(GoodsReview::class, 'goods_id', 'id');
    }

    /**
     * 获取库存数量（可用卡密数）
     */
    public function getAvailableStock()
    {
        return CardItem::where('goods_id', $this->id)
            ->where('status', 0)
            ->count();
    }

    /**
     * 获取状态文字
     */
    public function getStatusTextAttr($value, $data)
    {
        return [
            self::STATUS_PENDING => '待审核',
            self::STATUS_ON_SALE => '上架中',
            self::STATUS_OFF_SALE => '已下架',
            self::STATUS_REJECTED => '审核拒绝',
        ][$data['status']] ?? '';
    }

    /**
     * 获取类型文字
     */
    public function getTypeTextAttr($value, $data)
    {
        return [
            self::TYPE_ONE_TIME => '一次性卡密',
            self::TYPE_REPEATABLE => '重复性商品',
        ][$data['type']] ?? '';
    }

    /**
     * 获取发货类型文字
     */
    public function getDeliveryTypeTextAttr($value, $data)
    {
        return [
            self::DELIVERY_AUTO => '自动发货',
            self::DELIVERY_MANUAL => '手动发货',
        ][$data['delivery_type']] ?? '';
    }

    /**
     * 根据库存数返回范围描述
     */
    public function getStockRangeLabel(): string
    {
        $stock = $this->stock ?? 0;
        if ($stock <= 0) return '缺货';
        if ($stock < 10) return '少量';
        if ($stock < 50) return '一般';
        return '充足';
    }
}
