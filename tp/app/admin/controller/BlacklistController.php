<?php

namespace app\admin\controller;

use app\BaseController;
use app\api\ApiResponse;
use app\common\model\BuyerBlacklist;
use app\common\model\BlacklistIntercept;

/**
 * 管理后台 - 买家黑名单控制器
 */
class BlacklistController extends BaseController
{
    use ApiResponse;

    /**
     * 黑名单列表
     * GET 参数：type(1=邮箱/2=手机/3=IP), value, status, page, page_size
     */
    public function index()
    {
        try {
            $type     = $this->request->get('type', '');
            $value    = $this->request->get('value', '');
            $status   = $this->request->get('status', '');
            $pageSize = (int) $this->request->get('page_size', 10);

            $query = BuyerBlacklist::order('id', 'desc');

            if ($type !== '') {
                $query->where('type', (int) $type);
            }

            if ($value !== '') {
                $query->whereLike('value', '%' . $value . '%');
            }

            if ($status !== '') {
                $query->where('status', (int) $status);
            }

            $result = $query->paginate($pageSize);

            return $this->paginate($result);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 新增黑名单
     * POST 参数：type(必填,1=邮箱/2=手机/3=IP), value(必填), expires_at(可选), remark(可选)
     */
    public function create()
    {
        try {
            $params = $this->request->post();

            if (empty($params['type'])) {
                return $this->error('类型不能为空', 400);
            }
            if (!in_array((int) $params['type'], [
                BuyerBlacklist::TYPE_EMAIL,
                BuyerBlacklist::TYPE_PHONE,
                BuyerBlacklist::TYPE_IP,
            ])) {
                return $this->error('类型无效，必须为 1(邮箱)/2(手机)/3(IP)', 400);
            }
            if (empty($params['value'])) {
                return $this->error('值不能为空', 400);
            }

            // 检查是否已存在相同类型+值的记录
            $exists = BuyerBlacklist::where('type', (int) $params['type'])
                ->where('value', trim($params['value']))
                ->find();
            if ($exists) {
                return $this->error('该记录已存在于黑名单中', 400);
            }

            $data = [
                'type'       => (int) $params['type'],
                'value'      => trim($params['value']),
                'status'     => 1,
                'expires_at' => !empty($params['expires_at']) ? $params['expires_at'] : null,
                'remark'     => !empty($params['remark']) ? trim($params['remark']) : '',
                'created_at' => date('Y-m-d H:i:s'),
            ];

            $record = BuyerBlacklist::create($data);

            return $this->success($record->toArray(), '添加成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 删除黑名单记录
     */
    public function delete($id)
    {
        try {
            $id = (int) $id;
            if (!$id) {
                return $this->error('ID 无效', 400);
            }

            $record = BuyerBlacklist::find($id);
            if (!$record) {
                return $this->error('黑名单记录不存在', 404);
            }

            $record->delete();

            return $this->success([], '删除成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 白名单列表
     */
    public function whitelist()
    {
        try {
            $type     = $this->request->get('type', '');
            $value    = $this->request->get('value', '');
            $pageSize = (int) $this->request->get('page_size', 10);

            $query = BuyerBlacklist::where('is_whitelist', 1)->order('id', 'desc');
            if ($type !== '') $query->where('type', (int) $type);
            if ($value !== '') $query->whereLike('value', '%' . $value . '%');

            return $this->paginate($query->paginate($pageSize));
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 新增白名单
     */
    public function createWhitelist()
    {
        try {
            $params = $this->request->post();
            if (empty($params['type']) || empty($params['value'])) {
                return $this->error('类型和值不能为空', 400);
            }
            $exists = BuyerBlacklist::where('type', (int) $params['type'])
                ->where('value', trim($params['value']))->find();
            if ($exists) return $this->error('该记录已存在', 400);

            $record = BuyerBlacklist::create([
                'type'         => (int) $params['type'],
                'value'        => trim($params['value']),
                'status'       => 1,
                'is_whitelist' => 1,
                'remark'       => $params['remark'] ?? '',
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
            return $this->success($record->toArray(), '添加成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 拦截记录列表
     */
    public function intercepts()
    {
        try {
            $pageSize = (int) $this->request->get('page_size', 10);
            $value    = $this->request->get('value', '');

            $query = \think\facade\Db::table('blacklist_intercepts')->order('id', 'desc');
            if ($value) $query->whereLike('value', '%' . $value . '%');

            $total = $query->count();
            $page  = (int) $this->request->get('page', 1);
            $list  = $query->page($page, $pageSize)->select();

            return $this->success($list, 'success', [
                'pagination' => ['total' => $total, 'current_page' => $page, 'per_page' => $pageSize],
            ]);
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 切换黑名单状态（0禁用/1启用）
     */
    public function toggle($id)
    {
        try {
            $id = (int) $id;
            if (!$id) {
                return $this->error('ID 无效', 400);
            }

            $record = BuyerBlacklist::find($id);
            if (!$record) {
                return $this->error('黑名单记录不存在', 404);
            }

            $record->status = $record->status == 1 ? 0 : 1;
            $record->save();

            return $this->success([
                'id'     => $record->id,
                'status' => $record->status,
            ], '状态切换成功');
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
