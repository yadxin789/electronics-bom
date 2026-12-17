<?php

namespace ElectronicsBom\Models;

/**
 * 系统设置（键值）：编码 / 字段 / 存储 / 功能开关，改完即生效。
 */
class Setting extends BaseModel
{
    protected string $tableName = 'settings';

    public $timestamps = false;

    protected $casts = [
        'updated_at' => 'datetime',
    ];
}