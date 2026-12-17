<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\QuoteTier;
use ElectronicsBom\Services\ExportFileService;
use ElectronicsBom\Tests\TestCase;
use ZipArchive;

class ExportFileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('electronics-bom.features.ecn', false);
    }

    public function test_excel_pdf_and_zip_files_are_generated(): void
    {
        $project = BomProject::create(['name' => '导出验证工程', 'version' => '1.0.0']);
        $material = Material::create([
            'part_number' => 'EXP-001',
            'name' => '中文物料名称',
            'package' => '0603',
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

        $service = app(ExportFileService::class);
        $files = [];

        try {
            $excel = $files[] = $service->excel($project, 'quote');
            $pdf = $files[] = $service->pdf($project, 'quote');
            $archive = $files[] = $service->zip($project);

            $this->assertFileExists($excel);
            $this->assertFileExists($pdf);
            $this->assertFileExists($archive);

            $this->assertSame('PK', (string) file_get_contents($excel, false, null, 0, 2));
            $this->assertStringStartsWith('%PDF-', (string) file_get_contents($pdf, false, null, 0, 8));
            $this->assertGreaterThan(1000, filesize($pdf));

            $xlsx = new ZipArchive();
            $this->assertTrue($xlsx->open($excel) === true);
            $this->assertNotFalse($xlsx->locateName('xl/workbook.xml'));
            $xlsx->close();

            $zip = new ZipArchive();
            $this->assertTrue($zip->open($archive) === true);
            $this->assertNotFalse($zip->locateName('bom.json'));
            $zip->close();
        } finally {
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
    }
}
