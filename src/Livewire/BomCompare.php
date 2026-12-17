<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomSnapshot;
use ElectronicsBom\Services\BomCompareService;
use ElectronicsBom\Services\SnapshotService;
use Livewire\Component;

class BomCompare extends Component
{
    public ?int $fromId = null;

    public ?int $toId = null;

    public string $error = '';

    public function mount(): void
    {
        $this->fromId = request()->integer('from') ?: null;
        $this->toId = request()->integer('to') ?: null;

        if ($this->fromId && $this->toId && $this->fromId === $this->toId) {
            $this->toId = null;
        }
    }

    public function diff(): array
    {
        $this->error = '';

        if (! $this->fromId || ! $this->toId || $this->fromId === $this->toId) {
            return [];
        }

        $from = BomSnapshot::findOrFail($this->fromId);
        $to = BomSnapshot::findOrFail($this->toId);

        $snapshots = app(SnapshotService::class);

        foreach ([$from, $to] as $snapshot) {
            if (! $snapshots->verifyIntegrity($snapshot)) {
                $this->error = '快照 '.$snapshot->version.' 内容校验失败（可能被篡改），已拒绝对比与导出。';

                return [];
            }
        }

        return app(BomCompareService::class)->compare($from, $to);
    }

    /**
     * 差异清单导出（CSV）：变更类型 / 条目 / 位号 / 字段 / 原值 / 新值 / 版本 / 层级 / 行号 / 料号 / 名称。
     */
    public function exportDiff()
    {
        $rows = $this->diffRows();

        if ($rows === []) {
            session()->flash('ebom.error', $this->error ?: '请选择两个不同的快照版本再导出差异。');

            return null;
        }

        $csv = implode("\n", array_map(fn (array $row): string => implode(',', array_map(
            fn ($cell): string => '"'.str_replace('"', '""', (string) $cell).'"',
            $row
        )), $rows));

        return response()->streamDownload(function () use ($csv): void {
            echo "\xEF\xBB\xBF".$csv;
        }, 'bom-diff.csv');
    }

    /**
     * @return array<int, array<int, string>> 表头 + 差异行
     */
    public function diffRows(): array
    {
        $diff = $this->diff();

        if ($diff === []) {
            return [];
        }

        $from = BomSnapshot::findOrFail($this->fromId);
        $to = BomSnapshot::findOrFail($this->toId);

        $names = app(BomCompareService::class)->materialNames($diff['added'], $diff['removed'], $diff['changed']);

        $rows = [[
            '变更类型',
            '条目 ID',
            '位号',
            '字段',
            '原值',
            '新值',
            '基准版本',
            '对比版本',
            '层级',
            '行号',
            '料号',
            '名称',
        ]];

        $format = static function ($value): string {
            if (is_array($value)) {
                return implode(',', array_map('strval', $value));
            }

            return (string) $value;
        };

        $label = ['added' => '新增', 'removed' => '删除', 'changed' => '参数变更', 'cost_changed' => '成本变化'];

        foreach ($diff as $kind => $entries) {
            foreach ($entries as $entry) {
                $item = $entry['item'] ?? $entry;
                $materialId = (int) ($item['material_id'] ?? 0);

                $rows[] = [
                    $label[$kind] ?? $kind,
                    (string) ($entry['item_id'] ?? ($item['id'] ?? '')),
                    $format($entry['designators'] ?? ($item['designators'] ?? '')),
                    $kind === 'cost_changed' ? 'unit_price_minor' : (string) ($entry['field'] ?? ''),
                    $format($entry['from'] ?? ''),
                    $format($entry['to'] ?? ''),
                    (string) ($from->meta['project']['version'] ?? $from->version),
                    (string) ($to->meta['project']['version'] ?? $to->version),
                    $format($item['level'] ?? ''),
                    $format($item['line_no'] ?? ''),
                    (string) ($item['part_number'] ?? ($item['material']['part_number'] ?? '')),
                    $names[$materialId] ?? '',
                ];
            }
        }

        return $rows;
    }

    public function render()
    {
        $snapshots = BomSnapshot::latest()->get();
        $diff = $this->diff();
        $names = $diff === [] ? [] : app(BomCompareService::class)->materialNames(
            $diff['added'] ?? [], $diff['removed'] ?? [], $diff['changed'] ?? [], $diff['cost_changed'] ?? []
        );

        return view('electronics-bom::livewire.compare-panel', [
            'snapshots' => $snapshots,
            'diff' => $diff,
            'names' => $names,
            'fields' => [
                'material_id' => '物料',
                'designators' => '位号',
                'quantity' => '用量',
                'attrition' => '损耗率',
                'unit_price' => '单价',
                'supplier_id' => '供应商',
                'supplier_part_id' => '供应商料号',
                'assembly_method' => '装配方式',
                'is_critical' => '关键件',
                'flags' => '标记',
                'notes' => '备注',
            ],
        ])->layout('electronics-bom::layouts.app', ['title' => '版本对比']);
    }
}