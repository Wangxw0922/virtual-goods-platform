<?php

namespace app\api\controller;

use app\common\model\Goods;
use app\common\model\Category;
use app\common\model\Merchant;

/**
 * 商品控制器
 */
class GoodsController extends ApiController
{
    /**
     * 商品列表
     */
    public function index()
    {
        $merchantId = $this->request->param('merchant_id', 0);
        $categoryId = $this->request->param('category_id', 0);
        $keyword = $this->request->param('keyword', '');
        $pageSize = $this->request->param('page_size', 20);

        $query = Goods::where('status', Goods::STATUS_ON_SALE)
            ->where('is_hidden', 0);

        if ($merchantId) {
            $query->where('merchant_id', $merchantId);
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($keyword) {
            $query->where('name', 'like', '%' . $keyword . '%');
        }

        $goods = $query->with(['merchant', 'category'])
            ->order('sort_weight', 'desc')
            ->order('id', 'desc')
            ->paginate($pageSize);

        return $this->paginate($goods);
    }

    /**
     * 商品详情
     */
    public function detail($id)
    {
        $goods = Goods::where('id', $id)
            ->where('status', Goods::STATUS_ON_SALE)
            ->with(['merchant', 'category'])
            ->find();

        if (!$goods) {
            return $this->error('商品不存在或已下架');
        }

        // 增加浏览量（可选）
        // $goods->view_count = $goods->view_count + 1;
        // $goods->save();

        return $this->success($goods);
    }

    /**
     * 获取分类列表
     */
    public function categories()
    {
        $categories = Category::where('parent_id', 0)
            ->where('status', 1)
            ->with('children')
            ->order('sort', 'asc')
            ->select();

        return $this->success($categories);
    }

    /**
     * 搜索商品
     */
    public function search()
    {
        $keyword = $this->request->param('keyword', '');
        $merchantId = $this->request->param('merchant_id', 0);

        if (!$keyword) {
            return $this->error('请输入搜索关键词');
        }

        $query = Goods::where('status', Goods::STATUS_ON_SALE);

        if ($merchantId) {
            $query->where('merchant_id', $merchantId);
        }

        $goods = $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', '%' . $keyword . '%')
                  ->whereOr('description', 'like', '%' . $keyword . '%');
            })
            ->with(['merchant', 'category'])
            ->order('sales_count', 'desc')
            ->paginate(20);

        return $this->paginate($goods);
    }

    /**
     * 获取商铺信息
     */
    public function shopInfo($slug)
    {
        $merchant = Merchant::where('shop_slug', $slug)
            ->where('status', Merchant::STATUS_NORMAL)
            ->with('user')
            ->find();

        if (!$merchant) {
            return $this->error('店铺不存在或已关闭');
        }

        // 获取店铺商品
        $goods = Goods::where('merchant_id', $merchant->id)
            ->where('status', Goods::STATUS_ON_SALE)
            ->where('is_hidden', 0)
            ->order('sort_weight', 'desc')
            ->order('id', 'desc')
            ->select();

        return $this->success([
            'merchant' => $merchant,
            'goods' => $goods,
        ]);
    }
}
