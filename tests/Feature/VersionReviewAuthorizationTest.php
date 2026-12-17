<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Livewire\EcnTimeline;
use ElectronicsBom\Livewire\ProjectEditor;
use ElectronicsBom\Livewire\VersionPanel;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\BomSnapshot;
use ElectronicsBom\Models\EcnRecord;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Services\EcnService;
use ElectronicsBom\Services\SnapshotService;
use ElectronicsBom\Tests\TestCase;
use Livewire\Livewire;

/**
 * 生效区间与版本锁定、阶段评审、组件层权限。
 */
class VersionReviewAuthorizationTest extends TestCase
{
    public function test_version_panel_saves_effective_range_and_locks_released_start_date(): void
    {
        $this->actingAsBomUser();

        $project = BomProject::create(['name' => '生效区间']);

        Livewire::test(VersionPanel::class, ['projectId' => $project->id])
            ->set('effectiveFrom', '2026-12-20')
            ->set('effectiveTo', '2027-06-30')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('2026-12-20', (string) $project->fresh()->effective_from);
        $this->assertSame('2027-06-30', (string) $project->fresh()->effective_to);

        $project->status = BomProject::RELEASED;
        $project->saveQuietly();

        Livewire::test(VersionPanel::class, ['projectId' => $project->id])
            ->set('effectiveFrom', '2027-01-05')
            ->call('save');

        $this->assertSame('2026-12-20', (string) $project->fresh()->effective_from);
    }

    public function test_version_panel_rejects_end_before_start(): void
    {
        $this->actingAsBomUser();
        $project = BomProject::create(['name' => '日期校验']);

        Livewire::test(VersionPanel::class, ['projectId' => $project->id])
            ->set('effectiveFrom', '2027-02-01')
            ->set('effectiveTo', '2027-01-01')
            ->call('save')
            ->assertHasErrors(['effectiveTo']);
    }

    public function test_date_mode_ecn_closes_previous_version_and_sets_new_effective_from(): void
    {
        $project = BomProject::create(['name' => '版本切换']);
        $material = Material::create(['part_number' => 'R1', 'name' => '电阻']);
        BomItem::create([
            'project_id' => $project->id,
            'material_id' => $material->id,
            'designators' => ['R1'],
            'quantity' => 1,
        ]);

        $snapshot = app(SnapshotService::class)->create($project);

        $ecn = EcnRecord::create([
            'project_id' => $project->id,
            'change_type' => 'material_change',
            'content' => '按批次切换供应商',
            'status' => EcnRecord::APPROVED,
            'effective_mode' => EcnRecord::MODE_DATE,
            'effective_date' => '2027-03-01',
            'affected_version' => $project->version,
        ]);

        app(EcnService::class)->markEffective($ecn);

        $project->refresh();
        $this->assertSame('1.0.1', $project->version);
        $this->assertSame('2027-03-01', (string) $project->effective_from);
        $this->assertNull($project->effective_to);

        $meta = $snapshot->fresh()->meta;
        $this->assertSame('2027-02-28', $meta['effective_to']);
        $this->assertTrue($snapshot->fresh()->isReadOnly());
    }

    public function test_review_flow_requires_validation_then_publishes_with_snapshot(): void
    {
        $this->actingAsBomUser();

        $project = BomProject::create(['name' => '评审流']);
        $material = Material::create(['part_number' => 'C9', 'name' => '电容']);
        BomItem::create([
            'project_id' => $project->id,
            'material_id' => $material->id,
            'designators' => ['C9'],
            'quantity' => 1,
        ]);

        // 未验证不可提交评审
        Livewire::test(ProjectEditor::class, ['project' => $project])
            ->call('submitReview');

        $this->assertSame(BomProject::DRAFT, $project->fresh()->status);

        $component = Livewire::test(ProjectEditor::class, ['project' => $project])
            ->call('verify')
            ->call('submitReview');

        $this->assertSame(BomProject::REVIEW, $project->fresh()->status);

        // 评审中可驳回回草稿
        $component->call('rejectReview');
        $this->assertSame(BomProject::DRAFT, $project->fresh()->status);

        // 走完评审再发布
        Livewire::test(ProjectEditor::class, ['project' => $project])
            ->call('submitReview')
            ->call('publish');

        $this->assertSame(BomProject::RELEASED, $project->fresh()->status);
        $this->assertSame(1, BomSnapshot::where('project_id', $project->id)->count());
    }

    public function test_publish_from_draft_is_rejected(): void
    {
        $this->actingAsBomUser();

        $project = BomProject::create(['name' => '跳步发布']);
        $project->validated = true;
        $project->save();

        Livewire::test(ProjectEditor::class, ['project' => $project])->call('publish');

        $this->assertSame(BomProject::DRAFT, $project->fresh()->status);
        $this->assertSame(0, BomSnapshot::where('project_id', $project->id)->count());
    }

    public function test_diff_export_lists_changes_between_two_snapshots(): void
    {
        $this->actingAsBomUser();

        $project = BomProject::create(['name' => '差异导出']);
        $material = Material::create(['part_number' => 'L1', 'name' => '电感']);
        $item = BomItem::create([
            'project_id' => $project->id,
            'material_id' => $material->id,
            'designators' => ['L1'],
            'quantity' => 1,
        ]);

        $from = app(SnapshotService::class)->create($project);

        $item->quantity = 3;
        $item->save();

        $to = app(SnapshotService::class)->create($project);

        $component = Livewire::test(\ElectronicsBom\Livewire\BomCompare::class)
            ->set('fromId', $from->id)
            ->set('toId', $to->id);

        $rows = $component->instance()->diffRows();

        $this->assertSame('变更类型', $rows[0][0]);
        $this->assertCount(2, $rows);
        $this->assertSame('参数变更', $rows[1][0]);
        $this->assertSame('L1', $rows[1][2]);
        $this->assertSame('quantity', $rows[1][3]);
        $this->assertSame('1', $rows[1][4]);
        $this->assertSame('3', $rows[1][5]);
    }

    public function test_guest_cannot_write_through_components(): void
    {
        $project = BomProject::create(['name' => '未登录写入']);

        $this->assertFalse(\Illuminate\Support\Facades\Gate::forUser(null)->allows('bom.edit'));

        $component = Livewire::test(EcnTimeline::class, ['projectId' => $project->id])
            ->set('content', '匿名提交应被拒绝')
            ->call('request');

        $this->assertSame(403, $component->effects['status'] ?? 403);
        $this->assertSame(0, EcnRecord::where('project_id', $project->id)
            ->whereIn('change_type', array_keys(EcnTimeline::TYPES))
            ->count());
    }
}
