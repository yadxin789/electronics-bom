<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Services\DesignatorService;
use ElectronicsBom\Tests\TestCase;
use InvalidArgumentException;

class DesignatorUniquenessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('electronics-bom.features.ecn', false);
    }

    public function test_same_designator_is_unique_within_one_level(): void
    {
        $project = BomProject::create(['name' => 'designator']);
        $item = BomItem::create([
            'project_id' => $project->id,
            'designators' => ['R1', 'R2'],
            'quantity' => 1,
        ]);

        $service = app(DesignatorService::class);

        $duplicate = $service->validate('r1', $project->id, null);
        $this->assertFalse($duplicate['valid']);
        $this->assertContains('位号 R1 在同工程同层级已存在。', $duplicate['errors']);

        $available = $service->validate('R3', $project->id, null, $item->id);
        $this->assertTrue($available['valid']);

        $this->expectException(InvalidArgumentException::class);
        BomItem::create([
            'project_id' => $project->id,
            'designators' => ['R1'],
            'quantity' => 1,
        ]);
    }

    public function test_same_designator_is_allowed_on_a_different_level(): void
    {
        $project = BomProject::create(['name' => 'designator-levels']);
        $parent = BomItem::create([
            'project_id' => $project->id,
            'designators' => ['R1'],
            'quantity' => 1,
        ]);

        $service = app(DesignatorService::class);
        $this->assertTrue($service->validate('R1', $project->id, $parent->id)['valid']);

        $child = BomItem::create([
            'project_id' => $project->id,
            'parent_id' => $parent->id,
            'designators' => ['R1'],
            'quantity' => 1,
        ]);

        $this->assertSame($parent->id, $child->parent_id);
    }
}
