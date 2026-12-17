<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\CodeRule;
use ElectronicsBom\Models\MaterialCategory;
use ElectronicsBom\Services\MaterialCodeService;
use Livewire\Component;
use RuntimeException;

class CodingSettings extends Component
{
    public string $categoryId = '';

    public int $count = 10;

    /** @var array<int, string> */
    public array $reserved = [];

    public string $message = '';

    public function preview(): void
    {
        $this->validate(['categoryId' => 'required|integer']);

        try {
            $category = MaterialCategory::query()->findOrFail((int) $this->categoryId);
            $this->reserved = app(MaterialCodeService::class)->preview($category, 5);
            $this->message = '预览（不占用流水号）';
        } catch (RuntimeException $e) {
            $this->addError('categoryId', $e->getMessage());
        }
    }

    public function reserve(): void
    {
        $this->validate([
            'categoryId' => 'required|integer',
            'count' => 'required|integer|min:1|max:500',
        ]);

        try {
            $category = MaterialCategory::query()->findOrFail((int) $this->categoryId);
            $this->reserved = app(MaterialCodeService::class)->reserve($category, $this->count);
            $this->message = sprintf('已预留 %d 个料号，请按顺序分配给新物料', count($this->reserved));
        } catch (RuntimeException $e) {
            $this->addError('categoryId', $e->getMessage());
        }
    }

    public function render()
    {
        $service = app(MaterialCodeService::class);
        $middles = MaterialCategory::query()->ofLevel(2)->with('parent')->orderBy('path')->get();
        $rules = CodeRule::query()->whereIn('category_id', $middles->pluck('id'))->get()->keyBy('category_id');

        $rows = $middles->map(function (MaterialCategory $category) use ($service, $rules): array {
            $rule = $rules->get($category->getKey());
            $serial = $rule ? (int) $rule->next_serial : 1;
            $formatted = $service->format($service->compose($category, $serial, (int) ($rule->serial_length ?? 6)));

            return [
                'category' => $category,
                'rule' => $rule,
                // 小类码在新建物料时才确定，这里用 XX 占位展示下一个流水号
                'next' => (string) preg_replace('/^([A-Z]{2})-(\d{2})-\d{2}-/', '$1-$2-XX-', $formatted),
                'used' => max(0, $serial - 1),
            ];
        });

        return view('electronics-bom::livewire.coding-settings', [
            'rows' => $rows,
            'options' => MaterialCategory::options(),
        ])->layout('electronics-bom::layouts.app', ['title' => '编码规则']);
    }
}