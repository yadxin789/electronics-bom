<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Livewire\ExportCenter;
use ElectronicsBom\Livewire\LabelPrinter;
use ElectronicsBom\Livewire\Settings;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\LabelPrint;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialCategory;
use ElectronicsBom\Services\BarcodeService;
use ElectronicsBom\Services\ExportCenterService;
use ElectronicsBom\Services\SettingService;
use ElectronicsBom\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use InvalidArgumentException;
use Livewire\Livewire;

/**
 * M6：条码渲染、标签打印留痕、导出中心模板、系统设置即时生效、升级命令与八步自检。
 */
class LabelExportSettingsTest extends TestCase
{
    protected function seedCatalog(): MaterialCategory
    {
        Artisan::call('ebom:seed-categories');

        return MaterialCategory::query()->ofLevel(MaterialCategory::LEVEL_MINOR)->orderBy('id')->firstOrFail();
    }

    protected function makeMaterial(MaterialCategory $category, string $suffix = '001'): Material
    {
        return Material::create([
            'part_number' => 'EL-01-02-00'.$suffix,
            'name' => '贴片电阻 '.$suffix,
            'category_id' => $category->id,
            'unit' => 'pcs',
        ]);
    }

    public function test_barcode_service_renders_code128_and_qr(): void
    {
        $service = app(BarcodeService::class);

        $code128 = $service->svg('code128', 'EL-01-02-000317');
        $qr = $service->svg('qr', 'EL-01-02-000317');

        $this->assertStringContainsString('<svg', $code128);
        $this->assertStringNotContainsString('<?xml', $code128);
        $this->assertStringContainsString('<svg', $qr);
        $this->assertGreaterThan(500, strlen($qr));

        $this->expectException(InvalidArgumentException::class);
        $service->svg('code128', '   ');
    }

    public function test_label_printer_records_each_print_and_bumps_barcode_counter(): void
    {
        $this->actingAsBomUser();
        $category = $this->seedCatalog();
        $material = $this->makeMaterial($category);

        $material->barcodes()->create(['value' => '6901234567890', 'type' => 'ean13', 'is_primary' => true]);

        $component = Livewire::test(LabelPrinter::class)
            ->call('add', $material->id)
            ->set('copies', 3)
            ->set('template', '50x30')
            ->call('print')
            ->assertHasNoErrors();

        $this->assertStringContainsString('已记录 1 个物料 × 3 份', (string) $component->get('flash'));
        $this->assertSame(3, (int) LabelPrint::query()->sum('copies'));
        $this->assertSame(3, (int) $material->barcodes()->first()->print_count);
        $this->assertNotNull($material->barcodes()->first()->last_printed_at);

        // 未选物料时只提示，不写字
        $empty = Livewire::test(LabelPrinter::class)->call('print');
        $this->assertStringContainsString('请先添加', (string) $empty->get('flash'));
        $this->assertSame(1, LabelPrint::query()->count());
    }

    public function test_label_page_renders_with_barcode_svg(): void
    {
        $this->actingAsBomUser();
        $category = $this->seedCatalog();
        $material = $this->makeMaterial($category);

        $this->get(route('ebom.labels', ['materials' => $material->id]))
            ->assertOk()
            ->assertSee('物料标签打印')
            ->assertSee($material->part_number)
            ->assertSee('<svg', false);
    }

    public function test_export_center_builds_all_templates(): void
    {
        $this->actingAsBomUser();
        $category = $this->seedCatalog();
        $material = $this->makeMaterial($category);

        $project = BomProject::create(['name' => '导出工程']);
        BomItem::create([
            'project_id' => $project->id,
            'material_id' => $material->id,
            'designators' => ['R1'],
            'quantity' => 2,
            'unit_price' => 0.5,
            'line_no' => 1,
            'level' => 1,
        ]);

        $service = app(ExportCenterService::class);

        // 版本快照模板需要真实快照
        app(\ElectronicsBom\Services\SnapshotService::class)->create($project);

        foreach (array_keys(ExportCenterService::TEMPLATES) as $template) {
            $result = $service->build($template, $project->id);

            $this->assertNotEmpty($result['headers'], $template.' 表头为空');
            // 9 个模板均至少能出表头；有数据的模板行数 > 0
            if (in_array($template, ['bom_full', 'bom_cost', 'purchase', 'materials', 'snapshots'], true)) {
                $this->assertNotEmpty($result['rows'], $template.' 没有行');
            }
        }

        $subset = $service->build('bom_full', $project->id, ['part_number', 'quantity']);
        $this->assertSame(['料号', '单台用量'], $subset['headers']);
        $this->assertSame(['EL-01-02-00001', 2.0], $subset['rows'][0]);
    }

    public function test_export_center_component_previews_and_rejects_empty(): void
    {
        $this->actingAsBomUser();
        $category = $this->seedCatalog();
        $material = $this->makeMaterial($category);
        $project = BomProject::create(['name' => '预览工程']);

        Livewire::test(ExportCenter::class)
            ->set('template', 'bom_full')
            ->set('projectId', $project->id)
            ->call('export')
            ->assertSet('flash', '没有可导出的数据：换一个模板、工程或时间范围再试。');

        BomItem::create([
            'project_id' => $project->id,
            'material_id' => $material->id,
            'designators' => ['R1'],
            'quantity' => 1,
            'line_no' => 1,
            'level' => 1,
        ]);

        Livewire::test(ExportCenter::class)
            ->set('template', 'bom_full')
            ->set('projectId', $project->id)
            ->assertSee($material->part_number);
    }

    public function test_settings_save_persists_and_applies_to_config(): void
    {
        $this->actingAsBomUser();

        Livewire::test(Settings::class)
            ->set('maxMb', 12)
            ->set('retentionDays', 15)
            ->set('searchDriver', 'like')
            ->set('labelTemplate', '40x30')
            ->set('labelCopies', 2)
            ->set('features.quotes', false)
            ->call('save')
            ->assertHasNoErrors();

        $settings = app(SettingService::class);
        $settings->flush();

        $this->assertSame(12, (int) $settings->get('documents.max_mb'));
        $this->assertFalse((bool) $settings->get('features.quotes'));

        $settings->applyToConfig();

        $this->assertSame(12 * 1024 * 1024, (int) config('electronics-bom.documents.max_bytes'));
        $this->assertSame('like', config('electronics-bom.search.driver'));
        $this->assertFalse((bool) config('electronics-bom.features.quotes'));
    }

    public function test_settings_reject_invalid_values_and_unknown_keys(): void
    {
        $this->actingAsBomUser();

        Livewire::test(Settings::class)
            ->set('maxMb', 0)
            ->call('save')
            ->assertHasErrors(['maxMb']);

        $this->expectException(InvalidArgumentException::class);
        app(SettingService::class)->set('route.middleware', 'web');
    }

    public function test_label_print_is_blocked_without_gate(): void
    {
        $this->actingAsBomUser();
        $category = $this->seedCatalog();
        $material = $this->makeMaterial($category);

        \Illuminate\Support\Facades\Gate::define('bom.label.print', fn ($user): bool => false);

        $this->assertTrue(\Illuminate\Support\Facades\Gate::denies('bom.label.print'));

        Livewire::test(LabelPrinter::class)->call('add', $material->id)->call('print');

        $this->assertSame(0, LabelPrint::query()->count());
    }

    public function test_settings_save_requires_manage_gate(): void
    {
        $this->actingAsBomUser();

        \Illuminate\Support\Facades\Gate::define('bom.settings.manage', fn ($user): bool => false);

        $this->assertTrue(\Illuminate\Support\Facades\Gate::denies('bom.settings.manage'));

        Livewire::test(Settings::class)->set('maxMb', 8)->call('save');

        $this->assertNull(\ElectronicsBom\Models\Setting::query()->where('key', 'documents.max_mb')->first());
    }

    public function test_upgrade_command_is_idempotent(): void
    {
        Artisan::call('ebom:seed-categories');

        $this->artisan('ebom:upgrade-v2', ['--dry-run' => true])->assertExitCode(0);
        $this->artisan('ebom:upgrade-v2', ['--skip-documents' => true, '--skip-search' => true])->assertExitCode(0);
        $this->artisan('ebom:upgrade-v2', ['--skip-documents' => true, '--skip-search' => true])->assertExitCode(0);
    }

    public function test_demo_check_script_passes_end_to_end(): void
    {
        $this->actingAsBomUser();
        Artisan::call('ebom:seed-categories');

        $this->artisan('ebom:demo-check')->assertExitCode(0);
    }
}