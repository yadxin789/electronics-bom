<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Livewire\BomCompare;
use ElectronicsBom\Livewire\EcnCenter;
use ElectronicsBom\Livewire\EcnDetail;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\BomSnapshot;
use ElectronicsBom\Models\EcnRecord;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Services\EcnService;
use ElectronicsBom\Services\SnapshotService;
use ElectronicsBom\Tests\TestCase;
use Livewire\Livewire;
use LogicException;

/**
 * M5：ECN 状态机、换料全流程（升版 + 生效快照 + 只读锁定）、差异对比与完整性校验。
 */
class EcnWorkflowTest extends TestCase
{
    protected function makeProject(string $name = 'ECN 工程'): BomProject
    {
        $project = BomProject::create(['name' => $name]);
        $project->validated = true;
        $project->save();

        return $project;
    }

    protected function makeReleasedProjectWithSnapshot(): array
    {
        $project = $this->makeProject('换料工程');

        $oldMaterial = Material::create(['part_number' => 'EL-01-02-000001', 'name' => '贴片电阻 10K 1%']);
        $newMaterial = Material::create(['part_number' => 'EL-01-02-000002', 'name' => '贴片电阻 10K 0.1%']);

        $item = BomItem::create([
            'project_id' => $project->id,
            'material_id' => $oldMaterial->id,
            'designators' => ['R12', 'R13'],
            'quantity' => 2,
            'line_no' => 1,
            'level' => 1,
        ]);

        $project->status = BomProject::RELEASED;
        $project->saveQuietly();

        $snapshot = app(SnapshotService::class)->create($project);

        return [$project, $item, $oldMaterial, $newMaterial, $snapshot];
    }

    public function test_state_machine_rejects_illegal_transitions(): void
    {
        $this->actingAsBomUser();
        $project = $this->makeProject('状态机');

        $service = app(EcnService::class);

        $draft = EcnRecord::create([
            'project_id' => $project->id,
            'change_type' => 'manual',
            'content' => '草稿变更',
            'status' => EcnRecord::DRAFT,
        ]);

        $this->assertFalse($service->canTransition($draft, EcnRecord::EFFECTIVE));

        $this->expectException(LogicException::class);
        $service->transition($draft, EcnRecord::EFFECTIVE);
    }

    public function test_effective_and_rejected_are_terminal(): void
    {
        $this->actingAsBomUser();
        $project = $this->makeProject('终态');

        $effective = EcnRecord::create([
            'project_id' => $project->id,
            'change_type' => 'manual',
            'content' => '已生效',
            'status' => EcnRecord::EFFECTIVE,
        ]);

        $rejected = EcnRecord::create([
            'project_id' => $project->id,
            'change_type' => 'manual',
            'content' => '已驳回',
            'status' => EcnRecord::REJECTED,
        ]);

        $service = app(EcnService::class);

        foreach ([$effective, $rejected] as $ecn) {
            $this->assertSame([], EcnService::TRANSITIONS[$ecn->status]);

            try {
                $service->transition($ecn, EcnRecord::APPROVED);
                $this->fail('终态 ECN 不应允许再流转');
            } catch (LogicException $e) {
                $this->assertStringContainsString('不能从', $e->getMessage());
            }
        }
    }

    public function test_material_change_ecn_bumps_version_and_snapshots_effective_bom(): void
    {
        $this->actingAsBomUser();

        [$project, $item, $oldMaterial, $newMaterial, $firstSnapshot] = $this->makeReleasedProjectWithSnapshot();

        $ecn = EcnRecord::create([
            'project_id' => $project->id,
            'change_type' => 'material_change',
            'content' => 'R12/R13 由 1% 精度升级为 0.1% 精度',
            'reason' => '精密测量电路误差预算不足',
            'status' => EcnRecord::DRAFT,
            'effective_mode' => EcnRecord::MODE_IMMEDIATE,
            'affected_version' => $project->fresh()->version,
        ]);

        $service = app(EcnService::class);

        $service->transition($ecn, EcnRecord::PENDING);
        $this->assertSame(EcnRecord::PENDING, $ecn->fresh()->status);

        $service->transition($ecn, EcnRecord::APPROVED, null, '同意换料');
        $this->assertSame(EcnRecord::APPROVED, $ecn->fresh()->status);
        $this->assertSame('同意换料', $ecn->fresh()->approval_note);

        // 换料
        $item->material_id = $newMaterial->id;
        $item->save();

        $service->transition($ecn, EcnRecord::EFFECTIVE);
        $ecn->refresh();

        $this->assertSame(EcnRecord::EFFECTIVE, $ecn->status);
        $this->assertSame('1.0.1', $project->fresh()->version);
        $this->assertSame('1.0.1', $ecn->affected_version);
        $this->assertNotNull($ecn->snapshot_id);

        $snapshot = BomSnapshot::findOrFail($ecn->snapshot_id);
        $this->assertTrue($snapshot->isReadOnly());
        $this->assertTrue(app(SnapshotService::class)->verifyIntegrity($snapshot));

        $materials = collect($snapshot->meta['items'])->pluck('material_id')->all();
        $this->assertContains($newMaterial->id, $materials);
        $this->assertNotContains($oldMaterial->id, $materials);

        // 旧快照仍是旧料，且两份快照都只读
        $this->assertContains($oldMaterial->id, collect($firstSnapshot->fresh()->meta['items'])->pluck('material_id')->all());

        try {
            $firstSnapshot->fresh()->delete();
            $this->fail('快照不应允许删除');
        } catch (LogicException $e) {
            $this->assertStringContainsString('只读', $e->getMessage());
        }

        // 生效后工程回到草稿，可以继续改，但历史快照已锁
        $this->assertSame(BomProject::DRAFT, $project->fresh()->status);
    }

    public function test_ecn_detail_component_runs_full_approval_flow(): void
    {
        $this->actingAsBomUser();

        [$project, $item, , $newMaterial] = $this->makeReleasedProjectWithSnapshot();

        $ecn = EcnRecord::create([
            'project_id' => $project->id,
            'change_type' => 'material_change',
            'content' => '换料测试',
            'status' => EcnRecord::DRAFT,
        ]);

        $component = Livewire::test(EcnDetail::class, ['ecn' => $ecn])
            ->set('impactAssessment', '影响 1 个机型，库存 3,200 pcs')
            ->set('disposalPlan', '旧料退回供应商')
            ->set('disposalDueDate', '2027-02-28')
            ->set('effectiveMode', 'date')
            ->set('effectiveDate', '2027-03-01')
            ->call('save')
            ->assertHasNoErrors();

        $component->set('decisionNote', '评审通过')->call('submit')->assertHasNoErrors();
        $this->assertSame(EcnRecord::PENDING, $ecn->fresh()->status);

        $component->call('approve')->assertHasNoErrors();
        $this->assertSame(EcnRecord::APPROVED, $ecn->fresh()->status);

        $item->material_id = $newMaterial->id;
        $item->save();

        $component->call('effect')->assertHasNoErrors();
        $ecn->refresh();

        $this->assertSame(EcnRecord::EFFECTIVE, $ecn->status);
        $this->assertNotNull($ecn->snapshot_id);
        $this->assertStringStartsWith('2027-02-28', (string) $ecn->disposal_due_date);

        // 已生效的单子不可再编辑
        $component->set('impactAssessment', '生效后偷改')->call('save');
        $this->assertSame('影响 1 个机型，库存 3,200 pcs', $ecn->fresh()->impact_assessment);

        // 已生效后再点任何流转都被拒绝，状态不变
        $component->call('approve');
        $this->assertSame(EcnRecord::EFFECTIVE, $ecn->fresh()->status);
    }

    public function test_ecn_center_filters_and_approves(): void
    {
        $this->actingAsBomUser();

        $project = $this->makeProject('列表筛选');
        $other = $this->makeProject('另一个工程');

        EcnRecord::create([
            'project_id' => $project->id,
            'change_type' => 'price_change',
            'content' => '电阻涨价 8%',
            'status' => EcnRecord::PENDING,
        ]);

        EcnRecord::create([
            'project_id' => $other->id,
            'change_type' => 'manual',
            'content' => '无关变更',
            'status' => EcnRecord::EFFECTIVE,
        ]);

        $component = Livewire::test(EcnCenter::class)
            ->set('status', EcnRecord::PENDING)
            ->assertSee('电阻涨价 8%')
            ->assertDontSee('无关变更');

        $pending = EcnRecord::where('status', EcnRecord::PENDING)->first();

        $component->call('approve', $pending->id);
        $this->assertSame(EcnRecord::APPROVED, $pending->fresh()->status);

        // 已批准的直接再批准 → 非法流转，状态保持不变
        $component->call('approve', $pending->id);
        $this->assertSame(EcnRecord::APPROVED, $pending->fresh()->status);

        // 逾期筛选
        $overdue = EcnRecord::create([
            'project_id' => $project->id,
            'change_type' => 'manual',
            'content' => '逾期处置单',
            'status' => EcnRecord::APPROVED,
            'disposal_due_date' => now()->subDays(3)->toDateString(),
        ]);

        Livewire::test(EcnCenter::class)
            ->set('due', 'overdue')
            ->assertSee('逾期处置单')
            ->assertDontSee('无关变更');

        $this->assertNotNull($overdue);
    }

    public function test_ecn_controller_decision_endpoint_enforces_transitions(): void
    {
        $this->actingAsBomUser();

        $project = $this->makeProject('审批回推');
        $ecn = EcnRecord::create([
            'project_id' => $project->id,
            'change_type' => 'manual',
            'content' => '回推测试',
            'status' => EcnRecord::PENDING,
        ]);

        // 非法流转 → 422
        $this->postJson(route('ebom.ecn.decision', ['ecn' => $ecn->id]), ['status' => 'effective'])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        $this->assertSame(EcnRecord::PENDING, $ecn->fresh()->status);

        // 合法流转 → 200
        $this->postJson(route('ebom.ecn.decision', ['ecn' => $ecn->id]), [
            'status' => 'approved',
            'note' => 'OA 审批通过',
            'approver_id' => 9,
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertSame(EcnRecord::APPROVED, $ecn->fresh()->status);
        $this->assertSame(9, $ecn->fresh()->approver_id);

        // 状态查询带 available transitions
        $this->getJson(route('ebom.ecn.status', ['ecn' => $ecn->id]))
            ->assertStatus(200)
            ->assertJsonPath('ecn.allowed_next', [EcnRecord::EFFECTIVE]);
    }

    public function test_decision_endpoint_accepts_signed_webhook_without_session(): void
    {
        $project = $this->makeProject('签名回推');
        $ecn = EcnRecord::create([
            'project_id' => $project->id,
            'change_type' => 'manual',
            'content' => '签名回推测试',
            'status' => EcnRecord::PENDING,
        ]);

        config(['electronics-bom.ecn.webhook_secret' => 'test-secret']);

        $payload = json_encode(['status' => 'approved', 'note' => 'OA 签名回推', 'approver_id' => 7]);

        // 无签名 → 403
        $this->postJson(route('ebom.ecn.decision', ['ecn' => $ecn->id]), ['status' => 'approved'])
            ->assertStatus(403);

        $this->assertSame(EcnRecord::PENDING, $ecn->fresh()->status);

        // 带正确签名 → 200
        $this->call('POST', route('ebom.ecn.decision', ['ecn' => $ecn->id]), [], [], [], [
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X-EBOM-Signature' => hash_hmac('sha256', $payload, 'test-secret'),
        ], $payload)->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertSame(EcnRecord::APPROVED, $ecn->fresh()->status);
        $this->assertSame(7, $ecn->fresh()->approver_id);
    }

    public function test_compare_blocks_tampered_snapshot(): void
    {
        $this->actingAsBomUser();

        [$project, $item, , $newMaterial, $first] = $this->makeReleasedProjectWithSnapshot();

        $item->material_id = $newMaterial->id;
        $item->save();

        $second = app(SnapshotService::class)->create($project);

        // 正常对比能看到差异（mount 从 query string 取参数，测试里用 set 赋值）
        $component = Livewire::test(BomCompare::class)
            ->set('fromId', $first->id)
            ->set('toId', $second->id)
            ->assertSet('error', '');

        $diff = $component->instance()->diff();
        $this->assertNotEmpty($diff['changed']);

        $rows = $component->instance()->diffRows();
        $this->assertSame('变更类型', $rows[0][0]);
        $this->assertContains('参数变更', array_column(array_slice($rows, 1), 0));

        // 篡改快照内容（meta.items 直接改，绕过只读守卫）
        $tampered = $first->fresh();
        $meta = $tampered->meta;
        $meta['items'][0]['quantity'] = 999;
        $tampered->meta = $meta;
        $tampered->saveMetadata();

        $this->assertFalse(app(SnapshotService::class)->verifyIntegrity($tampered->fresh()));

        $broken = Livewire::test(BomCompare::class)
            ->set('fromId', $first->id)
            ->set('toId', $second->id);
        $this->assertStringContainsString('校验失败', $broken->get('error'));
        $this->assertSame([], $broken->instance()->diff());
        $this->assertSame([], $broken->instance()->diffRows());
    }

    public function test_project_timeline_lists_snapshot_and_ecn_entries(): void
    {
        $this->actingAsBomUser();

        [$project, $item, , $newMaterial] = $this->makeReleasedProjectWithSnapshot();

        $ecn = EcnRecord::create([
            'project_id' => $project->id,
            'change_type' => 'material_change',
            'content' => '时间轴换料',
            'status' => EcnRecord::APPROVED,
        ]);

        $item->material_id = $newMaterial->id;
        $item->save();

        app(EcnService::class)->markEffective($ecn);

        $this->get(route('ebom.projects.timeline', ['project' => $project->id]))
            ->assertOk()
            ->assertSee('版本时间轴')
            ->assertSee('时间轴换料');
    }

    public function test_ecn_pages_render(): void
    {
        $this->actingAsBomUser();

        $project = $this->makeProject('页面渲染');
        $ecn = EcnRecord::create([
            'project_id' => $project->id,
            'change_type' => 'manual',
            'content' => '页面渲染测试',
            'status' => EcnRecord::PENDING,
        ]);

        $this->get(route('ebom.ecn.index'))->assertOk()->assertSee('变更管理');
        $this->get(route('ebom.ecn.show', ['ecn' => $ecn->id]))->assertOk()->assertSee('页面渲染测试');
    }
}