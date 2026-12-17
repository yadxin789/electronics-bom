<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\QuoteTier;
use ElectronicsBom\Services\BomCompareService;
use ElectronicsBom\Services\SnapshotService;
use ElectronicsBom\Services\WhereUsedService;
use ElectronicsBom\Tests\TestCase;

class WhereUsedCompareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('electronics-bom.features.ecn', false);
    }

    public function test_where_used_returns_all_projects_with_paths(): void
    {
        $material = Material::create(['part_number' => 'WU-001', 'name' => '共用物料']);
        $first = BomProject::create(['name' => '工程 A']);
        $second = BomProject::create(['name' => '工程 B']);

        $parent = BomItem::create([
            'project_id' => $first->id,
            'quantity' => 1,
        ]);
        BomItem::create([
            'project_id' => $first->id,
            'parent_id' => $parent->id,
            'material_id' => $material->id,
            'designators' => ['R1'],
            'quantity' => 1,
        ]);
        BomItem::create([
            'project_id' => $second->id,
            'material_id' => $material->id,
            'designators' => ['R2'],
            'quantity' => 2,
        ]);

        $rows = app(WhereUsedService::class)->forMaterial($material);

        $this->assertCount(2, $rows);
        $this->assertSame(['工程 A', '工程 B'], array_column($rows, 'project'));
        $this->assertSame(['R1', 'R2'], array_map(fn (array $row): string => $row['designators'][0], $rows));
        $this->assertStringContainsString((string) $parent->id, $rows[0]['path']);
    }

    public function test_snapshot_compare_classifies_added_removed_changed_and_cost(): void
    {
        $material = Material::create(['part_number' => 'CMP-001', 'name' => '对比物料']);
        $removedMaterial = Material::create(['part_number' => 'CMP-002', 'name' => '旧物料']);
        $addedMaterial = Material::create(['part_number' => 'CMP-003', 'name' => '新物料']);

        $tier = QuoteTier::create([
            'material_id' => $material->id,
            'moq' => 1,
            'unit_price' => 1.0000,
        ]);

        $project = BomProject::create(['name' => '版本对比']);
        $shared = BomItem::create([
            'project_id' => $project->id,
            'material_id' => $material->id,
            'designators' => ['R1'],
            'quantity' => 1,
        ]);
        $removed = BomItem::create([
            'project_id' => $project->id,
            'material_id' => $removedMaterial->id,
            'designators' => ['C1'],
            'quantity' => 1,
        ]);

        $snapshotService = app(SnapshotService::class);
        $from = $snapshotService->create($project);

        $tier->unit_price = 2.0000;
        $tier->saveQuietly();
        $shared->designators = ['R9'];
        $shared->quantity = 3;
        $shared->saveQuietly();
        $removed->delete();
        BomItem::create([
            'project_id' => $project->id,
            'material_id' => $addedMaterial->id,
            'designators' => ['L1'],
            'quantity' => 1,
        ]);

        $to = $snapshotService->create($project->fresh());
        $result = app(BomCompareService::class)->compare($from, $to);

        $this->assertCount(1, $result['added']);
        $this->assertCount(1, $result['removed']);
        $this->assertContains('designators', array_column($result['changed'], 'field'));
        $this->assertContains('quantity', array_column($result['changed'], 'field'));
        $this->assertCount(1, $result['cost_changed']);
        $this->assertSame(10000, $result['cost_changed'][0]['from']);
        $this->assertSame(20000, $result['cost_changed'][0]['to']);
    }
}
