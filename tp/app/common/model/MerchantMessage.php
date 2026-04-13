<?php

namespace app\common\model;

use think\Model;

class MerchantMessage extends Model
{
    protected $table = 'merchant_messages';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';
    protected $type = [
        'id'          => 'integer',
        'merchant_id' => 'integer',
        'admin_id'    => 'integer',
        'type'        => 'integer',
        'goods_id'    => 'integer',
        'is_read'     => 'integer',
    ];

    const TYPE_GOODS_OFFLINE         = 1;
    const TYPE_ADMIN_MANUAL          = 2;
    const TYPE_GOODS_APPROVED        = 3;
    const TYPE_GOODS_RELIST_REJECTED = 4;

    public static array $typeLabels = [
        self::TYPE_GOODS_OFFLINE         => '商品下架通知',
        self::TYPE_ADMIN_MANUAL          => '管理员消息',
        self::TYPE_GOODS_APPROVED        => '商品上架通知',
        self::TYPE_GOODS_RELIST_REJECTED => '重新上架审核拒绝',
    ];

    public function goods(): \think\model\relation\BelongsTo
    {
        return $this->belongsTo(Goods::class, 'goods_id');
    }

    public function merchant(): \think\model\relation\BelongsTo
    {
        return $this->belongsTo(Merchant::class, 'merchant_id');
    }

    public function admin(): \think\model\relation\BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}
