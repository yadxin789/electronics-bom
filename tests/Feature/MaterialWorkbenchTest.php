<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Livewire\CategoryManager;
use ElectronicsBom\Livewire\CodingSettings;
use ElectronicsBom\Livewire\GlobalSearch;
use ElectronicsBom\Livewire\MaterialDetail;
use ElectronicsBom\Livewire\MaterialForm;
use ElectronicsBom\Livewire\MaterialList;
use ElectronicsBom\Models\Brand;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialCategory;
use ElectronicsBom\Services\MaterialCodeService;
use ElectronicsBom\Services\MaterialService;
use ElectronicsBom\Support\CategoryCatalog;
use ElectronicsBom\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;

class MaterialWorkbenchTest extends TestCase
{
    protected function seedCatalog(): void
    {
        Artisan::call('ebom:seed-categories');
    }

    protected function category(string $path): MaterialCategory
    {
        return MaterialCategory::query()->where('path', $path)->firstOrFail();
    }

    public function test_category_seed_is_idempotent_and_allows_same_code_under_different_parents(): void
    {
        $this->seedCatalog();
        $first = MaterialCategory::query()->count();

        $this->seedCatalog();

        $this->assertSame($first, MaterialCategory::query()->count(), '重复执行不应新增分类');

        $expected = 0;
        foreach (CategoryCatalog::all() as [, , $middles]) {
            $expected += 1;
            foreach ($middles as [, , $minors]) {
                $expected += 1 + count($minors);
            }
        }

        $this->assertSame($expected, $first);
        $this->assertSame(6, MaterialCategory::query()->whereNull('parent_id')->count());
        $this->assertGreaterThan(1, MaterialCategory::query()->where('code', '01')->count(), '不同父级下允许同码');
    }

    public function test_code_service_allocates_sequential_codes_per_middle_category(): void
    {
        $this->seedCatalog();
        $category = $this->category('EL/01/01');

        $service = app(MaterialCodeService::class);

        $this->assertSame('EL0101000001', $service->allocate($category));
        $this->assertSame('EL0101000002', $service->allocate($category));
        $this->assertSame('EL-01-01-000003', $service->format($service->preview($category)[0]));

        // 同一中类下不同小类共享流水段
        $sibling = $this->category('EL/01/02');
        $this->assertSame('EL0102000003', $service->allocate($sibling));
    }

    public function test_material_service_creates_material_with_generated_code_and_barcode_search_text(): void
    {
        $this->seedCatalog();
        $brand = Brand::query()->create(['name' => 'Yageo', 'status' => 'active']);

        $material = app(MaterialService::class)->create([
            'name' => '贴片电阻 10K 1% 0402',
            'category_id' => $this->category('EL/01/01')->id,
            'brand_id' => $brand->id,
            'spec_text' => 'RC0402FR-0710KL 10KΩ ±1%',
            'package' => '0402',
            'unit' => 'pcs',
            'barcode' => '6901234567890',
        ]);

        $this->assertSame('EL0101000001', $material->part_number);
        $this->assertTrue((bool) $material->code_locked);
        $this->assertSame('EL-01-01-000001', $material->display_part_number);
        $this->assertSame('EL', $material->category_key);
        $this->assertSame(1, $material->barcodes()->count());
        $this->assertStringContainsString('6901234567890', (string) $material->search_text);
        $this->assertStringContainsString('Yageo', (string) $material->search_text);
    }

    public function test_material_code_cannot_be_changed_after_creation(): void
    {
        $this->seedCatalog();
        $service = app(MaterialService::class);
        $material = $service->create([
            'name' => '电解电容 470uF 25V',
            'category_id' => $this->category('EL/02/05')->id,
            'unit' => 'pcs',
        ]);

        $this->expectExceptionMessage('料号已锁定');

        $service->update($material, ['part_number' => 'EL0205009999']);
    }

    public function test_material_form_creates_material_through_livewire(): void
    {
        $this->seedCatalog();
        $this->actingAsBomUser();

        $category = $this->category('PL/01/01');

        Livewire::test(MaterialForm::class)
            ->set('name', '面壳 黑色 ABS')
            ->set('category_id', (string) $category->id)
            ->set('spec_text', 'ABS 阻燃 V0 黑色')
            ->set('package', '260×160×60')
            ->assertSet('codePreview', 'PL0101000001')
            ->call('save')
            ->assertHasNoErrors();

        $material = Material::query()->where('name', '面壳 黑色 ABS')->firstOrFail();

        $this->assertSame('PL0101000001', $material->part_number);
        $this->assertSame($category->id, $material->category_id);
    }

    public function test_material_form_requires_category(): void
    {
        $this->seedCatalog();
        $this->actingAsBomUser();

        Livewire::test(MaterialForm::class)
            ->set('name', '无分类物料')
            ->call('save')
            ->assertHasErrors(['category_id' => 'required']);
    }

    public function test_material_list_filters_by_keyword_and_category(): void
    {
        $this->seedCatalog();
        $this->actingAsBomUser();

        $service = app(MaterialService::class);
        $service->create(['name' => '贴片电阻 10K', 'category_id' => $this->category('EL/01/01')->id, 'unit' => 'pcs']);
        $service->create(['name' => '机丝 M3×8', 'category_id' => $this->category('HW/03/01')->id, 'unit' => 'pcs']);

        Livewire::test(MaterialList::class)
            ->assertSee('贴片电阻 10K')
            ->assertSee('机丝 M3×8')
            ->set('keyword', '机丝')
            ->assertSee('机丝 M3×8')
            ->assertDontSee('贴片电阻 10K')
            ->set('keyword', '')
            ->call('selectCategory', $this->category('EL')->id)
            ->assertSee('贴片电阻 10K')
            ->assertDontSee('机丝 M3×8');
    }

    public function test_global_search_matches_barcode_and_records_log(): void
    {
        $this->seedCatalog();
        $this->actingAsBomUser();

        app(MaterialService::class)->create([
            'name' => 'Type-C 母座 16P',
            'category_id' => $this->category('EL/08/02')->id,
            'unit' => 'pcs',
            'barcode' => '6970001234567',
        ]);

        Livewire::test(GlobalSearch::class)
            ->set('q', '6970001234567')
            ->call('search')
            ->assertSee('Type-C 母座 16P');

        $this->assertDatabaseHas('bom_search_logs', ['keyword' => '6970001234567']);
    }

    public function test_material_detail_adds_barcode_and_promotes_primary(): void
    {
        $this->seedCatalog();
        $this->actingAsBomUser();

        $material = app(MaterialService::class)->create([
            'name' => '锂电池 18650 2000mAh',
            'category_id' => $this->category('EL/11/01')->id,
            'unit' => 'pcs',
        ]);

        $component = Livewire::test(MaterialDetail::class, ['material' => $material])
            ->set('newBarcode', '6900000000001')
            ->call('addBarcode')
            ->assertHasNoErrors()
            ->set('newBarcode', '6900000000002')
            ->call('addBarcode')
            ->assertHasNoErrors();

        $second = $material->barcodes()->where('value', '6900000000002')->firstOrFail();
        $component->call('setPrimary', $second->id);

        $this->assertTrue((bool) $material->fresh()->barcodes()->where('value', '6900000000002')->value('is_primary'));
        $this->assertSame(1, $material->barcodes()->where('is_primary', true)->count());
    }

    public function test_duplicate_barcode_is_rejected(): void
    {
        $this->seedCatalog();
        $this->actingAsBomUser();

        $a = app(MaterialService::class)->create([
            'name' => '物料 A', 'category_id' => $this->category('EL/01/01')->id, 'unit' => 'pcs',
            'barcode' => '6900000000099',
        ]);

        Livewire::test(MaterialDetail::class, ['material' => $a])
            ->set('newBarcode', '6900000000099')
            ->call('addBarcode')
            ->assertHasErrors('newBarcode');
    }

    public function test_category_manager_rejects_duplicate_code_under_same_parent(): void
    {
        $this->seedCatalog();
        $this->actingAsBomUser();

        $el = $this->category('EL');

        Livewire::test(CategoryManager::class)
            ->set('code', '01')
            ->set('name', '重复中类')
            ->set('parentId', (string) $el->id)
            ->call('save')
            ->assertHasErrors('form');

        $this->assertDatabaseMissing('bom_material_categories', ['name' => '重复中类']);
    }

    public function test_coding_settings_lists_next_codes(): void
    {
        $this->seedCatalog();
        $this->actingAsBomUser();

        app(MaterialService::class)->create([
            'name' => '贴片电容 100nF', 'category_id' => $this->category('EL/02/01')->id, 'unit' => 'pcs',
        ]);

        Livewire::test(CodingSettings::class)
            ->assertSee('EL-02-XX-000002');

        Livewire::test(CodingSettings::class)
            ->set('categoryId', (string) $this->category('HW/03')->id)
            ->set('count', 3)
            ->call('reserve')
            ->assertHasNoErrors();
    }

    public function test_material_pages_are_reachable_for_authenticated_user(): void
    {
        $this->seedCatalog();
        $this->actingAsBomUser();

        $material = app(MaterialService::class)->create([
            'name' => '包装彩盒', 'category_id' => $this->category('PK/01/01')->id, 'unit' => 'pcs',
        ]);

        $this->get(route('ebom.materials.index'))->assertOk()->assertSee('物料');
        $this->get(route('ebom.materials.create'))->assertOk()->assertSee('新建物料');
        $this->get(route('ebom.materials.show', ['material' => $material->id]))->assertOk()->assertSee('包装彩盒');
        $this->get(route('ebom.materials.edit', ['material' => $material->id]))->assertOk();
        $this->get(route('ebom.categories.index'))->assertOk()->assertSee('物料分类');
        $this->get(route('ebom.settings.coding'))->assertOk()->assertSee('编码规则');
        $this->get(route('ebom.search'))->assertOk()->assertSee('全局搜索');
    }
}