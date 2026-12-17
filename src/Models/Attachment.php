<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\MorphTo;

class Attachment extends BaseModel
{
    protected string $tableName = 'attachments';

    public const SPEC = 'spec';
    public const DRAWING = 'drawing';
    public const CERT = 'cert';
    public const TEST_REPORT = 'test_report';

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }
}
