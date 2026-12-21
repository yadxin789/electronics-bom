<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Services\BomImportService;
use ElectronicsBom\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;

/**
 * 真实软件导出文件的端到端导入：
 * - Altium Designer 的 Bill of Materials（带序号后缀的厂商/供应商列）
 * - SolidWorks 的 BOM 表（只有描述、没有名称列）
 */
class RealExportImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('ebom:seed-categories');
    }

    protected function project(string $name): BomProject
    {
        return BomProject::create(['name' => $name, 'version' => 'A0']);
    }

    protected function csv(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'ebom_real_').'.csv';
        file_put_contents($path, $content);

        return $path;
    }

    public function test_altium_export_with_numbered_supplier_columns_maps_every_field(): void
    {
        $project = $this->project('Altium 实体导出');

        $csv = implode("\n", [
            'Comment,Description,Designator,Footprint,LibRef,Quantity,Manufacturer 1,Manufacturer Part Number 1,Supplier 1,Supplier Part Number 1,Supplier Price 1,Layer,Assembly',
            'TPS54331,3A 28V 同步降压转换器 SOP-8,U10,SOIC-8,IC_TPS54331,1,Texas Instruments,TPS54331DR,立创商城,C9865,6.50,Top Layer,SMT',
            'SS34,40V 3A 肖特基二极管 SMA,D10 D11 D12,DO-214AC,DIO_SS34,3,MDD,SS34,立创商城,C8678,0.18,Top Layer,SMT',
        ]);

        $preview = app(BomImportService::class)->previewEdaFile($path = $this->csv($csv), 'altium.csv', 'auto', 'electronic');

        $this->assertSame('altium', $preview['tool']);
        $this->assertTrue($preview['usable']);
        $this->assertSame([], $preview['unmapped'], '带序号后缀的厂商/供应商列都应被识别');
        $this->assertSame('Manufacturer Part Number 1', $preview['mapping']['mpn']);
        $this->assertSame('Supplier Part Number 1', $preview['mapping']['spn']);
        $this->assertSame('Supplier Price 1', $preview['mapping']['unit_price']);
        $this->assertSame('Footprint', $preview['mapping']['footprint']);
        $this->assertSame('Description', $preview['mapping']['spec']);

        $result = app(BomImportService::class)->importEdaFile($project, $path, 'altium.csv', 'auto', 'electronic');
        @unlink($path);

        $this->assertSame(2, $result['imported']);
        $this->assertSame([], $result['errors']);

        $item = BomItem::query()->where('project_id', $project->id)->where('value', 'TPS54331')->firstOrFail();

        $this->assertSame('SOIC-8', $item->columnValue('footprint'));
        $this->assertSame('3A 28V 同步降压转换器 SOP-8', $item->columnValue('spec'));
        $this->assertSame('TPS54331DR', $item->columnValue('mpn'));
        $this->assertSame('Texas Instruments', $item->columnValue('manufacturer'));
        $this->assertSame('立创商城', $item->columnValue('supplier'));
        $this->assertSame('C9865', $item->columnValue('spn'));
        $this->assertSame(6.5, (float) $item->columnValue('unit_price'));
        $this->assertSame('TOP', $item->columnValue('side'));
        $this->assertSame('SMT', $item->columnValue('mount_type'));
        $this->assertSame('altium', $item->source_tool);

        $multi = BomItem::query()->where('project_id', $project->id)->where('value', 'SS34')->firstOrFail();
        $this->assertSame(['D10', 'D11', 'D12'], (array) $multi->designators);
        $this->assertSame(3.0, (float) $multi->quantity);
    }

    public function test_solidworks_bom_without_name_column_falls_back_to_description(): void
    {
        $project = $this->project('SolidWorks 实体导出');

        $csv = implode("\n", [
            'ITEM NO.,PART NUMBER,DESCRIPTION,QTY.,MATERIAL,FINISH,DRAWING NO.,REV,MASS,BOUNDING BOX,TOLERANCE,VENDOR,UNIT PRICE',
            '1,PL-PSU120-01,上壳 黑色磨砂 含 4 个卡扣位,1,PC+ABS,晒纹,PL-PSU120-01,B,38.5 g,96x58x32 mm,±0.15 mm,深圳精塑,12.50',
            '2,PL-PSU120-05,脚垫 黑色硅胶,4,TPU,无,PL-PSU120-05,A,0.3 g,10x10x2 mm,±0.10 mm,深圳精塑,0.08',
        ]);

        $path = $this->csv($csv);
        $preview = app(BomImportService::class)->previewEdaFile($path, '结构件.csv', 'auto', 'plastic');

        $this->assertSame('solidworks', $preview['tool']);
        $this->assertTrue($preview['usable']);
        $this->assertSame('BOUNDING BOX', $preview['mapping']['dimensions']);
        $this->assertSame('MATERIAL', $preview['mapping']['material']);
        $this->assertSame([], $preview['unmapped']);

        $result = app(BomImportService::class)->importEdaFile($project, $path, '结构件.csv', 'auto', 'plastic');
        @unlink($path);

        $this->assertSame(2, $result['imported']);

        $item = BomItem::query()->where('project_id', $project->id)->where('quantity', 4)->firstOrFail();

        $this->assertSame('脚垫 黑色硅胶', $item->material?->name, '没有名称列时用描述做物料名');
        $this->assertSame('脚垫 黑色硅胶', $item->columnValue('spec'));
        $this->assertSame('TPU', $item->columnValue('material'));
        $this->assertSame('无', $item->columnValue('surface'));
        $this->assertSame('PL-PSU120-05', $item->columnValue('drawing_no'));
        $this->assertSame('A', $item->columnValue('revision'));
        $this->assertSame(0.3, (float) $item->columnValue('weight'));
        $this->assertSame('10x10x2 mm', $item->columnValue('dimensions'));
        $this->assertSame('±0.10 mm', $item->columnValue('tolerance'));
        $this->assertSame('深圳精塑', $item->columnValue('supplier'));
        $this->assertSame('solidworks', $item->source_tool);

        $this->assertSame(
            ['material', 'surface', 'drawing_no', 'revision', 'weight', 'dimensions', 'tolerance'],
            array_values(array_intersect(
                ['material', 'surface', 'drawing_no', 'revision', 'weight', 'dimensions', 'tolerance'],
                array_keys(array_filter((array) $item->attrs, static fn ($v) => $v !== null && $v !== ''))
            ))
        );
    }

    public function test_device_type_is_blank_when_source_file_has_no_part_type(): void
    {
        $project = $this->project('无器件类型导出');

        $csv = implode("\n", [
            'Comment,Description,Designator,Footprint,Quantity',
            'TPS54331,3A 28V 同步降压转换器,U10,SOIC-8,1',
        ]);

        $path = $this->csv($csv);
        app(BomImportService::class)->importEdaFile($project, $path, 'no-type.csv', 'auto', 'electronic');
        @unlink($path);

        $item = BomItem::query()->where('project_id', $project->id)->firstOrFail();

        $this->assertNull($item->columnValue('device_type'), '文件没给器件类型时不应拿物料分类名冒充');
    }

    public function test_preview_marks_rows_it_cannot_classify(): void
    {
        $csv = implode("\n", [
            'ITEM NO.,PART NUMBER,DESCRIPTION,QTY.,MATERIAL,FINISH',
            '1,PL-PSU120-01,上壳 黑色磨砂 含 4 个卡扣位,1,PC+ABS,晒纹',
            '2,PL-PSU120-05,脚垫 黑色硅胶,4,TPU,无',
            '3,PL-PSU120-99,待定结构件,1,PC,无',
        ]);

        $path = $this->csv($csv);
        $preview = app(BomImportService::class)->previewEdaFile($path, '结构件.csv', 'auto', 'plastic');
        @unlink($path);

        $this->assertCount(3, $preview['rows']);
        $this->assertSame(0, $preview['rows'][0]['index']);
        $this->assertSame(2, $preview['rows'][0]['line']);
        $this->assertSame('PL/01/01', $preview['rows'][0]['guess'], '上壳应自动归到面壳');
        $this->assertSame('PL/06/03', $preview['rows'][1]['guess'], '脚垫应自动归到胶垫/胶塞');
        $this->assertNull($preview['rows'][2]['guess'], '描述里没有部位词时应标为未识别');
        $this->assertSame('PL-PSU120-99', $preview['rows'][2]['part_number']);

        $altium = $this->csv(implode("\n", [
            'Comment,Description,Designator,Footprint,Quantity',
            'TPS54331,3A 28V 同步降压转换器,U10,SOIC-8,1',
            '100nF,50V X7R 贴片电容,C1,0603,2',
        ]));

        $electronic = app(BomImportService::class)->previewEdaFile($altium, 'altium.csv', 'auto', 'electronic');
        @unlink($altium);

        $this->assertSame('EL/06/01', $electronic['rows'][0]['guess']);
        $this->assertSame('EL/02/01', $electronic['rows'][1]['guess']);
    }

    public function test_plastic_rows_are_classified_without_manual_selection(): void
    {
        $project = $this->project('塑胶自动归类');

        $csv = implode("\n", [
            'ITEM NO.,PART NUMBER,DESCRIPTION,QTY.,MATERIAL,FINISH',
            '1,PL-PSU120-01,上壳 黑色磨砂 含 4 个卡扣位,1,PC+ABS,晒纹',
            '2,PL-PSU120-02,下壳 黑色磨砂 含散热窗,1,PC+ABS,晒纹',
            '3,PL-PSU120-03,电源按键 白色高光,1,ABS,高光',
            '4,PL-PSU120-04,导光柱 透明 PC,1,PMMA,高光',
        ]);

        $path = $this->csv($csv);
        app(BomImportService::class)->importEdaFile($project, $path, '结构件.csv', 'auto', 'plastic');
        @unlink($path);

        $paths = BomItem::query()
            ->where('project_id', $project->id)
            ->with('material.category')
            ->get()
            ->map(fn (BomItem $item): string => (string) $item->material->category->path)
            ->sort()
            ->values()
            ->all();

        $this->assertSame(['PL/01/01', 'PL/02/02', 'PL/03/01', 'PL/05/02'], $paths);
    }

    public function test_manual_category_overrides_win_over_auto_guess(): void
    {
        $project = $this->project('手工指定分类');

        $csv = implode("\n", [
            'ITEM NO.,PART NUMBER,DESCRIPTION,QTY.,MATERIAL,FINISH',
            '1,PL-PSU120-01,上壳 黑色磨砂 含 4 个卡扣位,1,PC+ABS,晒纹',
            '2,PL-PSU120-05,脚垫 黑色硅胶,4,TPU,无',
        ]);

        $path = $this->csv($csv);
        $result = app(BomImportService::class)->importEdaFile(
            $project,
            $path,
            '结构件.csv',
            'auto',
            'plastic',
            [0 => 'PL/02/02', 1 => 'PL/05/02']
        );
        @unlink($path);

        $this->assertSame(2, $result['imported']);
        $this->assertSame([], $result['errors']);

        $shell = BomItem::query()->where('project_id', $project->id)->where('quantity', 1)->firstOrFail();
        $pad = BomItem::query()->where('project_id', $project->id)->where('quantity', 4)->firstOrFail();

        $this->assertSame('PL/02/02', $shell->material->category->path, '手工选的分类优先于自动归类/默认小类');
        $this->assertSame('PL/05/02', $pad->material->category->path);
    }

    public function test_import_falls_back_to_default_minor_category_without_override(): void
    {
        $project = $this->project('未指定分类');

        $csv = implode("\n", [
            'ITEM NO.,PART NUMBER,DESCRIPTION,QTY.,MATERIAL,FINISH',
            '1,PL-PSU120-09,神秘结构件,1,PC,无',
        ]);

        $path = $this->csv($csv);
        app(BomImportService::class)->importEdaFile($project, $path, '结构件.csv', 'auto', 'plastic');
        @unlink($path);

        $item = BomItem::query()->where('project_id', $project->id)->firstOrFail();

        $this->assertStringStartsWith('PL/', (string) $item->material->category->path, '认不出且没手工指定时落塑胶默认小类');
    }
}
