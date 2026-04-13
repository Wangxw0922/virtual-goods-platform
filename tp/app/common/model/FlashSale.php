<?php

namespace app\common\model;

use think\Model;

/**
 * 限时折扣模型
 */
class FlashSale extends Model
{
    protected $table = 'flash_sales';
    protected $pk = 'id';

    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $type = [
        'id'             => 'integer',
        'merchant_id'    => 'integer',
        'goods_id'       => 'integer',
        'original_price' => 'decimal:2',
        'flash_price'    => 'decimal:2',
        'total_stock'    => 'integer',
        'sold_count'     => 'integer',
        'status'         => 'integer',
        'start_at'       => 'datetime',
        'end_at'         => 'datetime',
    ];

    const STATUS_ON = 1;
    const STATUS_OFF = 0;

    public function goods()
    {
        return $this->belongsTo(Goods::class, 'goods_id', 'id');
    }

    public function merchant()
    {
        return $this->belongsTo(Merchant::class, 'merchant_id', 'id');
    }

    /**
     * 检查当前是否有效的限时折扣（适用于下单时）
     */
    public static function getActiveByGoods(int $goodsId): ?self
    {
        $now = date('Y-m-d H:i:s');
        return self::where('goods_id', $goodsId)
            ->where('status', self::STATUS_ON)
            ->where('start_at', '<=', $now)
            ->where('end_at', '>=', $now)
            ->where(function ($q) {
                $q->where('total_stock', 0)->whereOr('sold_count', '<', \think\db\Raw::table('total_stock'));
            })
            ->find();
    }
}
