<?php

namespace app\common\service;

use app\common\model\Order;
use app\common\model\OrderCard;
use app\common\model\CardItem;
use app\common\model\Goods;
use think\facade\Db;
use think\exception\ValidateException;

/**
 * 卡密服务 - 处理自动发货逻辑
 */
class CardService
{
    /**
     * 自动发货（核心方法）
     *
     * @param int $orderId 订单 ID
     * @return array 卡密列表
     * @throws ValidateException
     */
    public function autoDeliver(int $orderId): array
    {
        $order = Order::find($orderId);
        if (!$order) {
            throw new ValidateException('订单不存在');
        }

        if ($order->deliver_type != Goods::DELIVERY_AUTO) {
            throw new ValidateException('该订单非自动发货');
        }

        if ($order->status != Order::STATUS_PAID) {
            throw new ValidateException('订单未支付');
        }

        $goods = Goods::find($order->goods_id);
        if (!$goods) {
            throw new ValidateException('商品不存在');
        }

        $quantity = $order->quantity;

        Db::startTrans();
        try {
            // 锁定商品库存（悲观锁）
            $goods = Goods::lock(true)->find($order->goods_id);

            if ($goods->type == Goods::TYPE_ONE_TIME) {
                // 一次性卡密发货逻辑
                $cards = $this->deliverOneTimeCards($goods->id, $quantity, $order->id);
            } else {
                // 重复性商品发货逻辑
                $cards = $this->deliverRepeatableCards($goods->id, $quantity, $order->id);
            }

            // 更新订单状态
            $order->status = Order::STATUS_DELIVERED;
            $order->delivered_at = date('Y-m-d H:i:s');
            $order->save();

            Db::commit();

            // 返回解密后的卡密列表
            return $this->decryptCards($cards);

        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 一次性卡密发货
     *
     * @param int $goodsId 商品 ID
     * @param int $quantity 数量
     * @param int $orderId 订单 ID
     * @return array 卡密列表
     */
    protected function deliverOneTimeCards(int $goodsId, int $quantity, int $orderId): array
    {
        // 取出未售卡密并锁定
        $goods = Goods::find($goodsId);
        $sendOrder = $goods ? (int)$goods->card_send_order : Goods::CARD_SEND_ORDER_SEQ;

        $query = CardItem::where('goods_id', $goodsId)
            ->where('status', CardItem::STATUS_UNSOLD);

        if ($sendOrder === Goods::CARD_SEND_ORDER_RANDOM) {
            $query->orderRaw('RAND()');
        } else {
            $query->order('id', 'asc'); // 顺序发卡（默认，CHOOSE模式也走顺序兜底）
        }
        $cards = $query->limit($quantity)->select();

        if (count($cards) < $quantity) {
            throw new ValidateException('库存不足');
        }

        $cardIds = [];
        foreach ($cards as $card) {
            $cardIds[] = $card->id;
        }

        // 批量更新卡密状态为已售
        CardItem::whereIn('id', $cardIds)
            ->update([
                'status' => CardItem::STATUS_SOLD,
                'order_id' => $orderId,
                'sold_at' => date('Y-m-d H:i:s'),
            ]);

        // "拍下时减库存"(STOCK_DEDUCT_ON_ORDER) 已在 OrderService::create() 中扣减
        // 此处只更新销售数量，避免双重扣减
        if ($goods->stock_deduct_type != Goods::STOCK_DEDUCT_ON_ORDER) {
            Goods::where('id', $goodsId)
                ->dec('stock', $quantity)
                ->inc('sales_count', $quantity)
                ->update();
        } else {
            Goods::where('id', $goodsId)
                ->inc('sales_count', $quantity)
                ->update();
        }

        // 创建订单卡密关联
        foreach ($cards as $card) {
            $orderCard = new OrderCard();
            $orderCard->order_id = $orderId;
            $orderCard->card_item_id = $card->id;
            $orderCard->save();
        }

        return $cards->toArray();
    }

    /**
     * 重复性商品发货
     *
     * @param int $goodsId 商品 ID
     * @param int $quantity 数量
     * @param int $orderId 订单 ID
     * @return array 卡密列表
     */
    protected function deliverRepeatableCards(int $goodsId, int $quantity, int $orderId): array
    {
        // 取出可用卡密（未被作废的）
        $cards = CardItem::where('goods_id', $goodsId)
            ->where('status', CardItem::STATUS_UNSOLD)
            ->limit($quantity)
            ->select();

        if (count($cards) < $quantity) {
            throw new ValidateException('库存不足');
        }

        // 更新卡密售出次数（不改变状态，可重复销售）
        foreach ($cards as $card) {
            $card->incrementSoldCount($orderId);
            $card->save();
        }

        // 更新商品销量
        Goods::where('id', $goodsId)
            ->inc('sales_count', $quantity)
            ->update();

        // 创建订单卡密关联
        foreach ($cards as $card) {
            $orderCard = new OrderCard();
            $orderCard->order_id = $orderId;
            $orderCard->card_item_id = $card->id;
            $orderCard->save();
        }

        return $cards->toArray();
    }

    /**
     * 解密卡密内容
     *
     * @param array $cards 卡密列表
     * @return array 解密后的卡密
     */
    protected function decryptCards(array $cards): array
    {
        $result = [];
        $key = env('CARD_ENCRYPTION_KEY', 'default_key_123456');

        foreach ($cards as $card) {
            $cardNo = $card['card_no'];
            $cardSecret = $card['card_secret'] ?? null;

            // AES 解密
            $decryptedNo = $this->decrypt($cardNo, $key);
            $decryptedSecret = $cardSecret ? $this->decrypt($cardSecret, $key) : null;

            $result[] = [
                'card_no' => $decryptedNo,
                'card_secret' => $decryptedSecret,
            ];
        }

        return $result;
    }

    /**
     * AES 解密
     *
     * @param string $data 加密数据
     * @param string $key 密钥
     * @return string 解密后数据
     */
    protected function decrypt(string $data, string $key): string
    {
        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        return openssl_decrypt(
            base64_decode($encrypted),
            'AES-256-CBC',
            $key,
            OPENSSL_RAW_DATA,
            $iv
        );
    }

    /**
     * 手动发货（商家后台使用）
     *
     * @param int $orderId 订单 ID
     * @param array $cards 卡密数组
     * @return bool
     */
    public function manualDeliver(int $orderId, array $cards): bool
    {
        $order = Order::find($orderId);
        if (!$order) {
            throw new ValidateException('订单不存在');
        }

        if ($order->status != Order::STATUS_PAID) {
            throw new ValidateException('订单未支付');
        }

        Db::startTrans();
        try {
            // 创建订单卡密关联
            foreach ($cards as $cardData) {
                // 如果是新卡密，先保存
                if (isset($cardData['card_no'])) {
                    $cardItem = new CardItem();
                    $cardItem->goods_id = $order->goods_id;
                    $cardItem->goods_type = Goods::TYPE_ONE_TIME;
                    $cardItem->card_no = $this->encrypt($cardData['card_no'], env('CARD_ENCRYPTION_KEY', 'default_key_123456'));
                    $cardItem->card_secret = isset($cardData['card_secret']) ? $this->encrypt($cardData['card_secret'], env('CARD_ENCRYPTION_KEY', 'default_key_123456')) : null;
                    $cardItem->status = CardItem::STATUS_SOLD;
                    $cardItem->order_id = $orderId;
                    $cardItem->sold_at = date('Y-m-d H:i:s');
                    $cardItem->save();

                    $orderCard = new OrderCard();
                    $orderCard->order_id = $orderId;
                    $orderCard->card_item_id = $cardItem->id;
                    $orderCard->save();
                }
            }

            // 更新订单状态
            $order->status = Order::STATUS_DELIVERED;
            $order->delivered_at = date('Y-m-d H:i:s');
            $order->save();

            Db::commit();
            return true;

        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * AES 加密
     */
    protected function encrypt(string $data, string $key): string
    {
        $iv = openssl_random_pseudo_bytes(16);
        $encrypted = openssl_encrypt(
            $data,
            'AES-256-CBC',
            $key,
            OPENSSL_RAW_DATA,
            $iv
        );
        return $iv . base64_encode($encrypted);
    }
}
