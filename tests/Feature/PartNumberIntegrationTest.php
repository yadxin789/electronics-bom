<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialMpn;
use ElectronicsBom\Services\BomExportService;
use ElectronicsBom\Tests\TestCase;
use Illuminate\Database\QueryException;

class PartNumberIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('electronics-bom.features.ecn', false);
    }

    public function test_mpn_is_unique_and_exported(): void
    {
        $material = Material::create([
            'part_number' => 'PN-001',
            'name' => '带 MPN 的物料',
            'package' => '0603',
        ]);
        MaterialMpn::create([
            'material_id' => $material->id,
            'mpn' => 'MPN-001',
        ]);

        $project = BomProject::create(['name' => 'part-number']);
        BomItem::create([
            'project_id' => $project->id,
            'material_id' => $material->id,
            'designators' => ['U1'],
            'quantity' => 1,
        ]);

        $rows = app(BomExportService::class)->rows($project, 'quote');

        $this->assertSame('料号', $rows[0][2]);
        $this->assertSame('MPN', $rows[0][5]);
        $this->assertSame('MPN-001', $rows[1][5]);

        $this->expectException(QueryException::class);
        MaterialMpn::create([
            'material_id' => $material->id,
            'mpn' => 'MPN-001',
        ]);
    }
}
