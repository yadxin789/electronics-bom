<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\CodeRule;
use ElectronicsBom\Services\SettingService;
use ElectronicsBom\Support\AuthorizesBomActions;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Throwable;

/**
 * 系统设置（T605）：存储上限 / 搜索驱动 / 标签默认值 / 六项功能开关，保存后下一次请求即生效。
 */
class Settings extends Component
{
    use AuthorizesBomActions;

    public int $maxMb = 50;

    public int $retentionDays = 30;

    public string $searchDriver = 'auto';

    public string $labelTemplate = '70x50';

    public int $labelCopies = 1;

    public bool $autoPrint = false;

    /** @var array<string,bool> */
    public array $features = [];

    public ?string $flash = null;

    public string $flashTone = 'ok';

    public function mount(): void
    {
        $settings = app(SettingService::class);

        $this->maxMb = (int) $settings->get('documents.max_mb', 50);
        $this->retentionDays = (int) $settings->get('documents.retention_days', 30);
        $this->searchDriver = (string) $settings->get('search.driver', 'auto');
        $this->labelTemplate = (string) $settings->get('labels.default_template', '70x50');
        $this->labelCopies = (int) $settings->get('labels.copies', 1);
        $this->autoPrint = (bool) $settings->get('labels.auto_print', false);

        foreach (['alternates', 'ecn', 'specs', 'quotes', 'material_library', 'excel_export'] as $feature) {
            $this->features[$feature] = (bool) $settings->get('features.'.$feature, true);
        }
    }

    public function save(): void
    {
        $this->authorizeBom('bom.settings.manage');

        $this->validate([
            'maxMb' => 'required|integer|min:1|max:512',
            'retentionDays' => 'required|integer|min:1|max:3650',
            'searchDriver' => ['required', Rule::in(SettingService::DRIVERS)],
            'labelTemplate' => ['required', Rule::in(SettingService::LABEL_TEMPLATES)],
            'labelCopies' => 'required|integer|min:1|max:200',
            'autoPrint' => 'boolean',
        ], [], [
            'maxMb' => '单文件上限',
            'retentionDays' => '回收站保留天数',
            'searchDriver' => '搜索驱动',
            'labelTemplate' => '默认标签规格',
            'labelCopies' => '默认打印份数',
        ]);

        $values = [
            'documents.max_mb' => $this->maxMb,
            'documents.retention_days' => $this->retentionDays,
            'search.driver' => $this->searchDriver,
            'labels.default_template' => $this->labelTemplate,
            'labels.copies' => $this->labelCopies,
            'labels.auto_print' => $this->autoPrint,
        ];

        foreach ($this->features as $feature => $enabled) {
            if (array_key_exists('features.'.$feature, SettingService::DEFAULTS)) {
                $values['features.'.$feature] = (bool) $enabled;
            }
        }

        try {
            app(SettingService::class)->setMany($values);
        } catch (Throwable $e) {
            $this->flash = '保存失败：'.$e->getMessage();
            $this->flashTone = 'warn';

            return;
        }

        $this->flash = '设置已保存，下一次页面加载开始生效（功能开关会影响菜单与路由）。';
        $this->flashTone = 'ok';
    }

    public function render()
    {
        return view('electronics-bom::livewire.settings', [
            'rules' => CodeRule::query()->with('category')->orderBy('id')->get(),
            'drivers' => SettingService::DRIVERS,
            'templates' => SettingService::LABEL_TEMPLATES,
            'storagePath' => config('electronics-bom.storage.disk', 'ebom'),
            'uploadBytes' => config('electronics-bom.documents.max_bytes'),
        ])->layout('electronics-bom::layouts.app', ['title' => '系统设置']);
    }
}