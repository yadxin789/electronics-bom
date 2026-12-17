<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Livewire\ProjectEditor;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialCategory;
use ElectronicsBom\Models\QuoteTier;
use ElectronicsBom\Services\BomRowsService;
use ElectronicsBom\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;

class BomEditorTest extends TestCase
{
    protected function project(string $name = '测试工程'): BomProject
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

    protected function rows(): BomRowsService
    {
        return app(BomRowsService::class);
    }

    public function test_renumber_assigns_continuous_line_numbers_and_levels(): void
    {
        $project = $this->project();
        $a = BomItem::create(['project_id' => $project->id, 'material_id' => $this->material('EL0000000001', 'A')->id, 'quantity' => 1, 'sort_order' => 10]);
        $b = BomItem::create(['project_id' => $project->id, 'material_id' => $this->material('EL0000000002', 'B')->id, 'quantity' => 1, 'sort_order' => 20]);
        $child = BomItem::create(['project_id' => $project->id, 'parent_id' => $b->id, 'material_id' => $this->material('EL0000000003', 'B-1')->id, 'quantity' => 2, 'sort_order' => 10]);
        $c = BomItem::create(['project_id' => $project->id, 'material_id' => $this->material('EL0000000004', 'C')->id, 'quantity' => 1, 'sort_order' => 30]);

        $this->rows()->renumber($project);

        $this->assertSame([1, 2, 3, 4], BomItem::query()->where('project_id', $project->id)->orderBy('line_no')->pluck('line_no')->all());
        $this->assertSame(1, $a->fresh()->level);
        $this->assertSame(2, $child->fresh()->level);
        $this->assertSame($b->id.'/'.$child->id, $child->fresh()->path);
        $this->assertSame(1, $c->fresh()->level);
    }

    public function test_renumber_repairs_rows_with_missing_parent(): void
    {
        $project = $this->project();
        $item = BomItem::create(['project_id' => $project->id, 'parent_id' => 99999, 'material_id' => $this->material('EL0000000005')->id, 'quantity' => 1]);

        $this->rows()->renumber($project);

        $this->assertNull($item->fresh()->parent_id);
        $this->assertSame(1, $item->fresh()->line_no);
    }

    public function test_add_indent_outdent_keep_structure_consistent(): void
    {
        $project = $this->project();
        $root = $this->rows()->addRow($project, $this->material('EL0000000010', '整机')->id, null, 1);
        $module = $this->rows()->addRow($project, $this->material('AS0000000011', '主板组件')->id, null, 1);

        $this->rows()->indent($project, $module->id);

        $this->assertSame($root->id, $module->fresh()->parent_id);
        $this->assertSame(2, $module->fresh()->level);
        $this->assertSame(2, $module->fresh()->line_no);

        $this->rows()->outdent($project, $module->id);

        $this->assertNull($module->fresh()->parent_id);
        $this->assertSame(1, $module->fresh()->level);
    }

    public function test_indent_rejects_cycle(): void
    {
        $project = $this->project();
        $parent = $this->rows()->addRow($project, $this->material('AS0000000020', '父')->id);
        $child = $this->rows()->addRow($project, $this->material('EL0000000021', '子')->id, $parent->id);

        // 人为把行号倒置，模拟脏数据后仍然不能把父行挂到自己的子件下
        BomItem::query()->whereKey($parent->id)->update(['line_no' => 2, 'level' => 1]);
        BomItem::query()->whereKey($child->id)->update(['line_no' => 1, 'level' => 2]);

        $this->expectExceptionMessage('不能把行挂到自己的子件下');

        $this->rows()->indent($project, $parent->id);
    }

    public function test_save_batch_updates_cells_and_rejects_invalid_quantity(): void
    {
        $project = $this->project();
        $item = $this->rows()->addRow($project, $this->material('EL0000000030')->id);

        $saved = $this->rows()->saveBatch($project, [
            $item->id => ['quantity' => 3.5, 'attrition' => 2, 'unit_price' => 1.25, 'assembly_method' => BomItem::ASSEMBLY_SMT],
        ]);

        $this->assertSame(1, $saved);
        $fresh = $item->fresh();
        $this->assertSame(3.5, $fresh->quantity);
        $this->assertSame(2.0, $fresh->attrition);
        $this->assertSame(1.25, $fresh->effectiveUnitPrice());
        $this->assertSame(BomItem::ASSEMBLY_SMT, $fresh->assembly_method);

        $this->expectExceptionMessage('用量必须大于 0');
        $this->rows()->saveBatch($project, [$item->id => ['quantity' => 0]]);
    }

    public function test_update_cell_expands_designator_ranges(): void
    {
        $project = $this->project();
        $item = $this->rows()->addRow($project, $this->material('EL0000000040')->id);

        $this->rows()->updateCell($project, $item->id, 'designators', 'R1-R3,R7');

        $this->assertSame(['R1', 'R2', 'R3', 'R7'], $item->fresh()->designators);
    }

    public function test_issues_report_blocking_lifecycle_and_missing_price_warning(): void
    {
        $project = $this->project();
        $obsolete = $this->material('EL0000000050', '停用电阻', ['lifecycle' => 'obsolete']);
        $ok = $this->material('EL0000000051', '正常电阻');

        $this->rows()->addRow($project, $obsolete->id);
        $this->rows()->addRow($project, $ok->id);

        $issues = $this->rows()->issues($project);
        $codes = array_column($issues, 'code');

        $this->assertContains('lifecycle', $codes);
        $this->assertContains('missing_price', $codes);

        $empty = $this->project('空工程');
        $this->assertSame('empty', $this->rows()->issues($empty)[0]['code']);
    }

    public function test_summary_and_cost_modes_differ_with_setup_and_rounding(): void
    {
        $project = $this->project();
        $material = $this->material('EL0000000060', '电阻', []);

        $item = $this->rows()->addRow($project, $material->id, null, 10);
        $this->rows()->saveBatch($project, [$item->id => [
            'attrition' => 10,
            'setup_quantity' => 5,
            'rounding_multiple' => 10,
            'unit_price' => 2,
        ]]);

        $summary = $this->rows()->summary($project);

        $this->assertSame(1, $summary['rows']);
        $this->assertSame(1, $summary['materials']);
        $this->assertSame(0, $summary['missing_price']);
        // (10 * 1.1 + 5) / 10 → ceil = 2 → 20 件 × 2 元 = 40
        $this->assertSame(40.0, $summary['total_cost']);

        $base = $this->rows()->cost($project, 1, 'base');
        $full = $this->rows()->cost($project, 1, 'full');

        $this->assertSame(10.0, (float) $base['lines'][0]['quantity']);
        $this->assertSame(20.0, (float) $full['lines'][0]['quantity']);
        $this->assertSame(20.0, (float) $base['total']);
        $this->assertSame(40.0, (float) $full['total']);
    }

    public function test_project_editor_adds_material_by_barcode_and_batches_attrition(): void
    {
        $project = $this->project();
        $this->actingAsBomUser();

        $material = $this->material('EL0000000070', '贴片电阻', ['barcode_primary_id' => null]);
        app(\ElectronicsBom\Services\MaterialService::class)->addBarcode($material, ['value' => '6900000000123', 'is_primary' => true]);

        Livewire::test(ProjectEditor::class, ['project' => $project])
            ->call('openAddPanel')
            ->set('materialKeyword', '6900000000123')
            ->call('addByBarcode')
            ->assertSet('showAddPanel', false);

        $item = BomItem::query()->where('project_id', $project->id)->firstOrFail();
        $this->assertSame($material->id, $item->material_id);
        $this->assertSame(1, $item->line_no);

        Livewire::test(ProjectEditor::class, ['project' => $project])
            ->call('toggleSelect', $item->id)
            ->call('batchAttrition', '5');

        $this->assertSame(5.0, $item->fresh()->attrition);
    }

    public function test_readonly_project_rejects_cell_update(): void
    {
        $project = $this->project();
        $item = $this->rows()->addRow($project, $this->material('EL0000000080')->id);
        $project->status = BomProject::RELEASED;
        $project->save();

        $this->actingAsBomUser();

        Livewire::test(ProjectEditor::class, ['project' => $project])
            ->call('updateCell', $item->id, 'quantity', 9)
            ->assertSet('errorMessage', fn ($value) => str_contains((string) $value, '只读'));

        $this->assertSame(1.0, $item->fresh()->quantity);
    }

    public function test_editor_page_renders_rows_and_summary(): void
    {
        Artisan::call('ebom:seed-categories');
        $category = MaterialCategory::query()->where('path', 'EL/01/01')->firstOrFail();

        $project = $this->project('渲染工程');
        $material = $this->material('EL0101000001', '贴片电阻 10K', ['category_id' => $category->id]);
        $item = $this->rows()->addRow($project, $material->id, null, 4);
        $this->rows()->saveBatch($project, [$item->id => ['unit_price' => 0.01, 'designators' => 'R1,R2']]);

        $this->actingAsBomUser();

        $this->get(route('ebom.projects.edit', ['project' => $project->id]))
            ->assertOk()
            ->assertSee('渲染工程')
            ->assertSee('贴片电阻 10K')
            ->assertSee('R1,R2');
    }

    public function test_quote_tier_price_is_matched_by_quantity(): void
    {
        $project = $this->project();
        $material = $this->material('EL0000000090', '电感');

        QuoteTier::create(['material_id' => $material->id, 'moq' => 1, 'unit_price' => 3.0]);
        QuoteTier::create(['material_id' => $material->id, 'moq' => 100, 'unit_price' => 2.0]);

        $item = $this->rows()->addRow($project, $material->id, null, 50);
        $this->assertSame(3.0, $item->effectiveUnitPrice(50));

        $item->quantity = 200;
        $item->saveQuietly();
        $this->assertSame(2.0, $item->fresh()->effectiveUnitPrice(200));
    }
}