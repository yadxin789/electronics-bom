<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Support\FeatureGate;
use ElectronicsBom\Models\Manufacturer;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialMpn;
use ElectronicsBom\Models\Supplier;
use ElectronicsBom\Models\SupplierPart;
use ElectronicsBom\Models\SyncLog;
use Illuminate\Support\Facades\DB;

/**
 * 主数据同步（D17）：物料/制造商/MPN/供应商/SPN 按外部 ID 幂等。
 */
class MasterDataSyncService
{
    protected FeatureGate $features;

    public function __construct(?FeatureGate $features = null)
    {
        $this->features = $features ?? new FeatureGate();
    }

    public function sync(string $type, string $externalId, array $payload): SyncLog
    {
        $this->features->assertEnabled('material_library');

        $checksum = hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $log = SyncLog::firstOrNew(['type' => $type, 'external_id' => $externalId]);

        if ($log->checksum === $checksum && $log->exists) {
            return $log;
        }

        DB::transaction(function () use ($type, $externalId, $payload, $checksum, $log): void {
            match ($type) {
                SyncLog::MATERIAL => Material::updateOrCreate(
                    ['external_id' => $externalId],
                    [
                        'part_number' => $payload['part_number'] ?? $externalId,
                        'name' => $payload['name'] ?? $externalId,
                        'package' => $payload['package'] ?? null,
                        'category_key' => $payload['category_key'] ?? null,
                        'parameters' => $payload['parameters'] ?? null,
                        'lifecycle' => $payload['lifecycle'] ?? 'production',
                    ]
                ),
                SyncLog::MANUFACTURER => Manufacturer::updateOrCreate(
                    ['external_id' => $externalId],
                    ['name' => $payload['name'] ?? $externalId, 'brand' => $payload['brand'] ?? null]
                ),
                SyncLog::SUPPLIER => Supplier::updateOrCreate(
                    ['external_id' => $externalId],
                    [
                        'name' => $payload['name'] ?? $externalId,
                        'contact' => $payload['contact'] ?? null,
                        'lead_time_days' => $payload['lead_time_days'] ?? null,
                    ]
                ),
                SyncLog::MPN => MaterialMpn::updateOrCreate(
                    [
                        'material_id' => $payload['material_id'] ?? 0,
                        'mpn' => $payload['mpn'] ?? $externalId,
                    ],
                    ['manufacturer_id' => $payload['manufacturer_id'] ?? null]
                ),
                SyncLog::SPN => SupplierPart::updateOrCreate(
                    [
                        'supplier_id' => $payload['supplier_id'] ?? 0,
                        'spn' => $payload['spn'] ?? $externalId,
                    ],
                    ['material_id' => $payload['material_id'] ?? 0]
                ),
                default => null,
            };

            $log->fill([
                'checksum' => $checksum,
                'status' => 'synced',
                'message' => null,
                'synced_at' => now(),
            ])->save();
        });

        return $log;
    }
}
