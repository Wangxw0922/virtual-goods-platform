<?php

namespace app\common\model;

use think\Model;

/**
 * 用户模型
 */
class User extends Model
{
    protected $table = 'users';
    protected $pk = 'id';

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    // 字段类型转换
    protected $type = [
        'id' => 'integer',
        'status' => 'integer',
        'balance' => 'decimal:2',
        'last_login_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // 隐藏字段
    protected $hidden = ['password'];

    /**
     * 关联商家信息
     */
    public function merchant()
    {
        return $this->hasOne(Merchant::class, 'user_id', 'id');
    }

    /**
     * 关联订单
     */
    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id', 'id');
    }

    /**
     * 关联资金流水
     */
    public function fundFlows()
    {
        return $this->hasMany(FundFlow::class, 'user_id', 'id');
    }

    /**
     * 关联登录日志
     */
    public function loginLogs()
    {
        return $this->hasMany(LoginLog::class, 'user_id', 'id');
    }

    /**
     * 状态枚举
     */
    const STATUS_NORMAL = 1;
    const STATUS_DISABLED = 0;

    /**
     * 检查邮箱是否存在
     */
    public static function checkEmailExists($email)
    {
        return self::where('email', $email)->count() > 0;
    }

    /**
     * 检查用户名是否存在
     */
    public static function checkUsernameExists($username)
    {
        return self::where('username', $username)->count() > 0;
    }

    /**
     * 验证密码
     */
    public function verifyPassword($password)
    {
        return password_verify($password, $this->password);
    }

    /**
     * 加密密码
     */
    public static function hashPassword($password)
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }
}
