<?php

namespace ElectronicsBom\Tests\Unit;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\QuoteTier;
use ElectronicsBom\Services\CostCalculator;
use ElectronicsBom\Services\HierarchyRollupService;
use ElectronicsBom\Services\QuantityCalculator;
use ElectronicsBom\Services\QuoteTierMatcher;
use PHPUnit\Framework\TestCase;

class RollupTest extends TestCase
{
    public function test_child_cost_is_rolled_up_once_to_each_parent(): void
    {
        $project = $this->projectWithItems(
            $this->materialWithPrice(2.0),
            $this->materialWithPrice(2.0)
        );

        $result = $this->service()->rollup($project, 1);

        $this->assertSame(40000, $result['items'][2]['cost_minor']);
        $this->assertSame(60000, $result['items'][1]['cost_minor']);
        $this->assertSame(60000, $result['total_minor']);
        $this->assertSame(0, $result['missing_count']);
    }

    public function test_missing_price_bubbles_to_parent_without_zero_costing(): void
    {
        $priced = $this->materialWithPrice(2.0);
        $missingMaterial = new Material(['id' => 2, 'part_number' => 'NO-PRICE']);
        $missingMaterial->setRelation('quoteTiers', collect());

        $project = $this->projectWithItems($priced, $missingMaterial);

        $result = $this->service()->rollup($project, 1);

        $this->assertTrue($result['items'][2]['missing_price']);
        $this->assertTrue($result['items'][1]['missing_price']);
        $this->assertSame(1, $result['missing_count']);
        $this->assertSame(20000, $result['total_minor']);
    }

    protected function service(): HierarchyRollupService
    {
        return new HierarchyRollupService(new CostCalculator(new QuoteTierMatcher(), new QuantityCalculator()));
    }

    protected function materialWithPrice(float $price): Material
    {
        $material = new Material(['id' => 1, 'part_number' => 'PART-1']);
        $material->setRelation('quoteTiers', collect([
            new QuoteTier(['moq' => 1, 'unit_price' => $price]),
        ]));

        return $material;
    }

    protected function projectWithItems(Material $rootMaterial, Material $childMaterial): BomProject
    {
        $root = new BomItem([
            'id' => 1,
            'project_id' => 1,
            'parent_id' => null,
            'material_id' => 1,
            'quantity' => 1,
            'attrition' => 0,
            'setup_quantity' => 0,
            'rounding_multiple' => 1,
            'flags' => [],
        ]);
        $root->setRelation('material', $rootMaterial);

        $child = new BomItem([
            'id' => 2,
            'project_id' => 1,
            'parent_id' => 1,
            'material_id' => 2,
            'quantity' => 2,
            'attrition' => 0,
            'setup_quantity' => 0,
            'rounding_multiple' => 1,
            'flags' => [],
        ]);
        $child->setRelation('material', $childMaterial);

        $project = new BomProject(['id' => 1, 'version' => '1.0.0']);
        $project->setRelation('items', collect([$root, $child]));

        return $project;
    }
}
