<?php

namespace ElectronicsBom\Models;

class SyncLog extends BaseModel
{
    protected string $tableName = 'sync_logs';

    public const MATERIAL = 'material';
    public const MANUFACTURER = 'manufacturer';
    public const SUPPLIER = 'supplier';
    public const MPN = 'mpn';
    public const SPN = 'spn';

    protected $casts = [
        'synced_at' => 'datetime',
    ];
}
