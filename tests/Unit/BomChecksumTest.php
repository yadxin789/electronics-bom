<?php

namespace ElectronicsBom\Tests\Unit;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Services\BomChecksumService;
use PHPUnit\Framework\TestCase;

class BomChecksumTest extends TestCase
{
    public function test_checksum_changes_when_item_field_changes(): void
    {
        $project = new BomProject(['id' => 1, 'name' => '测试工程', 'version' => '1.0.0']);
        $item = new BomItem([
            'id' => 1,
            'project_id' => 1,
            'material_id' => 1,
            'designators' => ['R1'],
            'quantity' => 2,
            'attrition' => 0,
            'setup_quantity' => 0,
            'rounding_multiple' => 1,
            'piece_count' => null,
            'flags' => [],
        ]);
        $project->setRelation('items', collect([$item]));

        $service = new BomChecksumService();
        $before = $service->compute($project);

        $item->quantity = 3;

        $this->assertNotSame($before, $service->compute($project));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $before);
    }
}
