<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Livewire\CommandPalette;
use ElectronicsBom\Livewire\Workbench;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialBarcode;
use ElectronicsBom\Search\FtsSearchDriver;
use ElectronicsBom\Services\SearchService;
use ElectronicsBom\Tests\TestCase;
use Livewire\Livewire;

class SearchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsBomUser();
    }

    protected function search(): SearchService
    {
        return app(SearchService::class);
    }

    protected function material(string $partNumber, string $name, array $extra = []): Material
    {
        return Material::create(array_merge([
            'part_number' => $partNumber,
            'name' => $name,
            'unit' => 'pcs',
            'lifecycle' => Material::PRODUCTION,
        ], $extra));
    }

    public function test_exact_barcode_returns_single_material(): void
    {
        $material = $this->material('EL0102000317', '贴片电阻 0603');
        MaterialBarcode::create(['material_id' => $material->id, 'value' => '6901234567890', 'type' => 'ean13', 'source' => 'manufacturer']);

        $this->material('EL0102000318', '贴片电阻 0805');

        $result = $this->search()->searchMaterials('6901234567890');

        $this->assertSame(1, $result['total']);
        $this->assertSame($material->id, $result['materials'][0]['id']);
        $this->assertSame(1000.0, $result['materials'][0]['score']);
    }

    public function test_exact_part_number_ranks_before_name_match(): void
    {
        $exact = $this->material('EL0102000317', '某电阻');
        $other = $this->material('EL0102000399', 'EL0102000317 电阻');

        $ids = collect($this->search()->searchMaterials('EL0102000317')['materials'])->pluck('id')->all();

        $this->assertSame($exact->id, $ids[0]);
        $this->assertContains($other->id, $ids);
    }

    public function test_prefix_match_ranks_before_contains(): void
    {
        $contains = $this->material('EL9999999999', '电源板用 LM2596 模块');
        $prefix = $this->material('LM2596999999', 'LM2596 降压芯片');

        $ids = collect($this->search()->searchMaterials('LM2596')['materials'])->pluck('id')->all();

        $this->assertSame($prefix->id, $ids[0]);
        $this->assertContains($contains->id, $ids);
    }

    public function test_chinese_keyword_matches_name(): void
    {
        $material = $this->material('EL0102000320', '独石电容 100nF');
        $this->material('EL0102000321', '贴片电阻 10K');

        $result = $this->search()->searchMaterials('独石电容');

        $this->assertSame(1, $result['total']);
        $this->assertSame($material->id, $result['materials'][0]['id']);
    }

    public function test_recent_views_boost_ranking(): void
    {
        $a = $this->material('EL0102000330', '电容 A 100nF');
        $b = $this->material('EL0102000331', '电容 B 100nF');

        for ($i = 0; $i < 5; $i++) {
            $this->search()->recordView($b->id);
        }

        $ids = collect($this->search()->searchMaterials('电容', [], 10)['materials'])->pluck('id')->all();

        $this->assertSame($b->id, $ids[0], '最近查看多次的物料应排前面');
        $this->assertContains($a->id, $ids);
    }

    public function test_fts_driver_indexes_and_searches_when_available(): void
    {
        $driver = app(FtsSearchDriver::class);

        if (! $driver->available()) {
            $this->markTestSkipped('当前 SQLite 未编译 FTS5');
        }

        $material = $this->material('EL0102000340', '贴片电容', ['spec_text' => '100nF 50V X7R 0603']);
        $this->material('EL0102000341', '贴片电阻', ['spec_text' => '10K 1% 0603']);

        $driver->rebuild();

        $this->assertGreaterThanOrEqual(2, $driver->rebuild());

        $result = $this->search()->searchMaterials('100nF');

        $this->assertSame('fts', $result['driver']);
        $this->assertSame($material->id, $result['materials'][0]['id']);
    }

    public function test_short_keyword_falls_back_to_like_driver(): void
    {
        $driver = app(FtsSearchDriver::class);
        $this->material('EL0102000350', '电阻', ['spec_text' => '0603']);

        $result = $this->search()->searchMaterials('电阻');

        if ($driver->available()) {
            $this->assertSame('like', $result['driver'], '2 字关键词应回落 LIKE');
        }

        $this->assertSame(1, $result['total']);
    }

    public function test_command_palette_opens_and_finds_materials(): void
    {
        $material = $this->material('EL0102000360', '稳压二极管');

        Livewire::test(CommandPalette::class)
            ->call('open')
            ->assertSet('open', true)
            ->set('q', 'EL0102000360')
            ->assertSee('稳压二极管')
            ->assertSee('新建物料');

        Livewire::test(CommandPalette::class)
            ->call('open')
            ->set('q', '')
            ->call('move', 1)
            ->assertSet('cursor', 1)
            ->call('close')
            ->assertSet('open', false);

        $this->assertNotNull($material->id);
    }

    public function test_workbench_renders_kpis(): void
    {
        $this->material('EL0102000370', '工作台物料');
        BomProject::create(['name' => '工作台工程', 'version' => 'A0']);

        Livewire::test(Workbench::class)
            ->assertSee('物料总数')
            ->assertSee('缺价行')
            ->assertSee('最近编辑的 BOM 工程')
            ->assertSee('工作台工程');
    }

    public function test_root_is_workbench_and_projects_list_moved(): void
    {
        $this->get('/bom')->assertOk()->assertSee('工作台');
        $this->get('/bom/projects')->assertOk()->assertSee('BOM 工程');
    }
}