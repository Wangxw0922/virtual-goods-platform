<?php

namespace app\common\service;

use app\common\model\MerchantMessage;
use app\common\model\Merchant;

class MerchantMessageService
{
    /**
     * 创建商品下架通知（在 Db::transaction 内部调用）
     */
    public function createOfflineNotice(
        int $merchantId,
        int $adminId,
        string $goodsName,
        int $goodsId,
        string $reason
    ): void {
        MerchantMessage::create([
            'merchant_id' => $merchantId,
            'admin_id'    => $adminId,
            'type'        => MerchantMessage::TYPE_GOODS_OFFLINE,
            'title'       => "您的商品「{$goodsName}」已被管理员下架",
            'content'     => '您好，您的商品已被下架，请查看下架原因并处理。',
            'reason'      => $reason,
            'goods_id'    => $goodsId,
        ]);
    }

    /**
     * 管理员手动发送站内信
     */
    public function sendManualMessage(
        int $merchantId,
        int $adminId,
        string $title,
        string $content
    ): void {
        $merchant = Merchant::find($merchantId);
        if (!$merchant || $merchant->status !== 1) {
            throw new \think\exception\ValidateException('商户不存在或状态异常');
        }

        MerchantMessage::create([
            'merchant_id' => $merchantId,
            'admin_id'    => $adminId,
            'type'        => MerchantMessage::TYPE_ADMIN_MANUAL,
            'title'       => $title,
            'content'     => $content,
            'reason'      => null,
            'goods_id'    => null,
        ]);
    }

    /**
     * 获取管理员已发消息列表（分页）
     */
    public function getAdminMessageList(int $page, int $pageSize, int $merchantId = 0, int $type = 0): array
    {
        $query = MerchantMessage::alias('m')
            ->leftJoin('merchants mc', 'm.merchant_id = mc.id')
            ->leftJoin('admins a', 'm.admin_id = a.id')
            ->leftJoin('goods g', 'm.goods_id = g.id')
            ->field([
                'm.id', 'm.type', 'm.merchant_id', 'm.admin_id',
                'm.title', 'm.content', 'm.reason', 'm.goods_id',
                'm.is_read', 'm.created_at',
                'mc.shop_name as merchant_name',
                'a.username as admin_name',
                'g.name as goods_name',
            ])
            ->order('m.id', 'desc');

        if ($merchantId) {
            $query->where('m.merchant_id', $merchantId);
        }
        if ($type > 0) {
            $query->where('m.type', $type);
        }

        $paginator = $query->paginate([
            'list_rows' => $pageSize,
            'page'      => $page,
        ]);

        $list = array_map(function ($item) {
            $item['type_label'] = MerchantMessage::$typeLabels[$item['type']] ?? '';
            return $item;
        }, $paginator->items()->toArray());

        return [
            'list'      => $list,
            'total'     => $paginator->total(),
            'page'      => $page,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 获取商户消息列表（分页）
     */
    public function getMerchantMessageList(int $merchantId, int $page, int $pageSize): array
    {
        $paginator = MerchantMessage::alias('m')
            ->leftJoin('goods g', 'm.goods_id = g.id')
            ->field([
                'm.id', 'm.type', 'm.title', 'm.content', 'm.reason',
                'm.goods_id', 'm.is_read', 'm.created_at',
                'g.name as goods_name',
            ])
            ->where('m.merchant_id', $merchantId)
            ->order('m.id', 'desc')
            ->paginate([
                'list_rows' => $pageSize,
                'page'      => $page,
            ]);

        $list = array_map(function ($item) {
            $item['type_label'] = MerchantMessage::$typeLabels[$item['type']] ?? '';
            return $item;
        }, $paginator->items()->toArray());

        return [
            'list'      => $list,
            'total'     => $paginator->total(),
            'page'      => $page,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 获取商户未读消息数量
     */
    public function getUnreadCount(int $merchantId): int
    {
        return MerchantMessage::where('merchant_id', $merchantId)
            ->where('is_read', 0)
            ->count();
    }

    /**
     * 标记消息为已读（ids 为空时全部标记）
     */
    public function markRead(int $merchantId, array $ids): void
    {
        $query = MerchantMessage::where('merchant_id', $merchantId)
            ->where('is_read', 0);

        if (!empty($ids)) {
            $query->whereIn('id', $ids);
        }

        $query->update(['is_read' => 1]);
    }

    /**
     * 批量删除消息（只删除属于该商户的记录）
     */
    public function deleteMessages(int $merchantId, array $ids): void
    {
        if (empty($ids)) {
            return;
        }
        MerchantMessage::where('merchant_id', $merchantId)
            ->whereIn('id', $ids)
            ->delete();
    }
}
