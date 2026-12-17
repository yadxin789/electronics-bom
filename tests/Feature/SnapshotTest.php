<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\QuoteTier;
use ElectronicsBom\Services\SnapshotService;
use ElectronicsBom\Tests\TestCase;
use Illuminate\Support\Facades\File;
use LogicException;

class SnapshotTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('electronics-bom.features.ecn', false);
    }

    public function test_snapshot_is_readonly_verifiable_and_archivable(): void
    {
        $project = $this->projectWithPricedItem();
        $service = app(SnapshotService::class);

        $snapshot = $service->create($project);

        $this->assertTrue($snapshot->isReadOnly());
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $snapshot->checksum);
        $this->assertArrayHasKey('items', $snapshot->meta);
        $this->assertArrayHasKey('unit_price_minor', $snapshot->meta['items'][0]);
        $this->assertTrue($service->verify($snapshot));

        $path = $service->archive($snapshot);
        $this->assertTrue(File::exists($path));
        $this->assertSame($path, $snapshot->fresh()->package_path);

        $snapshot->package_path = 'tampered.zip';
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('快照为只读版本，不能修改。');
        $snapshot->save();
    }

    public function test_changed_project_checksum_rejects_archive_export(): void
    {
        $project = $this->projectWithPricedItem();
        $service = app(SnapshotService::class);
        $snapshot = $service->create($project);

        $item = $project->items()->first();
        $item->quantity = 99;
        $item->saveQuietly();

        $this->assertFalse($service->verify($snapshot->fresh()));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('快照校验和不一致，禁止导出归档包。');
        $service->archive($snapshot);
    }

    protected function projectWithPricedItem(): BomProject
    {
        $project = BomProject::create(['name' => 'snapshot-project']);
        $material = Material::create([
            'part_number' => 'SNAP-001',
            'name' => '快照物料',
        ]);
        QuoteTier::create([
            'material_id' => $material->id,
            'moq' => 1,
            'unit_price' => 2.5000,
        ]);
        BomItem::create([
            'project_id' => $project->id,
            'material_id' => $material->id,
            'designators' => ['R1'],
            'quantity' => 2,
        ]);

        return $project->fresh();
    }
}
