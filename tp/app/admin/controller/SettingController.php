<?php

namespace app\admin\controller;

use app\common\model\Setting;

/**
 * 管理后台 - 系统设置控制器
 */
class SettingController extends \app\BaseController
{
    use \app\api\ApiResponse;

    /**
     * 获取某 group 的所有配置
     *
     * GET /admin/setting/index?group=website
     *
     * @return \think\Response
     */
    public function index()
    {
        $group = $this->request->param('group', 'website');

        if (empty($group)) {
            return $this->error('group 参数不能为空', 400);
        }

        $data = Setting::getGroup($group);

        return $this->success($data);
    }

    /**
     * 批量保存某 group 的配置
     *
     * POST /admin/setting/save
     * Body: { group: "website", settings: [{ key, value, type?, description? }, ...] }
     *
     * @return \think\Response
     */
    public function save()
    {
        $group    = $this->request->post('group', '');
        $settings = $this->request->post('settings', '');

        // 验证 group
        if (empty($group)) {
            return $this->error('group 参数不能为空', 400);
        }

        // 解析 settings：可能是已 decode 的数组，也可能是 JSON 字符串
        if (is_string($settings)) {
            $settings = json_decode($settings, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return $this->error('settings 参数格式错误，需为 JSON 数组', 400);
            }
        }

        if (empty($settings) || !is_array($settings)) {
            return $this->error('settings 参数不能为空，需为数组', 400);
        }

        $saved  = 0;
        $errors = [];

        foreach ($settings as $index => $item) {
            // 每一项必须有 key 和 value
            if (empty($item['key'])) {
                $errors[] = "第 {$index} 项缺少 key 字段";
                continue;
            }
            if (!array_key_exists('value', $item)) {
                $errors[] = "第 {$index} 项（key={$item['key']}）缺少 value 字段";
                continue;
            }

            $key         = trim($item['key']);
            $value       = $item['value'];
            $type        = isset($item['type']) ? trim($item['type']) : 'string';
            $description = isset($item['description']) ? trim($item['description']) : '';

            // 校验 value_type 合法性
            $allowedTypes = ['string', 'number', 'json', 'encrypted'];
            if (!in_array($type, $allowedTypes, true)) {
                $errors[] = "第 {$index} 项（key={$key}）的 type 值非法，允许：" . implode('/', $allowedTypes);
                continue;
            }

            try {
                Setting::setValue($key, $value, $type, $description, $group);
                $saved++;
            } catch (\Exception $e) {
                $errors[] = "保存 key={$key} 失败：" . $e->getMessage();
            }
        }

        if (!empty($errors)) {
            return $this->error(implode('；', $errors), 400, ['saved' => $saved]);
        }

        return $this->success(['saved' => $saved], '保存成功');
    }
}
