<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Model;

abstract class BaseModel extends Model
{
    /**
     * 不含前缀的逻辑表名，例如 projects。
     */
    protected string $tableName = '';

    protected $guarded = [];

    /**
     * 表名前缀来自包配置，避免与宿主导表冲突。
     */
    public function getTable(): string
    {
        return config('electronics-bom.database.table_prefix', 'bom_').$this->tableName;
    }
}
