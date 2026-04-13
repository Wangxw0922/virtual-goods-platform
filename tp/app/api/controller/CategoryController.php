<?php

namespace app\api\controller;

use app\common\model\Category;
use app\common\model\Merchant;

/**
 * 商家分类控制器
 */
class CategoryController extends ApiController
{
    /**
     * 获取平台固定分类（4个，无需登录）
     */
    public function platform()
    {
        $list = Category::where('parent_id', 0)
            ->whereNull('merchant_id')
            ->where('status', 1)
            ->order('sort', 'asc')
            ->select();

        return $this->success(['list' => $list]);
    }

    /**
     * 获取商家自己的子分类列表
     *
     * 参数：
     *   platform_id（可选）：平台大类ID，传则只返回该大类下的子分类
     */
    public function index()
    {
        $merchant = $this->getMerchantOrFail();
        if (!$merchant) return $this->error('您还不是商家');

        $platformId = (int) $this->request->param('platform_id', 0);

        $query = Category::where('merchant_id', $merchant->id);

        if ($platformId > 0) {
            $query->where('parent_id', $platformId);
        }

        $list = $query->order('sort', 'asc')->select();

        return $this->success(['list' => $list]);
    }

    /**
     * 创建子分类
     *
     * 参数：name（必填）, platform_id（必填，平台大类ID）, sort（默认0）, icon（可选）
     */
    public function create()
    {
        $merchant = $this->getMerchantOrFail();
        if (!$merchant) return $this->error('您还不是商家');

        $name       = trim($this->request->param('name', ''));
        $platformId = (int) $this->request->param('platform_id', 0);
        $sort       = (int) $this->request->param('sort', 0);
        $icon       = trim($this->request->param('icon', ''));

        if (!$name) {
            return $this->error('分类名称不能为空');
        }
        if ($platformId <= 0) {
            return $this->error('请选择所属平台大类');
        }

        // 验证平台大类存在
        $platform = Category::where('id', $platformId)
            ->whereNull('merchant_id')
            ->where('parent_id', 0)
            ->find();
        if (!$platform) {
            return $this->error('所选平台大类不存在');
        }

        $category              = new Category();
        $category->merchant_id = $merchant->id;
        $category->parent_id   = $platformId;
        $category->name        = $name;
        $category->sort        = $sort;
        $category->icon        = $icon;
        $category->status      = 1;
        $category->save();

        return $this->success(['id' => $category->id], '创建成功');
    }

    /**
     * 更新子分类
     */
    public function update($id)
    {
        $merchant = $this->getMerchantOrFail();
        if (!$merchant) return $this->error('您还不是商家');

        $category = Category::where('id', (int) $id)
            ->where('merchant_id', $merchant->id)
            ->find();
        if (!$category) {
            return $this->error('分类不存在或无权限');
        }

        $name   = $this->request->param('name', null);
        $sort   = $this->request->param('sort', null);
        $icon   = $this->request->param('icon', null);
        $status = $this->request->param('status', null);

        if ($name !== null) {
            $name = trim($name);
            if ($name === '') return $this->error('分类名称不能为空');
            $category->name = $name;
        }
        if ($sort !== null) $category->sort = (int) $sort;
        if ($icon !== null) $category->icon = trim($icon);
        if ($status !== null) $category->status = (int) $status;

        $category->save();

        return $this->success([], '更新成功');
    }

    /**
     * 删除子分类
     */
    public function delete($id)
    {
        $merchant = $this->getMerchantOrFail();
        if (!$merchant) return $this->error('您还不是商家');

        $category = Category::where('id', (int) $id)
            ->where('merchant_id', $merchant->id)
            ->find();
        if (!$category) {
            return $this->error('分类不存在或无权限');
        }

        $category->delete();

        return $this->success([], '删除成功');
    }

    private function getMerchantOrFail(): ?Merchant
    {
        $userId = $this->request->userId ?? null;
        if (!$userId) return null;
        return Merchant::where('user_id', $userId)->find() ?: null;
    }
}
