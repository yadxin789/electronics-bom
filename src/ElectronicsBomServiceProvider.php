<?php

namespace ElectronicsBom;

use ElectronicsBom\Console\DemoCheckCommand;
use ElectronicsBom\Console\DemoDataCommand;
use ElectronicsBom\Console\InstallCommand;
use ElectronicsBom\Console\MigrateDocumentsCommand;
use ElectronicsBom\Console\PurgeDocumentsCommand;
use ElectronicsBom\Console\RebuildSearchIndexCommand;
use ElectronicsBom\Console\SearchBenchmarkCommand;
use ElectronicsBom\Console\SeedCategoriesCommand;
use ElectronicsBom\Console\UninstallCommand;
use ElectronicsBom\Console\UpgradeV2Command;
use ElectronicsBom\Console\ValidateTemplateCommand;
use ElectronicsBom\Livewire\AlternatePanel;
use ElectronicsBom\Livewire\AttachmentPanel;
use ElectronicsBom\Livewire\BomCompare;
use ElectronicsBom\Livewire\BomTree;
use ElectronicsBom\Livewire\CategoryManager;
use ElectronicsBom\Livewire\CategoryTree;
use ElectronicsBom\Livewire\CodingSettings;
use ElectronicsBom\Livewire\CommandPalette;
use ElectronicsBom\Livewire\DocumentCenter;
use ElectronicsBom\Livewire\DocumentPanel;
use ElectronicsBom\Livewire\EcnCenter;
use ElectronicsBom\Livewire\EcnDetail;
use ElectronicsBom\Livewire\EcnTimeline;
use ElectronicsBom\Livewire\ExportCenter;
use ElectronicsBom\Livewire\ExportPanel;
use ElectronicsBom\Livewire\GlobalSearch;
use ElectronicsBom\Livewire\HealthPanel;
use ElectronicsBom\Livewire\ImportWizard;
use ElectronicsBom\Livewire\ItemEditor;
use ElectronicsBom\Livewire\ItemTable;
use ElectronicsBom\Livewire\LabelPrinter;
use ElectronicsBom\Livewire\MaterialDetail;
use ElectronicsBom\Livewire\MaterialForm;
use ElectronicsBom\Livewire\MaterialList;
use ElectronicsBom\Livewire\MpnPanel;
use ElectronicsBom\Livewire\ProjectEditor;
use ElectronicsBom\Livewire\ProjectList;
use ElectronicsBom\Livewire\ProjectTimeline;
use ElectronicsBom\Livewire\QuotePanel;
use ElectronicsBom\Livewire\Settings;
use ElectronicsBom\Livewire\VersionPanel;
use ElectronicsBom\Livewire\WhereUsed;
use ElectronicsBom\Livewire\Workbench;
use ElectronicsBom\Models\AlternateGroup;
use ElectronicsBom\Models\AlternateItem;
use ElectronicsBom\Models\Attachment;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\QuoteTier;
use ElectronicsBom\Observers\BomObserver;
use ElectronicsBom\Search\FtsSearchDriver;
use ElectronicsBom\Services\SettingService;
use ElectronicsBom\Support\FeatureGate;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class ElectronicsBomServiceProvider extends ServiceProvider
{
    /**
     * 注册包服务：合并配置（命令与发布在 boot 中处理）。
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/electronics-bom.php',
            'electronics-bom'
        );

        // 产品 BOM 六类子表的字段字典（电子/塑胶/五金/部件/辅料/包装）
        $this->mergeConfigFrom(
            __DIR__.'/../config/bom-categories.php',
            'bom-categories'
        );

        // 主流 EDA 的 BOM 列名档案（Altium / KiCad / OrCAD / PADS / 立创EDA / Xpedition）
        $this->mergeConfigFrom(
            __DIR__.'/../config/bom-eda-profiles.php',
            'bom-eda-profiles'
        );

        // 主流结构设计软件的 BOM 列名档案（塑胶料 / 五金料）
        $this->mergeConfigFrom(
            __DIR__.'/../config/bom-cad-profiles.php',
            'bom-cad-profiles'
        );

        // 导入时按名称/规格自动归类的关键词规则（电子料等）
        $this->mergeConfigFrom(
            __DIR__.'/../config/bom-material-rules.php',
            'bom-material-rules'
        );

        $this->app->singleton(SettingService::class);
    }

    /**
     * 引导包：发布资源、加载迁移/路由/视图/翻译、注册命令与默认权限。
     */
    public function boot(): void
    {
        $this->publishResources();

        // 先应用宿主在设置页改过的配置（功能开关/存储/搜索驱动），再注册路由与组件
        $this->app->make(SettingService::class)->applyToConfig();

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'electronics-bom');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'electronics-bom');

        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
                UninstallCommand::class,
                ValidateTemplateCommand::class,
                SeedCategoriesCommand::class,
                MigrateDocumentsCommand::class,
                PurgeDocumentsCommand::class,
                RebuildSearchIndexCommand::class,
                SearchBenchmarkCommand::class,
                UpgradeV2Command::class,
                DemoCheckCommand::class,
                DemoDataCommand::class,
            ]);
        }

        $this->defineDefaultGates();
        $this->registerObservers();
        $this->registerSearchSync();
        $this->registerLivewireComponents();
    }

    /**
     * 注册 Livewire 组件别名，关闭的功能不注册组件（D19/G12）。
     */
    protected function registerLivewireComponents(): void
    {
        $features = app(FeatureGate::class);

        Livewire::component('ebom-project-list', ProjectList::class);
        Livewire::component('ebom-project-editor', ProjectEditor::class);
        Livewire::component('ebom-bom-tree', BomTree::class);
        Livewire::component('ebom-item-table', ItemTable::class);
        Livewire::component('ebom-item-editor', ItemEditor::class);
        Livewire::component('ebom-health-panel', HealthPanel::class);
        Livewire::component('ebom-compare', BomCompare::class);
        Livewire::component('ebom-where-used', WhereUsed::class);
        Livewire::component('ebom-mpn-panel', MpnPanel::class);
        Livewire::component('ebom-version-panel', VersionPanel::class);

        // v2 物料主数据（P0 页面）
        Livewire::component('ebom-material-list', MaterialList::class);
        Livewire::component('ebom-material-form', MaterialForm::class);
        Livewire::component('ebom-material-detail', MaterialDetail::class);
        Livewire::component('ebom-category-manager', CategoryManager::class);
        Livewire::component('ebom-coding-settings', CodingSettings::class);
        Livewire::component('ebom-global-search', GlobalSearch::class);

        // v2 文档中心
        Livewire::component('ebom-document-center', DocumentCenter::class);
        Livewire::component('ebom-document-panel', DocumentPanel::class);

        // v2 工作台与命令面板
        Livewire::component('ebom-workbench', Workbench::class);
        Livewire::component('ebom-command-palette', CommandPalette::class);

        // v2 变更管理
        Livewire::component('ebom-ecn-center', EcnCenter::class);
        Livewire::component('ebom-ecn-detail', EcnDetail::class);
        Livewire::component('ebom-project-timeline', ProjectTimeline::class);

        // v2 标签 / 导出中心 / 设置
        Livewire::component('ebom-label-printer', LabelPrinter::class);
        Livewire::component('ebom-export-center', ExportCenter::class);
        Livewire::component('ebom-settings', Settings::class);

        if ($features->enabled('material_library')) {
            Livewire::component('ebom-category-tree', CategoryTree::class);
            Livewire::component('ebom-import', ImportWizard::class);
        }

        if ($features->enabled('alternates')) {
            Livewire::component('ebom-alternate-panel', AlternatePanel::class);
        }

        if ($features->enabled('quotes')) {
            Livewire::component('ebom-quote-panel', QuotePanel::class);
        }

        if ($features->enabled('ecn')) {
            Livewire::component('ebom-ecn-timeline', EcnTimeline::class);
        }

        if ($features->enabled('specs')) {
            Livewire::component('ebom-attachment-panel', AttachmentPanel::class);
        }

        if ($features->enabled('excel_export')) {
            Livewire::component('ebom-export', ExportPanel::class);
        }
    }

    /**
     * 注册模型观察者：BOM 变更自动生成 ECN（B23）。
     */
    protected function registerObservers(): void
    {
        foreach ([
            BomProject::class,
            BomItem::class,
            AlternateGroup::class,
            AlternateItem::class,
            QuoteTier::class,
            Attachment::class,
        ] as $model) {
            $model::observe(BomObserver::class);
        }
    }

    /**
     * 物料写操作后增量同步全文索引（FTS 不可用时 sync 内部直接返回）。
     */
    protected function registerSearchSync(): void
    {
        if (config('electronics-bom.search.driver', 'auto') === 'like') {
            return;
        }

        $sync = function (Material $material): void {
            try {
                app(FtsSearchDriver::class)->sync((int) $material->getKey());
            } catch (\Throwable) {
                // 索引同步失败不影响主流程，可 `ebom:search-rebuild` 修复
            }
        };

        Material::saved($sync);
        Material::deleted($sync);
    }

    /**
     * 发布可覆盖资源到宿主应用。
     */
    protected function publishResources(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/electronics-bom.php' => $this->app->configPath('electronics-bom.php'),
            __DIR__.'/../config/bom-categories.php' => $this->app->configPath('bom-categories.php'),
            __DIR__.'/../config/bom-eda-profiles.php' => $this->app->configPath('bom-eda-profiles.php'),
            __DIR__.'/../config/bom-cad-profiles.php' => $this->app->configPath('bom-cad-profiles.php'),
            __DIR__.'/../config/bom-material-rules.php' => $this->app->configPath('bom-material-rules.php'),
        ], 'ebom-config');

        $this->publishes([
            __DIR__.'/../resources/templates' => $this->app->resourcePath('templates/electronics-bom'),
        ], 'ebom-templates');

        $this->publishes([
            __DIR__.'/../resources/views' => $this->app->resourcePath('views/vendor/electronics-bom'),
        ], 'ebom-views');

        $this->publishes([
            __DIR__.'/../resources/css' => $this->app->publicPath('vendor/electronics-bom/css'),
            __DIR__.'/../resources/js' => $this->app->publicPath('vendor/electronics-bom/js'),
        ], 'ebom-assets');

        $this->publishes([
            __DIR__.'/../lang' => $this->app->langPath('vendor/electronics-bom'),
        ], 'ebom-translations');
    }

    /**
     * 默认权限：仅要求已登录用户；宿主可在自身 AuthServiceProvider 中覆盖。
     */
    protected function defineDefaultGates(): void
    {
        foreach ([
            'bom.view',
            'bom.create',
            'bom.edit',
            'bom.delete',
            'bom.snapshot',
            'bom.export',
            'bom.document.confidential',
            'bom.document.secret',
            'bom.ecn.approve',
            // v2 细粒度能力：物料 / 文档 / 标签 / 设置，宿主可按角色授权
            'bom.material.create',
            'bom.material.edit',
            'bom.material.delete',
            'bom.document.upload',
            'bom.document.delete',
            'bom.label.print',
            'bom.settings.manage',
        ] as $ability) {
            // 宿主可能已定义同名 Gate（自定义角色/权限），不覆盖宿主定义
            if (! Gate::has($ability)) {
                // 密级能力默认关闭：宿主必须显式授予才能查看机密/绝密文档，
                // 文档负责人与上传人由 DocumentService 单独放行。
                $default = ! in_array($ability, ['bom.document.confidential', 'bom.document.secret'], true);
                Gate::define($ability, fn ($user): bool => $default && $user !== null);
            }
        }
    }
}
