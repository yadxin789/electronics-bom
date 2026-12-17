<?php

use ElectronicsBom\Livewire\BomCompare;
use ElectronicsBom\Livewire\ExportPanel;
use ElectronicsBom\Livewire\HealthPanel;
use ElectronicsBom\Livewire\ImportWizard;
use ElectronicsBom\Livewire\ProjectEditor;
use ElectronicsBom\Livewire\ProjectList;
use ElectronicsBom\Livewire\WhereUsed;
use ElectronicsBom\Support\FeatureGate;
use Illuminate\Support\Facades\Route;

$features = app(FeatureGate::class);

Route::middleware(config('electronics-bom.route.middleware', ['web', 'auth']))
    ->prefix(config('electronics-bom.route.prefix', 'bom'))
    ->name('ebom.')
    ->group(function () use ($features): void {

        Route::get('/', ProjectList::class)->name('projects.index');
        Route::get('/projects/create', ProjectList::class)->name('projects.create');
        Route::get('/projects/{project}', ProjectEditor::class)->name('projects.edit');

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
