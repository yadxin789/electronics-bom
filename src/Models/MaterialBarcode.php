<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class MaterialBarcode extends BaseModel
{
    protected string $tableName = 'material_barcodes';

    public const TYPES = ['ean13', 'upca', 'code128', 'qr', 'manufacturer'];

    public const SOURCES = ['manufacturer', 'supplier', 'internal'];

    protected $casts = [
        'is_primary' => 'boolean',
        'print_count' => 'integer',
        'last_printed_at' => 'datetime',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    protected static function booted(): void
    {
        static::saving(function (self $barcode): void {
            $type = $barcode->type ?: 'code128';

            if (! in_array($type, self::TYPES, true)) {
                throw new RuntimeException('不支持的条码类型：'.$type);
            }

            if (! in_array($barcode->source ?: 'manufacturer', self::SOURCES, true)) {
                throw new RuntimeException('不支持的条码来源：'.$barcode->source);
            }

            if (blank($barcode->value)) {
                throw new RuntimeException('条码内容不能为空');
            }
        });

        static::saved(function (self $barcode): void {
            if (! $barcode->is_primary) {
                return;
            }

            static::query()
                ->where('material_id', $barcode->material_id)
                ->whereKeyNot($barcode->getKey())
                ->update(['is_primary' => false]);

            Material::query()
                ->whereKey($barcode->material_id)
                ->update(['barcode_primary_id' => $barcode->getKey()]);
        });
    }
}