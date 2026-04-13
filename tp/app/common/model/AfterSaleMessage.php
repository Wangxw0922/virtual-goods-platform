<?php

namespace app\common\model;

use think\Model;

/**
 * 售后协商消息模型
 */
class AfterSaleMessage extends Model
{
    protected $table = 'after_sale_messages';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $type = [
        'id'            => 'integer',
        'after_sale_id' => 'integer',
        'sender_type'   => 'integer',
        'sender_id'     => 'integer',
        'images'        => 'array',
    ];

    const SENDER_BUYER = 1;
    const SENDER_MERCHANT = 2;
    const SENDER_ADMIN = 3;

    public function afterSale()
    {
        return $this->belongsTo(AfterSale::class, 'after_sale_id', 'id');
    }
}
