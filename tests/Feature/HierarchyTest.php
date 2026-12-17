<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Services\BomHierarchyService;
use ElectronicsBom\Tests\TestCase;
use InvalidArgumentException;

class HierarchyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('electronics-bom.features.ecn', false);
    }

    public function test_tree_and_path_are_built_from_parent_links(): void
    {
        [$project, $root, $child, $leaf] = $this->threeLevelTree();
        $service = app(BomHierarchyService::class);

        $this->assertSame(
            implode('/', [$root->id, $child->id, $leaf->id]),
            $service->pathFor($leaf->fresh())
        );

        $tree = $service->tree($project);
        $this->assertTrue($tree->has($root->id));
        $this->assertTrue($tree->has($child->id));
        $this->assertSame($leaf->id, $tree->get($child->id)->first()->id);
    }

    public function test_cycle_detection_rejects_saving_a_parent_loop(): void
    {
        [, $root, $child, $leaf] = $this->threeLevelTree();
        $service = app(BomHierarchyService::class);

        $this->assertFalse($service->wouldCycle($root->id, null));
        $this->assertTrue($service->wouldCycle($root->id, $root->id));
        $this->assertTrue($service->wouldCycle($root->id, $child->id));
        $this->assertTrue($service->wouldCycle($child->id, $leaf->id));

        $root->parent_id = $child->id;
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('BOM 层级不能形成循环引用。');
        $root->save();
    }

    /**
     * @return array{0: BomProject, 1: BomItem, 2: BomItem, 3: BomItem}
     */
    protected function threeLevelTree(): array
    {
        $project = BomProject::create(['name' => 'hierarchy']);

        $root = BomItem::create([
            'project_id' => $project->id,
            'quantity' => 1,
            'sort_order' => 1,
        ]);
        $child = BomItem::create([
            'project_id' => $project->id,
            'parent_id' => $root->id,
            'quantity' => 2,
            'sort_order' => 2,
        ]);
        $leaf = BomItem::create([
            'project_id' => $project->id,
            'parent_id' => $child->id,
            'quantity' => 3,
            'sort_order' => 3,
        ]);

        return [$project, $root, $child, $leaf];
    }
}
