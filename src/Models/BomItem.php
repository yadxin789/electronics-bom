<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class BomItem extends BaseModel
{
    protected string $tableName = 'items';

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