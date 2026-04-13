<?php

namespace app\common\model;

use think\Model;

/**
 * 新闻模型
 */
class News extends Model
{
    protected $table = 'news';
    protected $pk = 'id';

    protected $autoWriteTimestamp = true;
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    protected $type = [
        'id' => 'integer',
        'view_count' => 'integer',
        'status' => 'integer',
        'published_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 获取发布的新闻
     */
    public static function getPublished()
    {
        return self::where('status', 1)
            ->where('published_at', '<=', date('Y-m-d H:i:s'))
            ->order('published_at', 'desc')
            ->select();
    }

    /**
     * 增加浏览量
     */
    public function incrementViewCount()
    {
        $this->view_count = $this->view_count + 1;
        return $this->save();
    }
}
