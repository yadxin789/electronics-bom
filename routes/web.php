<?php

use ElectronicsBom\Http\Controllers\DocumentController;
use ElectronicsBom\Http\Controllers\EcnController;
use ElectronicsBom\Livewire\BomCompare;
use ElectronicsBom\Livewire\CategoryManager;
use ElectronicsBom\Livewire\CodingSettings;
use ElectronicsBom\Livewire\DocumentCenter;
use ElectronicsBom\Livewire\EcnCenter;
use ElectronicsBom\Livewire\EcnDetail;
use ElectronicsBom\Livewire\ExportCenter;
use ElectronicsBom\Livewire\ExportPanel;
use ElectronicsBom\Livewire\GlobalSearch;
use ElectronicsBom\Livewire\HealthPanel;
use ElectronicsBom\Livewire\ImportWizard;
use ElectronicsBom\Livewire\LabelPrinter;
use ElectronicsBom\Livewire\MaterialDetail;
use ElectronicsBom\Livewire\MaterialForm;
use ElectronicsBom\Livewire\MaterialList;
use ElectronicsBom\Livewire\ProjectEditor;
use ElectronicsBom\Livewire\ProjectList;
use ElectronicsBom\Livewire\ProjectTimeline;
use ElectronicsBom\Livewire\Settings;
use ElectronicsBom\Livewire\WhereUsed;
use ElectronicsBom\Livewire\Workbench;
use ElectronicsBom\Support\FeatureGate;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

$features = app(FeatureGate::class);

Route::middleware(config('electronics-bom.route.middleware', ['web', 'auth']))
    ->prefix(config('electronics-bom.route.prefix', 'bom'))
    ->name('ebom.')
    ->group(function () use ($features): void {

        // 物料主数据
        Route::get('/materials', MaterialList::class)->name('materials.index');
        Route::get('/materials/create', MaterialForm::class)->name('materials.create');
        Route::get('/materials/{material}/edit', MaterialForm::class)->name('materials.edit');
        Route::get('/materials/{material}', MaterialDetail::class)->name('materials.show');

        // 分类与编码
        Route::get('/categories', CategoryManager::class)->name('categories.index');
        Route::get('/settings/coding', CodingSettings::class)->name('settings.coding');
        Route::get('/settings', Settings::class)->name('settings.index');

        // 标签打印与导出中心
        Route::get('/labels', LabelPrinter::class)->name('labels');
        Route::get('/exports', ExportCenter::class)->name('exports');

        // 全局搜索
        Route::get('/search', GlobalSearch::class)->name('search');

        // 文档中心
        Route::get('/documents', DocumentCenter::class)->name('documents.index');
        Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
        Route::get('/documents/{document}/preview', [DocumentController::class, 'preview'])->name('documents.preview');
        Route::get('/documents-archive', [DocumentController::class, 'archive'])->name('documents.archive');

        // 工作台
        Route::get('/', Workbench::class)->name('workbench');

        // BOM 工程
        Route::get('/projects', ProjectList::class)->name('projects.index');
        Route::get('/projects/create', ProjectList::class)->name('projects.create');
        Route::get('/projects/{project}/timeline', ProjectTimeline::class)->name('projects.timeline');
        Route::get('/projects/{project}', ProjectEditor::class)->name('projects.edit');

        // 变更管理（ECN）
        Route::get('/ecn', EcnCenter::class)->name('ecn.index');
        Route::get('/ecn/{ecn}', EcnDetail::class)->name('ecn.show');
        Route::get('/ecn/{ecn}/status', [EcnController::class, 'status'])->name('ecn.status');
        // 宿主审批回推：允许 OA/钉钉等服务端调用（签名见 config electronics-bom.ecn.webhook_secret）
        Route::post('/ecn/{ecn}/decision', [EcnController::class, 'decision'])
            ->withoutMiddleware([Authenticate::class, ValidateCsrfToken::class])
            ->name('ecn.decision');

        Route::get('/health', HealthPanel::class)->name('health');
        Route::get('/compare', BomCompare::class)->name('compare');
        Route::get('/where-used', WhereUsed::class)->name('where-used');

        if ($features->enabled('excel_export')) {
            Route::get('/export', ExportPanel::class)->name('export');
        }

        if ($features->enabled('material_library')) {
            Route::get('/import', ImportWizard::class)->name('import');
        }
    });