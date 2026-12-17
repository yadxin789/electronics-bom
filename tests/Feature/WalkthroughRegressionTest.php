<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Models\AlternateGroup;
use ElectronicsBom\Models\AlternateItem;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\EcnRecord;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\QuoteTier;
use ElectronicsBom\Services\BomImportService;
use ElectronicsBom\Tests\TestCase;

/**
 * E2E 走查期间修复的行为回归：导入幂等 + 询价回填、替代切换生成 ECN。
 */
class WalkthroughRegressionTest extends TestCase
{
    public function test_reimport_updates_instead_of_duplicating_and_backfills_price(): void
    {
        $this->actingAsBomUser();
        $project = BomProject::create(['name' => '重导入']);

        $rows = [[
            'part_number' => 'U2',
            'name' => 'N沟道MOSFET 30V/60A',
            'package' => 'DFN5x6',
            'quantity' => 1,
            'designators' => 'C1-C4',
            'unit_price' => 12.5,
        ]];

        $service = app(BomImportService::class);
        $first = $service->import($project, $rows);
        $second = $service->import($project, [[
            'part_number' => 'U2',
            'name' => 'N沟道MOSFET 30V/60A',
            'package' => 'DFN5x6',
            'quantity' => 3,
            'designators' => 'C1-C4',
            'unit_price' => 9.9,
        ]]);

        $this->assertSame(1, $first['imported']);
        $this->assertSame(1, $second['imported']);
        $this->assertSame(1, BomItem::where('project_id', $project->id)->count());

        $item = BomItem::where('project_id', $project->id)->first();
        $this->assertSame(['C1', 'C2', 'C3', 'C4'], $item->designators);

        $tier = QuoteTier::where('material_id', $item->material_id)->whereNull('supplier_part_id')->first();
        $this->assertNotNull($tier);
        $this->assertEqualsWithDelta(9.9, (float) $tier->unit_price, 0.0001);
    }

    public function test_alternate_switch_replaces_item_material_and_records_ecn(): void
    {
        $this->actingAsBomUser();
        $project = BomProject::create(['name' => '替代切换']);

        $main = Material::create(['part_number' => 'U1', 'name' => '主料']);
        $alt = Material::create(['part_number' => 'U2', 'name' => '替代料']);

        $item = BomItem::create([
            'project_id' => $project->id,
            'material_id' => $main->id,
            'designators' => ['U1'],
            'quantity' => 1,
        ]);

        $group = AlternateGroup::create(['material_id' => $main->id]);
        $alternate = AlternateItem::create([
            'group_id' => $group->id,
            'material_id' => $alt->id,
            'level' => AlternateItem::LIMITED,
            'limitation_note' => '仅 -20~85℃ 允许使用',
        ]);

        \Livewire\Livewire::test(\ElectronicsBom\Livewire\AlternatePanel::class, ['projectId' => $project->id])
            ->call('switchTo', $alternate->id)
            ->assertSet('projectId', $project->id);

        $this->assertSame($alt->id, $item->fresh()->material_id);

        $ecn = EcnRecord::where('project_id', $project->id)->where('change_type', 'alternate_switch')->first();
        $this->assertNotNull($ecn);
        $this->assertStringContainsString('U1 切换为 U2', $ecn->content);
    }

    public function test_released_project_blocks_item_edit(): void
    {
        $this->actingAsBomUser();
        $project = BomProject::create(['name' => '已发布']);
        $project->status = BomProject::RELEASED;
        $project->save();

        $material = Material::create(['part_number' => 'R1', 'name' => '电阻']);
        $item = BomItem::create([
            'project_id' => $project->id,
            'material_id' => $material->id,
            'designators' => ['R1'],
            'quantity' => 1,
        ]);

        \Livewire\Livewire::test(\ElectronicsBom\Livewire\ItemEditor::class)
            ->call('selectItem', $item->id)
            ->set('quantity', 5)
            ->call('save');

        $this->assertEqualsWithDelta(1.0, (float) $item->fresh()->quantity, 0.0001);
    }
}
