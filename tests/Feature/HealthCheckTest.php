<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Exports\HealthCheckExport;
use ElectronicsBom\Models\AlternateGroup;
use ElectronicsBom\Models\AlternateItem;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\QuoteTier;
use ElectronicsBom\Services\BomHealthCheckService;
use ElectronicsBom\Tests\TestCase;

class HealthCheckTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('electronics-bom.features.ecn', false);
    }

    public function test_all_seven_issue_categories_are_detected_and_exportable(): void
    {
        $project = BomProject::create([
            'name' => 'health-check',
            'validated' => false,
        ]);

        $obsolete = Material::create([
            'part_number' => 'HC-001',
            'name' => '禁用电容',
            'package' => '0603',
            'category_key' => 'mlcc',
            'lifecycle' => Material::OBSOLETE,
            'parameters' => ['capacitance' => 1, 'voltage' => 1000],
        ]);

        $belowMoq = Material::create([
            'part_number' => 'HC-002',
            'name' => '电感',
            'package' => '0805',
            'category_key' => 'inductor',
        ]);
        QuoteTier::create([
            'material_id' => $belowMoq->id,
            'moq' => 100,
            'unit_price' => 1.0000,
        ]);

        $firstItem = BomItem::create([
            'project_id' => $project->id,
            'material_id' => $obsolete->id,
            'designators' => ['C1'],
            'quantity' => 1,
        ]);
        BomItem::create([
            'project_id' => $project->id,
            'material_id' => $belowMoq->id,
            'designators' => ['L1'],
            'quantity' => 1,
        ]);

        $group = AlternateGroup::create([
            'material_id' => $obsolete->id,
            'name' => '替代组',
        ]);
        AlternateItem::create([
            'group_id' => $group->id,
            'material_id' => $belowMoq->id,
            'level' => AlternateItem::LIMITED,
            'limitation_note' => null,
        ]);

        $issues = app(BomHealthCheckService::class)->check($project->fresh(), 1);
        $categories = array_column($issues, 'category');

        foreach (['缺价', '未达 MOQ', '缺规格书', '禁用物料', '参数越限', '替代缺备注', '未验证'] as $category) {
            $this->assertContains($category, $categories, "未检测到问题类别：{$category}");
        }

        $rows = (new HealthCheckExport())->rows($issues);
        $this->assertSame(['严重级别', '类别', '说明'], $rows[0]);
        $this->assertCount(count($issues) + 1, $rows);
        $this->assertNotNull($firstItem->id);
    }
}
