<?php

namespace app\common\model;

use think\Model;

/**
 * 网站配置模型
 */
class Setting extends Model
{
    protected $table = 'settings';
    protected $pk = 'id';

    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $type = [
        'id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 获取配置值
     */
    public static function getValue($key, $default = null)
    {
        $setting = self::where('key_name', $key)->find();
        if ($setting) {
            $value = $setting->value;
            if ($setting->value_type === 'json') {
                return json_decode($value, true);
            } elseif ($setting->value_type === 'number') {
                return (float) $value;
            } elseif ($setting->value_type === 'encrypted') {
                // AES 解密
                return $value;
            }
            return $value;
        }
        return $default;
    }

    /**
     * 设置配置值
     */
    public static function setValue($key, $value, $type = 'string', $description = '', $group = 'default')
    {
        $setting = self::where('key_name', $key)
            ->where('key_group', $group)
            ->find();

        if (!$setting) {
            $setting = self::where('key_name', $key)->find();
        }

        if ($setting) {
            $setting->key_group = $group;
            $setting->value = is_array($value) ? json_encode($value) : $value;
            $setting->value_type = $type;
            $setting->description = $description ?: $setting->description;
            $setting->save();
        } else {
            $setting = new self();
            $setting->key_name = $key;
            $setting->key_group = $group;
            $setting->value = is_array($value) ? json_encode($value) : $value;
            $setting->value_type = $type;
            $setting->description = $description;
            $setting->save();
        }
        return $setting;
    }

    /**
     * 批量获取配置
     */
    public static function getGroup($group)
    {
        $settings = self::where('key_group', $group)->select();
        $result = [];
        foreach ($settings as $setting) {
            $value = $setting->value;

            if ($setting->value_type === 'json') {
                $value = json_decode($value, true);
            } elseif ($setting->value_type === 'number') {
                $value = is_numeric($value) ? (float) $value : $value;
            }

            $result[$setting->key_name] = $value;
        }
        return $result;
    }
}
