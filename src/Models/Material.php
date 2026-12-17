<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Material extends BaseModel
{
    protected string $tableName = 'materials';

    public const SAMPLE = 'sample';
    public const PRODUCTION = 'production';
    public const OBSOLETE = 'obsolete';
    public const DISCONTINUED = 'discontinued';

    public const TYPES = [
        'purchased' => '采购件',
        'manufactured' => '自制件',
        'outsourced' => '委外件',
        'virtual' => '虚拟件',
    ];

    public const COMPLIANCE = [
        'compliant' => '符合',
        'non_compliant' => '不符合',
        'unknown' => '未评估',
    ];

    protected $casts = [
        'parameters' => 'array',
        'is_critical' => 'boolean',
        'code_locked' => 'boolean',
        'weight' => 'decimal:4',
        'moq' => 'decimal:4',
        'lead_time_days' => 'integer',
        'merged_into_id' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(MaterialCategory::class, 'category_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function barcodes(): HasMany
    {
        return $this->hasMany(MaterialBarcode::class, 'material_id');
    }

    public function primaryBarcode(): HasOne
    {
        return $this->hasOne(MaterialBarcode::class, 'material_id')->where('is_primary', true);
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(PartNumberAlias::class, 'material_id');
    }

    public function defaultSupplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'default_supplier_id');
    }

    public function defaultSupplierPart(): BelongsTo
    {
        return $this->belongsTo(SupplierPart::class, 'default_supplier_part_id');
    }

    public function mpns(): HasMany
    {
        return $this->hasMany(MaterialMpn::class, 'material_id');
    }

    public function supplierParts(): HasMany
    {
        return $this->hasMany(SupplierPart::class, 'material_id');
    }

    public function quoteTiers(): HasMany
    {
        return $this->hasMany(QuoteTier::class, 'material_id');
    }

    public function alternateGroup(): HasOne
    {
        return $this->hasOne(AlternateGroup::class, 'material_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function scopeByPartNumber($query, string $partNumber)
    {
        return $query->where('part_number', $partNumber);
    }

    /**
     * 显示料号：12 位规则码按 2-2-2-6 分组，其他格式原样返回。
     */
    public function getDisplayPartNumberAttribute(): string
    {
        $code = (string) $this->part_number;

        if (preg_match('/^[A-Z]{2}\d{10}$/', $code)) {
            return substr($code, 0, 2).'-'.substr($code, 2, 2).'-'.substr($code, 4, 2).'-'.substr($code, 6);
        }

        return $code;
    }

    public function getCategoryLabelAttribute(): string
    {
        return $this->category?->name ?? (string) $this->category_key;
    }
}