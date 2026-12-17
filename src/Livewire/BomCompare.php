<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomSnapshot;
use ElectronicsBom\Services\BomCompareService;
use Livewire\Component;

class BomCompare extends Component
{
    public ?int $fromId = null;

    public ?int $toId = null;

    public function diff(): array
    {
        if (! $this->fromId || ! $this->toId || $this->fromId === $this->toId) {
            return [];
        }

        return app(BomCompareService::class)->compare(
            BomSnapshot::findOrFail($this->fromId),
            BomSnapshot::findOrFail($this->toId)
        );
    }

    /**
     * 差异清单导出（CSV）：变更类型 / 条目 / 位号 / 字段 / 原值 / 新值。
     */
    public function exportDiff()
    {
        $rows = $this->diffRows();

        if ($rows === []) {
            session()->flash('ebom.error', '请选择两个不同的快照版本再导出差异。');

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

        $rows = [[
            '变更类型',
            '条目 ID',
            '位号',
            '字段',
            '原值',
            '新值',
            '基准版本',
            '对比版本',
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
                $rows[] = [
                    $label[$kind] ?? $kind,
                    (string) ($entry['item_id'] ?? ''),
                    $format($entry['designators'] ?? ''),
                    $kind === 'cost_changed' ? 'unit_price_minor' : (string) ($entry['field'] ?? ''),
                    $format($entry['from'] ?? ''),
                    $format($entry['to'] ?? ''),
                    (string) ($from->meta['project']['version'] ?? $from->version),
                    (string) ($to->meta['project']['version'] ?? $to->version),
                ];
            }
        }

        return $rows;
    }

    public function render()
    {
        $snapshots = BomSnapshot::latest()->get();

        return view('electronics-bom::livewire.compare-panel', [
            'snapshots' => $snapshots,
            'diff' => $this->diff(),
        ])->layout('electronics-bom::layouts.app', ['title' => '版本对比']);
    }
}
