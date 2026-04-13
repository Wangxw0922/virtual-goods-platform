<?php

namespace app\common\service;

use app\common\model\AdminNotice;
use app\common\model\Merchant;

class AdminNoticeService
{
    /**
     * 商户申请重新上架时创建管理员通知
     */
    public function createRelistNotice(int $merchantId, int $goodsId, string $goodsName, string $shopName): void
    {
        AdminNotice::create([
            'type'        => AdminNotice::TYPE_GOODS_RELIST,
            'merchant_id' => $merchantId,
            'goods_id'    => $goodsId,
            'title'       => "商家「{$shopName}」申请重新上架商品「{$goodsName}」",
            'content'     => "商家已提交重新上架申请，请前往商品管理进行审核。",
            'is_read'     => 0,
        ]);
    }

    /**
     * 获取管理员通知列表（分页）
     */
    public function getList(int $page, int $pageSize, int $isRead = -1): array
    {
        $query = AdminNotice::alias('n')
            ->leftJoin('merchants m', 'n.merchant_id = m.id')
            ->leftJoin('goods g', 'n.goods_id = g.id')
            ->field([
                'n.id', 'n.type', 'n.merchant_id', 'n.goods_id',
                'n.title', 'n.content', 'n.is_read', 'n.created_at',
                'm.shop_name',
                'g.name as goods_name',
            ])
            ->order('n.id', 'desc');

        if ($isRead >= 0) {
            $query->where('n.is_read', $isRead);
        }

        $paginator = $query->paginate(['list_rows' => $pageSize, 'page' => $page]);

        $items = $paginator->items();
        $list = array_map(function ($item) {
            $row = is_array($item) ? $item : $item->toArray();
            $row['type_label'] = AdminNotice::$typeLabels[$row['type']] ?? '';
            return $row;
        }, is_array($items) ? $items : $items->toArray());

        return [
            'list'      => $list,
            'total'     => $paginator->total(),
            'page'      => $page,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 获取未读数量
     */
    public function getUnreadCount(): int
    {
        return AdminNotice::where('is_read', 0)->count();
    }

    /**
     * 标记已读（ids 为空时全部标记）
     */
    public function markRead(array $ids = []): void
    {
        $query = AdminNotice::where('is_read', 0);
        if (!empty($ids)) {
            $query->whereIn('id', $ids);
        }
        $query->update(['is_read' => 1]);
    }
}
