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
}
