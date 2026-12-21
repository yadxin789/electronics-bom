<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class BomItem extends BaseModel
{
    protected string $tableName = 'items';

    /** 产品 BOM 的六个子表 */
    public const CATEGORY_ELECTRONIC = 'electronic';
    public const CATEGORY_PLASTIC = 'plastic';
    public const CATEGORY_HARDWARE = 'hardware';
    public const CATEGORY_ASSEMBLY = 'assembly';
    public const CATEGORY_AUXILIARY = 'auxiliary';
    public const CATEGORY_PACKAGING = 'packaging';

    public const CATEGORIES = [
        self::CATEGORY_ELECTRONIC => '电子料',
        self::CATEGORY_PLASTIC => '塑胶料',
        self::CATEGORY_HARDWARE => '五金料',
        self::CATEGORY_ASSEMBLY => '部件料',
        self::CATEGORY_AUXILIARY => '辅料',
        self::CATEGORY_PACKAGING => '包装料',
    ];

    public const FLAG_OPTIONAL = 'optional';
    public const FLAG_CONSUMABLE = 'consumable';
    public const FLAG_INHERITED = 'inherited';
    public const FLAG_EXCLUDE_COST = 'exclude_from_cost';
    public const FLAG_HIDE_IN_QUOTE = 'hide_in_quote';

    public const ASSEMBLY_SMT = 'SMT';
    public const ASSEMBLY_DIP = 'DIP';
    public const ASSEMBLY_HAND = 'hand_solder';
    public const ASSEMBLY_ASSEMBLY = 'assembly';
    public const ASSEMBLY_PACKING = 'packing';

    public const ASSEMBLY_METHODS = [
        self::ASSEMBLY_SMT => 'SMT 贴片',
        self::ASSEMBLY_DIP => 'DIP 插件',
        self::ASSEMBLY_HAND => '手焊',
        self::ASSEMBLY_ASSEMBLY => '整机组装',
        self::ASSEMBLY_PACKING => '包装',
    ];

    protected $casts = [
        'designators' => 'array',
        'flags' => 'array',
        'attrs' => 'array',
        'quantity' => 'float',
        'attrition' => 'float',
        'setup_quantity' => 'float',
        'rounding_multiple' => 'float',
        'piece_count' => 'float',
        'line_no' => 'integer',
        'level' => 'integer',
        'is_critical' => 'boolean',
        'unit_price' => 'float',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(BomProject::class, 'project_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function supplierPart(): BelongsTo
    {
        return $this->belongsTo(SupplierPart::class, 'supplier_part_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * 判断是否带有指定条目标记。
     */
    public function hasFlag(string $flag): bool
    {
        return in_array($flag, $this->flags ?? [], true);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? (string) $this->category;
    }

    /**
     * 六类子表统一取值入口：先看行上的列/attrs 覆盖，再回落到物料主数据。
     *
     * 电子料的 value / footprint / spec 是三列独立数据，不互相顶替。
     */
    public function columnValue(string $key, ?float $targetQuantity = null): mixed
    {
        $attrs = $this->attrs ?? [];

        return match ($key) {
            'part_number' => $this->material?->display_part_number,
            'name' => $attrs['name'] ?? $this->material?->name,
            // material 同时是关联方法名，取属性会拿到模型对象，这里只取子表字段值
            'material' => $attrs['material'] ?? null,
            'value' => $this->value ?: ($attrs['value'] ?? $this->material?->name),
            'footprint' => $this->footprint ?: ($attrs['footprint'] ?? $this->material?->package),
            'spec' => $this->spec ?: ($attrs['spec'] ?? $this->material?->spec_text),
            'datasheet' => $this->datasheet ?: ($attrs['datasheet'] ?? null),
            'device_type' => $this->device_type ?: ($attrs['device_type'] ?? null),
            'library_ref' => $this->library_ref ?: ($attrs['library_ref'] ?? null),
            'sheet_name' => $this->sheet_name ?: ($attrs['sheet_name'] ?? null),
            'side' => $this->side ?: ($attrs['side'] ?? null),
            'alt_mpn' => $this->alt_mpn ?: ($attrs['alt_mpn'] ?? $this->material?->mpns?->get(1)?->mpn),
            'supplier2' => $this->supplier2 ?: ($attrs['supplier2'] ?? null),
            'spn2' => $this->spn2 ?: ($attrs['spn2'] ?? null),
            'source_tool' => $this->source_tool ?: ($attrs['source_tool'] ?? null),
            'manufacturer' => $attrs['manufacturer'] ?? ($this->material?->brand?->name ?? $this->primaryMpn()?->manufacturer?->name),
            'mpn' => $attrs['mpn'] ?? $this->primaryMpn()?->mpn,
            'supplier' => $attrs['supplier'] ?? $this->effectiveSupplier()?->name,
            'spn' => $attrs['spn'] ?? $this->effectiveSupplierPart()?->spn,
            'category' => $this->categoryLabel(),
            'amount' => $this->amount($targetQuantity ?? 1.0),
            default => $this->getAttribute($key) ?? ($attrs[$key] ?? null),
        };
    }

    public function primaryMpn(): ?MaterialMpn
    {
        return $this->material?->mpns?->first();
    }

    public function effectiveSupplier(): ?Supplier
    {
        $id = $this->effectiveSupplierId();

        return $id ? ($this->supplier ?: Supplier::query()->find($id)) : null;
    }

    /**
     * 行上实际生效的供应商：行级覆盖优先，其次物料默认供应商。
     */
    public function effectiveSupplierId(): ?int
    {
        return $this->supplier_id ? (int) $this->supplier_id : ($this->material?->default_supplier_id ? (int) $this->material->default_supplier_id : null);
    }

    /**
     * 行上实际生效的供应商料号：行级覆盖优先，其次默认 SPN。
     */
    public function effectiveSupplierPart(): ?SupplierPart
    {
        if ($this->supplierPart) {
            return $this->supplierPart;
        }

        if ($this->material?->defaultSupplierPart) {
            return $this->material->defaultSupplierPart;
        }

        return $this->material?->supplierParts?->first();
    }

    /**
     * 单价：行级覆盖优先，其次阶梯价匹配（按需求量取满足 MOQ 的最高档），都没有则 null（缺价，不按 0 计）。
     */
    public function effectiveUnitPrice(?float $targetQuantity = null): ?float
    {
        if ($this->unit_price !== null) {
            return (float) $this->unit_price;
        }

        $tier = $this->matchedTier($targetQuantity);

        return $tier ? (float) $tier->unit_price : null;
    }

    protected function matchedTier(?float $targetQuantity = null): ?QuoteTier
    {
        $quantity = $targetQuantity !== null ? $targetQuantity : $this->requiredQuantity();
        $part = $this->effectiveSupplierPart();

        $query = QuoteTier::query()
            ->where('moq', '<=', $quantity)
            ->orderByDesc('moq');

        if ($part) {
            $tier = (clone $query)->where('supplier_part_id', $part->getKey())->first();

            if ($tier) {
                return $tier;
            }
        }

        if ($this->material_id) {
            return $query->where('material_id', $this->material_id)->first();
        }

        return null;
    }

    /**
     * 需求量 = ceil((基础用量 × 目标数量 × (1+损耗率) + 准备量) / 取整倍数) × 取整倍数。
     */
    public function requiredQuantity(float $targetQuantity = 1.0, bool $withAttrition = true, bool $withSetup = true): float
    {
        $base = (float) $this->quantity * $targetQuantity;

        if ($withAttrition) {
            $base *= 1 + ((float) $this->attrition / 100);
        }

        if ($withSetup) {
            $base += (float) $this->setup_quantity;
        }

        $multiple = (float) $this->rounding_multiple > 0 ? (float) $this->rounding_multiple : 1.0;

        return ceil($base / $multiple) * $multiple;
    }

    public function amount(float $targetQuantity = 1.0, bool $withAttrition = true): ?float
    {
        $quantity = $this->requiredQuantity($targetQuantity, $withAttrition);
        $price = $this->effectiveUnitPrice($quantity);

        if ($price === null) {
            return null;
        }

        return round($quantity * $price, 4);
    }

    public function levelLabel(): string
    {
        return 'L'.max(1, (int) $this->level);
    }
}