<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Events\EcnEffective;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\EcnRecord;
use ElectronicsBom\Services\BomChecksumService;
use ElectronicsBom\Services\BomValidationService;
use ElectronicsBom\Services\EcnService;
use ElectronicsBom\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;

class ProjectLifecycleTest extends TestCase
{
    public function test_released_project_is_read_only_and_effective_ecn_bumps_version(): void
    {
        $project = BomProject::create([
            'name' => ' lifecycle-test ',
            'version' => '1.0.0',
            'status' => BomProject::DRAFT,
        ]);
        $project->checksum = app(BomChecksumService::class)->compute($project);
        $project->saveQuietly();

        $validation = app(BomValidationService::class);
        $this->assertTrue($validation->validate($project));
        $validation->assertCanPublish($project);

        $project->status = BomProject::RELEASED;
        $project->saveQuietly();

        $this->assertTrue($project->isReadOnly());
        $this->assertFalse(Gate::forUser((object) ['id' => 1])->allows('bom.edit', $project));

        $ecn = app(EcnService::class)->record(
            $project,
            'manual',
            '替换电阻料号',
            '测试 ECN',
            ['status' => EcnRecord::PENDING]
        );

        Event::fake([EcnEffective::class]);
        app(EcnService::class)->markEffective($ecn);

        $this->assertSame('1.0.1', $project->fresh()->version);
        $this->assertSame(EcnRecord::EFFECTIVE, $ecn->status);
        Event::assertDispatched(fn (EcnEffective $event): bool => $event->projectId === $project->id
            && $event->version === '1.0.1');
    }

    public function test_unvalidated_project_cannot_be_published(): void
    {
        $project = BomProject::create([
            'name' => 'invalid-project',
            'status' => BomProject::DRAFT,
            'validated' => false,
        ]);

        $this->expectException(\LogicException::class);

        app(BomValidationService::class)->assertCanPublish($project);
    }
}
