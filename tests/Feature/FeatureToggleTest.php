<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Models\AlternateGroup;
use ElectronicsBom\Models\Attachment;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\EcnRecord;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\QuoteTier;
use ElectronicsBom\Services\BomExportService;
use ElectronicsBom\Services\MasterDataSyncService;
use ElectronicsBom\Support\FeatureGate;
use ElectronicsBom\Tests\TestCase;
use InvalidArgumentException;

class FeatureToggleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('electronics-bom.features.ecn', false);
    }

    public function test_all_six_feature_flags_are_read_from_configuration(): void
    {
        $features = ['alternates', 'ecn', 'specs', 'quotes', 'material_library', 'excel_export'];
        $gate = app(FeatureGate::class);

        foreach ($features as $feature) {
            config()->set("electronics-bom.features.{$feature}", false);
            $this->assertFalse($gate->enabled($feature));

            try {
                $gate->assertEnabled($feature);
                $this->fail("功能 {$feature} 关闭后 assertEnabled 未抛异常。");
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString($feature, $exception->getMessage());
            }
        }
    }

    public function test_disabled_features_block_writes_and_exports(): void
    {
        $project = BomProject::create(['name' => 'feature-off']);
        $material = Material::create(['part_number' => 'FO-001', 'name' => '开关测试']);

        config()->set('electronics-bom.features.alternates', false);
        $this->assertThrows(function () use ($material): void {
            AlternateGroup::create(['material_id' => $material->id]);
        }, InvalidArgumentException::class);

        config()->set('electronics-bom.features.quotes', false);
        $this->assertThrows(function () use ($material): void {
            QuoteTier::create(['material_id' => $material->id, 'moq' => 1, 'unit_price' => 1]);
        }, InvalidArgumentException::class);

        config()->set('electronics-bom.features.specs', false);
        $this->assertThrows(function () use ($project): void {
            Attachment::create([
                'attachable_type' => BomProject::class,
                'attachable_id' => $project->id,
                'disk' => 'ebom',
                'path' => 'specs/test.pdf',
                'original_name' => 'test.pdf',
                'category' => Attachment::SPEC,
            ]);
        }, InvalidArgumentException::class);

        $before = EcnRecord::count();
        BomItem::create([
            'project_id' => $project->id,
            'material_id' => $material->id,
            'quantity' => 1,
        ]);
        $this->assertSame($before, EcnRecord::count());

        config()->set('electronics-bom.features.material_library', false);
        $this->assertThrows(function (): void {
            app(MasterDataSyncService::class)->sync('material', 'FO-001', ['name' => '同步测试']);
        }, InvalidArgumentException::class);

        config()->set('electronics-bom.features.excel_export', false);
        $this->assertThrows(function () use ($project): void {
            app(BomExportService::class)->rows($project);
        }, InvalidArgumentException::class);
    }
}
