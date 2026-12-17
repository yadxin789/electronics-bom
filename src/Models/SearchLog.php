<?php

namespace ElectronicsBom\Models;

class SearchLog extends BaseModel
{
    protected string $tableName = 'search_logs';

    protected $casts = [
        'hits' => 'integer',
    ];
}