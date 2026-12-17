<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Events\EcnEffective;
use ElectronicsBom\Livewire\EcnTimeline;
use ElectronicsBom\Livewire\MpnPanel;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\EcnRecord;
use ElectronicsBom\Models\Manufacturer;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialMpn;
use ElectronicsBom\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

/**
 * P1 补齐项回归：MPN/制造商录入面板、ECN 发起→批准→生效升版。
 */
class MpnAndEcnFlowTest extends TestCase
{
    public function test_mpn_panel_creates_manufacturer_and_saves_mpn_once(): void
    {
        $this->actingAsBomUser();
        $project = BomProject::create(['name' => 'MPN 录入']);
        $project->validated = true;
        $project->save();

        $material = Material::create(['part_number' => 'U2', 'name' => 'N沟道MOSFET 30V/60A']);

        BomItem::create([
            'project_id' => $project->id,
            'material_id' => $material->id,
            'designators' => ['U2'],
            'quantity' => 1,
        ]);

        Livewire::test(MpnPanel::class, ['projectId' => $project->id])
            ->set('newManufacturerName', '英飞凌')
            ->call('createManufacturer')
            ->assertHasNoErrors();

        $manufacturer = Manufacturer::where('name', '英飞凌')->first();
        $this->assertNotNull($manufacturer);

        $component = Livewire::test(MpnPanel::class, ['projectId' => $project->id])
            ->set('materialId', $material->id)
            ->set('manufacturerId', $manufacturer->id)
            ->set('mpn', ' IRF3205PBF ')
            ->call('add')
            ->assertHasNoErrors();

        $this->assertSame(1, MaterialMpn::where('material_id', $material->id)->count());

        // 同一 MPN 再录一次（更换制造商）应更新而非新增，并再次标记待验证
        $other = Manufacturer::create(['name' => '安森美']);
        $component->set('manufacturerId', $other->id)
            ->set('mpn', 'IRF3205PBF')
            ->call('add')
            ->assertHasNoErrors();

        $this->assertSame(1, MaterialMpn::where('material_id', $material->id)->count());
        $this->assertSame($other->id, MaterialMpn::where('material_id', $material->id)->first()->manufacturer_id);
        $this->assertFalse((bool) $project->fresh()->validated);

        $mpnId = MaterialMpn::where('material_id', $material->id)->value('id');
        $component->call('remove', $mpnId)->assertHasNoErrors();
        $this->assertSame(0, MaterialMpn::where('material_id', $material->id)->count());
    }

    public function test_mpn_panel_requires_material_and_mpn(): void
    {
        $this->actingAsBomUser();
        $project = BomProject::create(['name' => 'MPN 校验']);

        Livewire::test(MpnPanel::class, ['projectId' => $project->id])
            ->call('add')
            ->assertHasErrors(['materialId', 'mpn']);
    }

    public function test_ecn_request_approve_and_effective_bumps_version_and_fires_event(): void
    {
        $this->actingAsBomUser();
        Event::fake([EcnEffective::class]);

        $project = BomProject::create(['name' => 'ECN 升版']);
        $this->assertSame('1.0.0', $project->fresh()->version);

        $component = Livewire::test(EcnTimeline::class, ['projectId' => $project->id])
            ->set('changeType', 'material_change')
            ->set('content', 'U2 主料切换为英飞凌 IRF3205PBF')
            ->set('reason', '供应链二供导入')
            ->call('request')
            ->assertHasNoErrors();

        $ecn = EcnRecord::where('project_id', $project->id)->latest('id')->first();
        $this->assertNotNull($ecn);
        $this->assertSame(EcnRecord::PENDING, $ecn->status);
        $this->assertSame('material_change', $ecn->change_type);
        $this->assertSame('1.0.0', $ecn->affected_version);

        // 未批准不得直接生效
        $component->call('markEffective', $ecn->id);
        $this->assertSame('1.0.0', $project->fresh()->version);
        $this->assertSame(EcnRecord::PENDING, $ecn->fresh()->status);

        $component->call('approve', $ecn->id)->assertHasNoErrors();
        $this->assertSame(EcnRecord::APPROVED, $ecn->fresh()->status);

        $component->call('markEffective', $ecn->id)->assertHasNoErrors();

        $this->assertSame('1.0.1', $project->fresh()->version);
        $this->assertSame(EcnRecord::EFFECTIVE, $ecn->fresh()->status);
        $this->assertSame('1.0.1', $ecn->fresh()->affected_version);

        Event::assertDispatched(EcnEffective::class, function (EcnEffective $event) use ($project): bool {
            return $event->projectId === $project->id && $event->version === '1.0.1';
        });
    }

    public function test_pending_ecn_can_be_rejected_and_not_marked_effective(): void
    {
        $this->actingAsBomUser();

        $project = BomProject::create(['name' => 'ECN 驳回']);

        $component = Livewire::test(EcnTimeline::class, ['projectId' => $project->id])
            ->set('content', '误提交的变更')
            ->call('request');

        $ecn = EcnRecord::where('project_id', $project->id)->latest('id')->first();

        $component->call('reject', $ecn->id)->assertHasNoErrors();
        $this->assertSame(EcnRecord::REJECTED, $ecn->fresh()->status);

        $component->call('markEffective', $ecn->id);
        $this->assertSame('1.0.0', $project->fresh()->version);
        $this->assertSame(EcnRecord::REJECTED, $ecn->fresh()->status);
    }

    public function test_ecn_request_rejects_empty_content(): void
    {
        $this->actingAsBomUser();
        $project = BomProject::create(['name' => 'ECN 校验']);

        Livewire::test(EcnTimeline::class, ['projectId' => $project->id])
            ->set('content', '   ')
            ->call('request')
            ->assertHasErrors(['content']);

        $this->assertSame(0, EcnRecord::where('project_id', $project->id)
            ->whereIn('change_type', array_keys(EcnTimeline::TYPES))
            ->count());
    }
}
