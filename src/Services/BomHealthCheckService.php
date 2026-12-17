<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Dsl\TemplateLoader;
use ElectronicsBom\Models\AlternateItem;
use ElectronicsBom\Models\Attachment;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;

/**
 * BOM 健康检查（D08）：集中列出 7 类问题，按严重级别分类。
 */
class BomHealthCheckService
{
    public function __construct(
        protected CostCalculator $cost,
        protected TemplateLoader $templates,
        protected ParameterWarningService $warnings,
    ) {
    }

    /**
     * @return array<int, array{severity: string, category: string, message: string}>
     */
    public function check(BomProject $project, float $targetQty = 1): array
    {
        $issues = [];

        foreach ($project->items as $item) {
            $line = $this->cost->forItem($item, $targetQty);
            $label = $item->material?->part_number ?? ('条目#'.$item->id);

            if ($line['missing_price']) {
                $issues[] = $this->issue('error', '缺价', "{$label} 缺少阶梯报价，成本未计入总价。");
            }

            if ($line['below_moq']) {
                $issues[] = $this->issue('warn', '未达 MOQ', "{$label} 目标数量低于最小起订量，按最小档价计算。");
            }

            if (! Attachment::query()->where('attachable_type', BomItem::class)
                ->where('attachable_id', $item->id)->where('category', Attachment::SPEC)->exists()) {
                $issues[] = $this->issue('warn', '缺规格书', "{$label} 未绑定规格书 PDF。");
            }

            if ($item->material?->lifecycle === Material::OBSOLETE) {
                $issues[] = $this->issue('error', '禁用物料', "{$label} 生命周期为禁用，请确认是否替代。");
            }

            $issues = array_merge($issues, $this->parameterIssues($item));
            $issues = array_merge($issues, $this->alternateIssues($item));
        }

        if (! $project->validated) {
            $issues[] = $this->issue('error', '未验证', 'BOM 尚未通过验证，不能发布。');
        }

        return $issues;
    }

    protected function parameterIssues(BomItem $item): array
    {
        $material = $item->material;

        if (! $material || ! $material->category_key) {
            return [];
        }

        $fields = $this->templates->fieldsFor($material->category_key);
        $notes = $this->extractNotes($item);
        $warnings = $this->warnings->evaluate($material->parameters ?? [], $fields, $notes);

        return array_map(
            fn (array $warning): array => $this->issue('warn', '参数越限', $warning['message']),
            $warnings
        );
    }

    protected function alternateIssues(BomItem $item): array
    {
        $material = $item->material;

        if (! $material) {
            return [];
        }

        $groupTable = (new \ElectronicsBom\Models\AlternateGroup())->getTable();
        $itemTable = (new AlternateItem())->getTable();

        return AlternateItem::query()
            ->join($groupTable, "{$itemTable}.group_id", '=', "{$groupTable}.id")
            ->where("{$groupTable}.material_id", $material->id)
            ->where("{$itemTable}.level", AlternateItem::LIMITED)
            ->whereNull("{$itemTable}.limitation_note")
            ->get()
            ->map(fn (): array => $this->issue('error', '替代缺备注', "{$material->part_number} 的有限替代未填写限制备注。"))
            ->all();
    }

    protected function extractNotes(BomItem $item): array
    {
        $notes = [];

        if (! is_array($item->notes)) {
            return $notes;
        }

        foreach ($item->notes as $note) {
            if (is_array($note) && isset($note['fieldId'], $note['note'])) {
                $notes[$note['fieldId']] = $note['note'];
            }
        }

        return $notes;
    }

    protected function issue(string $severity, string $category, string $message): array
    {
        return ['severity' => $severity, 'category' => $category, 'message' => $message];
    }
}
