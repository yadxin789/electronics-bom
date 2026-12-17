<?php

namespace ElectronicsBom\Tests\Unit;

use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialMpn;
use ElectronicsBom\Services\MaterialDuplicateService;
use PHPUnit\Framework\TestCase;

class PartNumberTest extends TestCase
{
    public function test_duplicate_reasons_include_part_number_parameters_and_mpn(): void
    {
        $material = new Material([
            'part_number' => 'PART-001',
            'package' => '0603',
            'category_key' => 'mlcc',
            'parameters' => ['capacitance' => 1, 'voltage' => 25],
        ]);
        $material->setRelation('mpns', collect([
            new MaterialMpn(['mpn' => 'ABC123']),
        ]));

        $reasons = (new MaterialDuplicateService())->reasons($material, [
            'part_number' => 'PART-001',
            'package' => '0603',
            'category_key' => 'mlcc',
            'parameters' => ['voltage' => 25, 'capacitance' => 1],
            'mpns' => ['abc123'],
        ]);

        $this->assertContains('料号相同', $reasons);
        $this->assertContains('封装、品类与参数相同', $reasons);
        $this->assertContains('MPN 相同', $reasons);
    }

    public function test_unrelated_material_is_not_flagged(): void
    {
        $material = new Material([
            'part_number' => 'PART-002',
            'package' => '0805',
            'category_key' => 'mlcc',
            'parameters' => ['capacitance' => 10],
        ]);
        $material->setRelation('mpns', collect());

        $this->assertSame([], (new MaterialDuplicateService())->reasons($material, [
            'part_number' => 'PART-001',
            'package' => '0603',
            'category_key' => 'mlcc',
            'parameters' => ['capacitance' => 1],
            'mpns' => ['XYZ'],
        ]));
    }
}
