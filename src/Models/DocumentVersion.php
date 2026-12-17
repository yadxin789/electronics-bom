<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentVersion extends BaseModel
{
    protected string $tableName = 'document_versions';

    protected $casts = [
        'document_id' => 'integer',
        'size' => 'integer',
        'is_current' => 'boolean',
        'uploaded_by' => 'integer',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function sizeText(): string
    {
        $size = (int) $this->size;

        if ($size >= 1048576) {
            return number_format($size / 1048576, 2).' MB';
        }

        return number_format($size / 1024, 1).' KB';
    }

    public function extension(): string
    {
        return strtolower(pathinfo((string) $this->original_name, PATHINFO_EXTENSION));
    }

    public function isPreviewable(): bool
    {
        return in_array($this->extension(), ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'], true);
    }
}