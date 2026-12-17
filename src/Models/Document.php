<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends BaseModel
{
    use SoftDeletes;

    protected string $tableName = 'documents';

    public const ACTIVE = 'active';

    public const VOID = 'void';

    /** 文档类型：与电子厂资料柜的抽屉一一对应。 */
    public const TYPES = [
        'spec' => '规格书',
        'drawing' => '图纸',
        'cert' => '认证证书',
        'test_report' => '测试报告',
        'inspection' => '检验标准',
        'process' => '工艺文件',
        'bom_file' => 'BOM 文件',
        'packaging' => '包装文件',
        'manual' => '说明书',
        'other' => '其他',
    ];

    /** 密级：public 公开 / internal 内部 / confidential 机密 / secret 绝密。 */
    public const LEVELS = [
        'public' => '公开',
        'internal' => '内部',
        'confidential' => '机密',
        'secret' => '绝密',
    ];

    public const STATUSES = [
        self::ACTIVE => '有效',
        self::VOID => '作废',
    ];

    protected $casts = [
        'current_version_id' => 'integer',
        'version_count' => 'integer',
        'owner_id' => 'integer',
        'deleted_at' => 'datetime',
    ];

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class, 'document_id')->orderByDesc('id');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class, 'current_version_id');
    }

    public function links(): HasMany
    {
        return $this->hasMany(DocumentLink::class, 'document_id');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->doc_type] ?? $this->doc_type;
    }

    public function levelLabel(): string
    {
        return self::LEVELS[$this->confidentiality] ?? $this->confidentiality;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function levelTone(): string
    {
        return match ($this->confidentiality) {
            'secret' => 'danger',
            'confidential' => 'warn',
            'public' => 'ok',
            default => '',
        };
    }

    public function isRestricted(): bool
    {
        return in_array($this->confidentiality, ['confidential', 'secret'], true);
    }

    public function versionLabel(): string
    {
        return $this->currentVersion?->version_no ?? '—';
    }

    public function sizeText(): string
    {
        $size = (int) ($this->currentVersion?->size ?? 0);

        if ($size >= 1048576) {
            return number_format($size / 1048576, 2).' MB';
        }

        return number_format($size / 1024, 1).' KB';
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::ACTIVE);
    }
}