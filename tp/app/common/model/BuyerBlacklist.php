<?php

namespace app\common\model;

use think\Model;

/**
 * 买家黑名单模型
 */
class BuyerBlacklist extends Model
{
    protected $table = 'buyer_blacklists';
    protected $pk = 'id';

    protected $autoWriteTimestamp = false;
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $type = [
        'id' => 'integer',
        'type' => 'integer',
        'status' => 'integer',
        'is_whitelist' => 'integer',
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    /**
     * 类型常量
     */
    const TYPE_EMAIL = 1;        // 邮箱
    const TYPE_PHONE = 2;        // 手机号
    const TYPE_IP = 3;           // IP

    /**
     * 检查是否在黑名单中
     */
    public static function isBlacklisted($type, $value)
    {
        $query = self::where('type', $type)
            ->where('value', $value)
            ->where('status', 1);

        // 检查是否过期
        $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->whereOr('expires_at', '>', date('Y-m-d H:i:s'));
        });

        return $query->count() > 0;
    }

    /**
     * 检查邮箱是否在黑名单中
     */
    public static function isEmailBlacklisted($email)
    {
        return self::isBlacklisted(self::TYPE_EMAIL, $email);
    }

    /**
     * 检查手机号是否在黑名单中
     */
    public static function isPhoneBlacklisted($phone)
    {
        return self::isBlacklisted(self::TYPE_PHONE, $phone);
    }

    /**
     * 检查 IP 是否在黑名单中
     */
    public static function isIpBlacklisted($ip)
    {
        return self::isBlacklisted(self::TYPE_IP, $ip);
    }
}
