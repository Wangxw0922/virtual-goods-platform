<?php

namespace app\api\controller;

use app\common\model\FlashSale;
use app\common\model\Merchant;
use app\common\model\Goods;
use think\facade\Db;

/**
 * 限时折扣控制器（商家端）
 */
class FlashSaleController extends ApiController
{
    /**
     * 获取限时折扣列表（商家）
     */
    public function index()
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();
        if (!$merchant) return $this->error('您还不是商家');

        $pageSize = $this->request->param('page_size', 10);
        $result = FlashSale::where('merchant_id', $merchant->id)
            ->with(['goods'])
            ->order('id', 'desc')
            ->paginate($pageSize);

        return $this->paginate($result);
    }

    /**
     * 创建限时折扣
     */
    public function create()
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();
        if (!$merchant) return $this->error('您还不是商家');

        $goodsId     = (int) $this->request->param('goods_id', 0);
        $flashPrice  = (float) $this->request->param('flash_price', 0);
        $totalStock  = (int) $this->request->param('total_stock', 0);
        $startAt     = $this->request->param('start_at', '');
        $endAt       = $this->request->param('end_at', '');

        if (!$goodsId || !$flashPrice || !$startAt || !$endAt) {
            return $this->error('请填写完整信息');
        }

        $goods = Goods::where('id', $goodsId)->where('merchant_id', $merchant->id)->find();
        if (!$goods) return $this->error('商品不存在');

        // 检查是否已有进行中的折扣
        $existing = FlashSale::where('goods_id', $goodsId)->where('status', 1)
            ->where('end_at', '>=', date('Y-m-d H:i:s'))->find();
        if ($existing) return $this->error('该商品已有进行中的限时折扣');

        $flashSale = new FlashSale();
        $flashSale->merchant_id    = $merchant->id;
        $flashSale->goods_id       = $goodsId;
        $flashSale->original_price = $goods->price;
        $flashSale->flash_price    = $flashPrice;
        $flashSale->total_stock    = $totalStock;
        $flashSale->sold_count     = 0;
        $flashSale->start_at       = $startAt;
        $flashSale->end_at         = $endAt;
        $flashSale->status         = FlashSale::STATUS_ON;
        $flashSale->save();

        return $this->success($flashSale, '创建成功');
    }

    /**
     * 停止限时折扣
     */
    public function stop($id)
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();
        if (!$merchant) return $this->error('您还不是商家');

        $flashSale = FlashSale::where('id', $id)->where('merchant_id', $merchant->id)->find();
        if (!$flashSale) return $this->error('记录不存在');

        $flashSale->status = FlashSale::STATUS_OFF;
        $flashSale->save();

        return $this->success([], '已停止');
    }

    /**
     * 删除限时折扣
     */
    public function delete($id)
    {
        $userId = $this->request->userId;
        $merchant = Merchant::where('user_id', $userId)->find();
        if (!$merchant) return $this->error('您还不是商家');

        $flashSale = FlashSale::where('id', $id)->where('merchant_id', $merchant->id)->find();
        if (!$flashSale) return $this->error('记录不存在');

        $flashSale->delete();
        return $this->success([], '已删除');
    }
}
