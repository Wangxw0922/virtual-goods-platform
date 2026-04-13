<?php

namespace app\common\model;

use think\Model;

class AdminNotice extends Model
{
    protected $table = 'admin_notices';
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $type = [
        'id'          => 'integer',
        'type'        => 'integer',
        'merchant_id' => 'integer',
        'goods_id'    => 'integer',
        'is_read'     => 'integer',
    ];

    const TYPE_GOODS_RELIST = 1; // 商品重新上架申请

    public static array $typeLabels = [
        self::TYPE_GOODS_RELIST => '商品重新上架申请',
    ];
}
