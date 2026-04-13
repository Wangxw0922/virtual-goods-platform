<?php

namespace app\common\model;

use think\Model;

/**
 * 管理员模型
 */
class Admin extends Model
{
    protected $table = 'admins';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $type = [
        'id' => 'integer',
        'role' => 'integer',
        'status' => 'integer',
        'last_login_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    protected $hidden = ['password'];

    /**
     * 角色常量
     */
    const ROLE_SUPER_ADMIN = 1;
    const ROLE_NORMAL_ADMIN = 2;

    /**
     * 状态常量
     */
    const STATUS_NORMAL = 1;
    const STATUS_DISABLED = 0;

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

    /**
     * 是否为超级管理员
     */
    public function isSuperAdmin()
    {
        return $this->role == self::ROLE_SUPER_ADMIN;
    }

    /**
     * 获取角色名称
     */
    public function getRoleNameAttr()
    {
        return [
            self::ROLE_SUPER_ADMIN => '超级管理员',
            self::ROLE_NORMAL_ADMIN => '普通管理员',
        ][$this->role];
    }
}
