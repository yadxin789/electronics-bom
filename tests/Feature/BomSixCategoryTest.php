<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Livewire\ProjectEditor;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialCategory;
use ElectronicsBom\Services\BomImportService;
use ElectronicsBom\Services\ExportFileService;
use ElectronicsBom\Services\BomRowsService;
use ElectronicsBom\Support\BomCategorySchema;
use ElectronicsBom\Support\EdaBomProfiles;
use ElectronicsBom\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

/**
 * 六类子表：电子料 / 塑胶料 / 五金料 / 部件料 / 辅料 / 包装料。
 *
 * 一个产品编号用六张独立表头的子表拼成完整 BOM；电子料表头对齐
 * Altium Designer 的 BOM 字段，封装与规格分别是独立两列。
 */
class BomSixCategoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('ebom:seed-categories');
    }

    protected function project(string $name = '六表工程'): BomProject
    {
        return BomProject::create(['name' => $name, 'version' => 'A0']);
    }

    protected function material(string $partNumber, string $name = '物料', array $extra = []): Material
    {
        return Material::create(array_merge([
            'part_number' => $partNumber,
            'name' => $name,
            'unit' => 'pcs',
            'lifecycle' => 'production',
        ], $extra));
    }

    protected function category(string $path): MaterialCategory
    {
        return MaterialCategory::query()->where('path', $path)->firstOrFail();
    }

    protected function rows(): BomRowsService
    {
        return app(BomRowsService::class);
    }

    public function test_schema_exposes_six_subtables_with_altium_friendly_electronic_headers(): void
    {
        $this->assertSame(
            ['electronic', 'plastic', 'hardware', 'assembly', 'auxiliary', 'packaging'],
            BomCategorySchema::keys()
        );

        $headers = BomCategorySchema::fields('electronic');
        $keys = array_column($headers, 'key');

        foreach (['designator', 'part_number', 'value', 'footprint', 'spec', 'quantity', 'mount_type', 'mpn', 'supplier'] as $key) {
            $this->assertContains($key, $keys, "电子料缺少字段 {$key}");
        }

        $labels = array_column($headers, 'label', 'key');

        // 封装与规格必须是两列，不能合并
        $this->assertSame('封装 (Footprint)', $labels['footprint']);
        $this->assertSame('规格 (Description)', $labels['spec']);

        // 另外五类也要有自己的独立表头
        foreach (['plastic', 'hardware', 'assembly', 'auxiliary', 'packaging'] as $category) {
            $this->assertNotEmpty(BomCategorySchema::fields($category), "{$category} 字段字典为空");
        }

        $plastic = array_column(BomCategorySchema::fields('plastic'), 'label', 'key');
        $this->assertSame('材料', $plastic['material']);
        $this->assertSame('颜色', $plastic['color']);
        $this->assertSame('表面处理', $plastic['surface']);
    }

    public function test_add_row_auto_classifies_by_material_category_and_cleans_attrs(): void
    {
        $project = $this->project();

        $plastic = $this->material('PL0101000001', '面壳', ['category_id' => $this->category('PL/01/01')->id]);
        $hardware = $this->material('HW0101000001', '螺丝', ['category_id' => $this->category('HW/01/01')->id]);

        $plasticRow = $this->rows()->addRow($project, $plastic->id, null, 1, null, null, [
            'material' => 'ABS+PC',
            'color' => '黑',
            'footprint' => '不该出现在塑胶料里',
        ]);
        $hardwareRow = $this->rows()->addRow($project, $hardware->id);

        $this->assertSame(BomItem::CATEGORY_PLASTIC, $plasticRow->category);
        $this->assertSame(BomItem::CATEGORY_HARDWARE, $hardwareRow->category);
        $this->assertSame('ABS+PC', $plasticRow->fresh()->attrs['material']);
        $this->assertArrayNotHasKey('footprint', $plasticRow->fresh()->attrs);
        // 供应链自动带出：五金料应能找到五金分类
        $this->assertSame('PL', BomCategorySchema::majorCode('plastic'));
    }

    public function test_renumber_numbers_each_subtable_independently(): void
    {
        $project = $this->project();

        $electronic = $this->material('EL0101000002', '电阻', ['category_id' => $this->category('EL/01/01')->id]);
        $plastic = $this->material('PL0101000002', '后壳', ['category_id' => $this->category('PL/01/01')->id]);

        $this->rows()->addRow($project, $electronic->id);
        $this->rows()->addRow($project, $electronic->id);
        $this->rows()->addRow($project, $plastic->id);

        $this->assertSame(
            [1, 2],
            BomItem::query()->where('project_id', $project->id)->where('category', 'electronic')->orderBy('line_no')->pluck('line_no')->all()
        );
        $this->assertSame(
            [1],
            BomItem::query()->where('project_id', $project->id)->where('category', 'plastic')->orderBy('line_no')->pluck('line_no')->all()
        );
    }

    public function test_editor_switches_between_subtables_and_renders_schema_headers(): void
    {
        $project = $this->project('页签工程');

        $electronic = $this->material('EL0101000003', '贴片电容', [
            'category_id' => $this->category('EL/01/01')->id,
            'package' => '0402',
        ]);
        $plastic = $this->material('PL0101000003', '按键', ['category_id' => $this->category('PL/01/01')->id]);

        $this->rows()->addRow($project, $electronic->id, null, 2, 'C1,C2');
        $this->rows()->addRow($project, $plastic->id);

        $this->actingAsBomUser();

        Livewire::test(ProjectEditor::class, ['project' => $project])
            ->assertSet('category', 'electronic')
            ->assertSee('封装 (Footprint)')
            ->assertSee('规格 (Description)')
            ->assertSee('贴片电容')
            ->assertDontSee('按键')
            ->call('switchCategory', 'plastic')
            ->assertSet('category', 'plastic')
            ->assertSee('按键')
            ->assertDontSee('贴片电容')
            ->assertSee('材料')
            ->assertSee('表面处理');
    }

    public function test_cell_update_accepts_category_specific_fields(): void
    {
        $project = $this->project();
        $plastic = $this->material('PL0101000004', '支架', ['category_id' => $this->category('PL/01/01')->id]);
        $row = $this->rows()->addRow($project, $plastic->id);

        $this->rows()->updateCell($project, $row->id, 'material', 'PC');
        $this->rows()->updateCell($project, $row->id, 'weight', '0.85');
        $this->rows()->updateCell($project, $row->id, 'surface', 'matte');

        $fresh = $row->fresh();
        $this->assertSame('PC', $fresh->attrs['material']);
        $this->assertSame(0.85, $fresh->attrs['weight']);
        $this->assertSame('matte', $fresh->attrs['surface']);
    }

    public function test_electronic_row_prefers_row_footprint_and_spec_over_material(): void
    {
        $project = $this->project();
        $electronic = $this->material('EL0101000005', 'MCU', [
            'category_id' => $this->category('EL/01/01')->id,
            'package' => 'LQFP48',
            'spec_text' => '48MHz 64KB',
        ]);

        $row = $this->rows()->addRow($project, $electronic->id);
        $this->rows()->updateCell($project, $row->id, 'footprint', 'LQFP-48_7x7mm_P0.5mm');
        $this->rows()->updateCell($project, $row->id, 'spec', '48MHz, 64KB Flash');

        $fresh = $row->fresh();
        $this->assertSame('LQFP-48_7x7mm_P0.5mm', $fresh->columnValue('footprint'));
        $this->assertSame('48MHz, 64KB Flash', $fresh->columnValue('spec'));

        // 没填行级值时回落到物料主数据
        $second = $this->rows()->addRow($project, $electronic->id);
        $this->assertSame('LQFP48', $second->columnValue('footprint'));
        $this->assertSame('48MHz 64KB', $second->columnValue('spec'));
    }

    public function test_eda_profiles_detect_each_tool_from_headers(): void
    {
        $cases = [
            'altium' => ['Designator', 'Comment', 'Footprint', 'Description', 'Library Reference'],
            'kicad' => ['Reference', 'Value', 'Footprint', 'Datasheet', 'Sheetpath'],
            'orcad' => ['Part Reference', 'Value', 'PCB Footprint'],
            'pads' => ['Ref Des', 'Part Type', 'PCB Decal', 'Qty'],
            'easyeda' => ['Designator', 'Device', 'Package', 'Supplier Part'],
            'xpedition' => ['RefDes', 'Part Number', 'Cell Name', 'Value'],
        ];

        foreach ($cases as $tool => $headers) {
            $this->assertSame($tool, EdaBomProfiles::detect($headers)['tool'], "识别 {$tool} 失败");
        }
    }

    public function test_eda_import_altium_keeps_footprint_and_spec_separate_and_stores_extras(): void
    {
        $project = $this->project('EDA 工程');

        $csv = implode("\n", [
            'Designator,Comment,Footprint,Description,Quantity,Manufacturer Part Number,Manufacturer,Supplier Part Number,Layer,Datasheet,Lib Reference,自定义列',
            '"R1,R2",10K,0402,1% 1/16W,2,RC0402FR-0710KL,Yageo,C25804,Top,https://x/ds.pdf,RES0402,保留我',        ]);

        $path = tempnam(sys_get_temp_dir(), 'ebom_eda_').'.csv';
        file_put_contents($path, $csv);

        $result = app(BomImportService::class)->importEdaFile($project, $path, 'altium-bom.csv', 'auto', 'electronic');
        @unlink($path);

        $this->assertSame(1, $result['imported']);
        $this->assertSame('altium', $result['tool']);
        $this->assertSame(1, $result['created']);

        $item = BomItem::query()->where('project_id', $project->id)->firstOrFail();

        $this->assertSame('electronic', $item->category);
        $this->assertSame(['R1', 'R2'], $item->designators);
        $this->assertSame('10K', $item->columnValue('value'));
        $this->assertSame('0402', $item->columnValue('footprint'));
        $this->assertSame('1% 1/16W', $item->columnValue('spec'));
        $this->assertSame(2.0, (float) $item->quantity);
        $this->assertSame('RC0402FR-0710KL', $item->columnValue('mpn'));
        $this->assertSame('Yageo', $item->columnValue('manufacturer'));
        $this->assertSame('C25804', $item->columnValue('spn'));
        $this->assertSame('TOP', $item->columnValue('side'));
        $this->assertSame('https://x/ds.pdf', $item->columnValue('datasheet'));
        $this->assertSame('RES0402', $item->columnValue('library_ref'));
        $this->assertSame('保留我', $item->attrs['extras']['自定义列'] ?? null);
        $this->assertSame('altium', $item->source_tool);
        $this->assertSame(1, $item->line_no);
    }

    public function test_six_sheet_excel_writes_one_sheet_per_subtable(): void
    {
        $project = $this->project('六表导出');

        $electronic = $this->material('EL0101000006', '电阻 10K', [
            'category_id' => $this->category('EL/01/01')->id,
            'package' => '0402',
        ]);
        $plastic = $this->material('PL0101000006', '面壳', ['category_id' => $this->category('PL/01/01')->id]);

        $this->rows()->addRow($project, $electronic->id, null, 2, 'R1,R2');
        $this->rows()->addRow($project, $plastic->id, null, 1, null, null, ['material' => 'ABS+PC']);

        $service = app(ExportFileService::class);

        $path = $service->excelSixSheets($project, 'union');
        $this->assertFileExists($path);

        $book = (new Xlsx())->load($path);
        $this->assertCount(6, $book->getAllSheets());
        $this->assertSame('电子料', $book->getSheet(0)->getTitle());

        $headers = array_map('strval', $book->getSheet(0)->rangeToArray('A1:AZ1')[0]);
        $this->assertContains('封装 (Footprint)', $headers);
        $this->assertContains('规格 (Description)', $headers);

        $designatorIndex = array_search('位号', $headers, true) + 1;
        $this->assertSame('R1,R2', $book->getSheet(0)->getCell([$designatorIndex, 2])->getValue());

        $book->disconnectWorksheets();
        @unlink($path);

        // 回灌给硬件：电子料 sheet 用 Altium 列名
        $path = $service->excelSixSheets($project, 'altium');
        $book = (new Xlsx())->load($path);
        $altiumHeaders = array_map('strval', $book->getSheet(0)->rangeToArray('A1:AZ1')[0]);
        $this->assertContains('Footprint', $altiumHeaders);
        $this->assertContains('Description', $altiumHeaders);
        $this->assertContains('Comment', $altiumHeaders);
        $book->disconnectWorksheets();
        @unlink($path);
    }

    public function test_eda_import_kicad_and_orcad_headers_are_accepted(): void
    {
        $project = $this->project('多工具工程');

        $kicad = implode("\n", [
            'Reference,Value,Footprint,Datasheet,Sheetpath,Qty',
            'C1,100nF,0402,https://x/c.pdf,/Sheet1/,1',
        ]);

        $path = tempnam(sys_get_temp_dir(), 'ebom_kicad_').'.csv';
        file_put_contents($path, $kicad);

        $result = app(BomImportService::class)->importEdaFile($project, $path, 'kicad.csv', 'auto', 'electronic');
        @unlink($path);

        $this->assertSame('kicad', $result['tool']);
        $this->assertSame(1, $result['imported']);

        $item = BomItem::query()->where('project_id', $project->id)->firstOrFail();
        $this->assertSame('100nF', $item->columnValue('value'));
        $this->assertSame('0402', $item->columnValue('footprint'));
        $this->assertSame('/Sheet1/', $item->columnValue('sheet_name'));

        // OrCAD：Part Reference + PCB Footprint
        $orcad = implode("\n", [
            'Part Reference,Value,PCB Footprint,Description,Quantity',
            'U1,STM32F103C8T6,LQFP-48,ARM MCU,1',
        ]);

        $path = tempnam(sys_get_temp_dir(), 'ebom_orcad_').'.csv';
        file_put_contents($path, $orcad);

        $result = app(BomImportService::class)->importEdaFile($project, $path, 'orcad.csv', 'auto', 'electronic');
        @unlink($path);

        $this->assertSame('orcad', $result['tool']);
        $this->assertSame(1, $result['imported']);
        $this->assertSame(2, BomItem::query()->where('project_id', $project->id)->count());
    }
}


