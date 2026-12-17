<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\SyncLog;
use ElectronicsBom\Services\MasterDataSyncService;
use ElectronicsBom\Tests\TestCase;

class MasterDataSyncTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('electronics-bom.features.material_library', true);
    }

    public function test_repeated_sync_with_same_payload_is_idempotent(): void
    {
        $service = app(MasterDataSyncService::class);
        $payload = [
            'part_number' => 'SYNC-001',
            'name' => '同步物料',
            'package' => '0603',
            'parameters' => ['capacitance' => 1],
        ];

        $first = $service->sync(SyncLog::MATERIAL, 'SYNC-001', $payload);
        $second = $service->sync(SyncLog::MATERIAL, 'SYNC-001', $payload);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, SyncLog::count());
        $this->assertSame(1, Material::count());
        $this->assertFalse($second->wasChanged());
    }

    public function test_changed_payload_updates_existing_record_without_duplicates(): void
    {
        $service = app(MasterDataSyncService::class);
        $service->sync(SyncLog::MATERIAL, 'SYNC-002', [
            'part_number' => 'SYNC-002',
            'name' => '旧名称',
        ]);
        $updated = $service->sync(SyncLog::MATERIAL, 'SYNC-002', [
            'part_number' => 'SYNC-002',
            'name' => '新名称',
        ]);

        $this->assertSame(1, SyncLog::count());
        $this->assertSame(1, Material::count());
        $this->assertSame('新名称', Material::query()->where('external_id', 'SYNC-002')->value('name'));
        $this->assertNotSame(hash('sha256', json_encode(['name' => '旧名称'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), $updated->checksum);
    }
}
