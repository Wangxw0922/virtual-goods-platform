<?php

namespace app\admin\controller;

use app\common\model\Merchant;
use app\common\model\Setting;

/**
 * 管理后台 - 佣金费率管理控制器
 *
 * 全局费率存储于 settings 表：
 *   key_name = 'default_fee_rate'  key_group = 'finance'  value_type = 'number'
 *   key_name = 'fee_rate_rules'    key_group = 'finance'  value_type = 'json'
 *
 * Merchant.fee_rate 为 null 时表示使用平台默认费率。
 */
class FeeRateController extends \app\BaseController
{
    use \app\api\ApiResponse;

    /** 全局默认费率的回退值 */
    const DEFAULT_RATE = 5.0;

    // -------------------------------------------------------------------------
    // 全局费率
    // -------------------------------------------------------------------------

    /**
     * 获取全局默认费率和阶梯规则
     *
     * GET /admin/fee-rate/get-global
     *
     * 响应：{ rate: 5.0, rules: [{min_amount, max_amount, rate}, ...] }
     *
     * @return \think\Response
     */
    public function getGlobal()
    {
        $rate  = (float) Setting::getValue('default_fee_rate', self::DEFAULT_RATE);
        $rules = Setting::getValue('fee_rate_rules', []);

        // 容错：getValue 对 json 类型会自动 decode；若存储值损坏则保底为空数组
        if (!is_array($rules)) {
            $rules = [];
        }

        return $this->success([
            'rate'  => $rate,
            'rules' => $rules,
        ]);
    }

    /**
     * 保存全局默认费率
     *
     * POST /admin/fee-rate/save-global
     * Body: { rate: 5.0 }
     *
     * @return \think\Response
     */
    public function saveGlobal()
    {
        $rate = $this->request->post('rate');

        if ($rate === null || $rate === '') {
            return $this->error('rate 参数不能为空', 400);
        }

        if (!is_numeric($rate)) {
            return $this->error('rate 必须为数字', 400);
        }

        $rate = (float) $rate;

        if ($rate < 0 || $rate > 100) {
            return $this->error('rate 必须在 0 ~ 100 之间', 400);
        }

        try {
            Setting::setValue('default_fee_rate', (string) $rate, 'number', '平台默认佣金费率', 'finance');
        } catch (\Exception $e) {
            return $this->error('保存失败：' . $e->getMessage());
        }

        return $this->success(['rate' => $rate], '保存成功');
    }

    /**
     * 保存阶梯费率规则
     *
     * POST /admin/fee-rate/save-rules
     * Body: { rules: [{min_amount, max_amount, rate}, ...] }
     *
     * rules 可以是已 decode 的数组，也可以是 JSON 字符串。
     *
     * @return \think\Response
     */
    public function saveRules()
    {
        $rules = $this->request->post('rules', '');

        // 统一处理：字符串则尝试 JSON decode
        if (is_string($rules)) {
            if ($rules === '' || $rules === 'null') {
                $rules = [];
            } else {
                $rules = json_decode($rules, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    return $this->error('rules 参数格式错误，需为 JSON 数组', 400);
                }
            }
        }

        if (!is_array($rules)) {
            return $this->error('rules 必须为数组', 400);
        }

        // 校验每条规则的结构
        foreach ($rules as $i => $rule) {
            if (!isset($rule['min_amount']) || !is_numeric($rule['min_amount'])) {
                return $this->error("第 {$i} 条规则缺少合法的 min_amount", 400);
            }
            if (!isset($rule['max_amount']) || !is_numeric($rule['max_amount'])) {
                return $this->error("第 {$i} 条规则缺少合法的 max_amount", 400);
            }
            if (!isset($rule['rate']) || !is_numeric($rule['rate'])) {
                return $this->error("第 {$i} 条规则缺少合法的 rate", 400);
            }
            $minAmount = (float) $rule['min_amount'];
            $maxAmount = (float) $rule['max_amount'];
            $rateVal   = (float) $rule['rate'];
            if ($minAmount < 0 || $maxAmount < 0) {
                return $this->error("第 {$i} 条规则的金额不能为负数", 400);
            }
            if ($maxAmount !== 0.0 && $maxAmount <= $minAmount) {
                // max_amount = 0 可视作无上限
                return $this->error("第 {$i} 条规则的 max_amount 必须大于 min_amount（0 表示无上限）", 400);
            }
            if ($rateVal < 0 || $rateVal > 100) {
                return $this->error("第 {$i} 条规则的 rate 必须在 0 ~ 100 之间", 400);
            }
        }

        // setValue 内部会对数组自动 json_encode
        try {
            Setting::setValue('fee_rate_rules', $rules, 'json', '阶梯费率规则', 'finance');
        } catch (\Exception $e) {
            return $this->error('保存失败：' . $e->getMessage());
        }

        return $this->success(['count' => count($rules)], '保存成功');
    }

    // -------------------------------------------------------------------------
    // 商家费率
    // -------------------------------------------------------------------------

    /**
     * 获取商家费率列表（带分页）
     *
     * GET /admin/fee-rate/get-merchants?search=&page=1&page_size=15
     *
     * 返回列：id, shop_name, shop_slug, fee_rate（null 时填充默认费率）
     *
     * @return \think\Response
     */
    public function getMerchants()
    {
        $search   = $this->request->param('search', '');
        $pageSize = (int) $this->request->param('page_size', 15);

        if ($pageSize < 1 || $pageSize > 100) {
            $pageSize = 15;
        }

        // 当前平台默认费率，用于填充 fee_rate = null 的记录
        $defaultRate = (float) Setting::getValue('default_fee_rate', self::DEFAULT_RATE);

        $query = Merchant::where('status', Merchant::STATUS_NORMAL)
            ->field('id, shop_name, shop_slug, fee_rate');

        if ($search !== '') {
            $keyword = '%' . $search . '%';
            $query->where(function ($q) use ($keyword) {
                $q->where('shop_name', 'like', $keyword)
                  ->whereOr('shop_slug', 'like', $keyword);
            });
        }

        $result = $query->order('id', 'desc')->paginate($pageSize);

        // 将 fee_rate = null 的商家显示为默认费率，并标记来源
        $items = array_map(function ($merchant) use ($defaultRate) {
            $isDefault = ($merchant['fee_rate'] === null);
            return [
                'id'          => $merchant['id'],
                'shop_name'   => $merchant['shop_name'],
                'shop_slug'   => $merchant['shop_slug'],
                'fee_rate'    => $isDefault ? $defaultRate : (float) $merchant['fee_rate'],
                'is_default'  => $isDefault,
            ];
        }, $result->items());

        return json([
            'code'       => 0,
            'msg'        => 'success',
            'data'       => $items,
            'pagination' => [
                'page'     => $result->currentPage(),
                'per_page' => $result->listRows(),
                'total'    => $result->total(),
            ],
        ]);
    }

    /**
     * 保存某商家的个性化费率
     *
     * POST /admin/fee-rate/save-merchant-rate
     * Body: { merchant_id: 1, rate: 3.5 }  （rate 传 null 表示恢复默认）
     *
     * @return \think\Response
     */
    public function saveMerchantRate()
    {
        $merchantId = $this->request->post('merchant_id', 0);
        // 使用 param() 以便区分 null 与未传值
        $rate = $this->request->post('rate');

        if (!$merchantId || (int) $merchantId <= 0) {
            return $this->error('merchant_id 不能为空', 400);
        }

        $merchant = Merchant::where('id', (int) $merchantId)
            ->where('status', Merchant::STATUS_NORMAL)
            ->find();

        if (!$merchant) {
            return $this->error('商家不存在或已被禁用', 404);
        }

        // rate 为 null / "null" / "" 表示恢复默认
        if ($rate === null || $rate === 'null' || $rate === '') {
            $merchant->fee_rate = null;
            try {
                $merchant->save();
            } catch (\Exception $e) {
                return $this->error('保存失败：' . $e->getMessage());
            }
            return $this->success(
                ['merchant_id' => $merchant->id, 'fee_rate' => null, 'is_default' => true],
                '已恢复默认费率'
            );
        }

        if (!is_numeric($rate)) {
            return $this->error('rate 必须为数字或 null', 400);
        }

        $rate = (float) $rate;

        if ($rate < 0 || $rate > 100) {
            return $this->error('rate 必须在 0 ~ 100 之间', 400);
        }

        $merchant->fee_rate = $rate;

        try {
            $merchant->save();
        } catch (\Exception $e) {
            return $this->error('保存失败：' . $e->getMessage());
        }

        return $this->success(
            ['merchant_id' => $merchant->id, 'fee_rate' => $rate, 'is_default' => false],
            '保存成功'
        );
    }
}
