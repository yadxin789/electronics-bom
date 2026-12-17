<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\EcnRecord;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Observers\BomObserver;
use ElectronicsBom\Tests\TestCase;

/**
 * 自动 ECN 记录粒度（P2 降噪）：summary 合并、台账字段不记、off 关闭。
 */
class EcnAutoLogTest extends TestCase
{
    protected function tearDown(): void
    {
        BomObserver::flush();
        parent::tearDown();
    }

    public function test_summary_mode_merges_same_type_within_one_request(): void
    {
        $project = BomProject::create(['name' => '汇总记录']);

        for ($i = 1; $i <= 3; $i++) {
            $material = Material::create(['part_number' => 'R'.$i, 'name' => '电阻']);
            BomItem::create([
                'project_id' => $project->id,
                'material_id' => $material->id,
                'designators' => ['R'.$i],
                'quantity' => 1,
            ]);
        }

        BomObserver::flush();

        $records = EcnRecord::where('project_id', $project->id)
            ->where('change_type', 'BomItem_created')
            ->get();

        $this->assertCount(1, $records);
        $this->assertStringContainsString('合并 3 次', $records->first()->content);
    }

    public function test_validation_only_save_is_not_logged(): void
    {
        $project = BomProject::create(['name' => '台账字段']);
        BomObserver::flush();

        $before = EcnRecord::where('project_id', $project->id)->count();

        $project->validated = true;
        $project->checksum = str_repeat('a', 64);
        $project->save();
        BomObserver::flush();

        $this->assertSame($before, EcnRecord::where('project_id', $project->id)->count());
    }

    public function test_off_mode_writes_nothing(): void
    {
        config()->set('electronics-bom.ecn_auto_log', 'off');

        $project = BomProject::create(['name' => '关闭自动记录']);
        $material = Material::create(['part_number' => 'R1', 'name' => '电阻']);
        BomItem::create([
            'project_id' => $project->id,
            'material_id' => $material->id,
            'designators' => ['R1'],
            'quantity' => 1,
        ]);
        BomObserver::flush();

        $this->assertSame(0, EcnRecord::where('project_id', $project->id)->count());
    }

    public function test_full_mode_writes_one_record_per_change(): void
    {
        config()->set('electronics-bom.ecn_auto_log', 'full');

        $project = BomProject::create(['name' => '逐条记录']);
        $material = Material::create(['part_number' => 'R1', 'name' => '电阻']);
        BomItem::create([
            'project_id' => $project->id,
            'material_id' => $material->id,
            'designators' => ['R1'],
            'quantity' => 1,
        ]);

        $this->assertSame(1, EcnRecord::where('project_id', $project->id)->where('change_type', 'BomItem_created')->count());
    }
}
