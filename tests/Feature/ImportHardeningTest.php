<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Exceptions\ImportRejected;
use ElectronicsBom\Services\BomImportService;
use ElectronicsBom\Tests\TestCase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use ZipArchive;

/**
 * 导入文件硬化的边界：只认 xlsx/csv、体积/行数上限、压缩包结构与文件头校验。
 */
class ImportHardeningTest extends TestCase
{
    protected string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/ebom-import-'.uniqid();
        mkdir($this->dir, 0777, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/*') ?: [] as $file) {
            @unlink($file);
        }

        @rmdir($this->dir);

        parent::tearDown();
    }

    public function test_csv_import_reads_header_and_rows(): void
    {
        $path = $this->dir.'/bom.csv';
        file_put_contents($path, "\xEF\xBB\xBF位号,料号,数量\nU1,PN-1,2\nU2,PN-2,3\n");

        $rows = app(BomImportService::class)->rowsFromFile($path, 'bom.csv');

        $this->assertCount(2, $rows);
        $this->assertSame('U1', $rows[0]['designators']);
        $this->assertSame('PN-2', $rows[1]['part_number']);
        $this->assertSame('3', (string) $rows[1]['quantity']);
    }

    public function test_semicolon_csv_is_detected(): void
    {
        $path = $this->dir.'/bom-semicolon.csv';
        file_put_contents($path, "位号;料号;数量\nU1;PN-1;2\n");

        $rows = app(BomImportService::class)->rowsFromFile($path, 'bom-semicolon.csv');

        $this->assertSame('PN-1', $rows[0]['part_number']);
        $this->assertSame('2', (string) $rows[0]['quantity']);
    }

    public function test_xlsx_import_still_works(): void
    {
        $path = $this->dir.'/bom.xlsx';
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['位号', '料号', '数量'],
            ['U1', 'PN-1', 2],
        ]);
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        $rows = app(BomImportService::class)->rowsFromFile($path, 'bom.xlsx');

        $this->assertCount(1, $rows);
        $this->assertSame('PN-1', $rows[0]['part_number']);
    }

    public function test_legacy_xls_extension_is_rejected(): void
    {
        $path = $this->dir.'/bom.xls';
        file_put_contents($path, 'irrelevant');

        $this->expectException(ImportRejected::class);
        $this->expectExceptionMessage('仅支持 .xlsx 与 .csv');

        app(BomImportService::class)->rowsFromFile($path, 'bom.xls');
    }

    public function test_csv_extension_with_binary_body_is_rejected(): void
    {
        $path = $this->dir.'/fake.csv';
        file_put_contents($path, "\x00\x01\x02\x03binary");

        $this->expectException(ImportRejected::class);
        $this->expectExceptionMessage('二进制');

        app(BomImportService::class)->rowsFromFile($path, 'fake.csv');
    }

    public function test_xlsx_extension_with_non_zip_body_is_rejected(): void
    {
        $path = $this->dir.'/fake.xlsx';
        file_put_contents($path, 'plain text');

        $this->expectException(ImportRejected::class);
        $this->expectExceptionMessage('不是有效的 xlsx 压缩包');

        app(BomImportService::class)->rowsFromFile($path, 'fake.xlsx');
    }

    public function test_file_size_limit_is_enforced(): void
    {
        config()->set('electronics-bom.import.max_bytes', 10);

        $path = $this->dir.'/big.csv';
        file_put_contents($path, str_repeat('a', 64));

        $this->expectException(ImportRejected::class);
        $this->expectExceptionMessage('文件体积超过上限');

        app(BomImportService::class)->rowsFromFile($path, 'big.csv');
    }

    public function test_row_limit_is_enforced(): void
    {
        config()->set('electronics-bom.import.max_rows', 2);

        $path = $this->dir.'/many.csv';
        file_put_contents($path, "料号,数量\nA,1\nB,2\nC,3\n");

        $this->expectException(ImportRejected::class);
        $this->expectExceptionMessage('数据行超过上限');

        app(BomImportService::class)->rowsFromFile($path, 'many.csv');
    }

    public function test_zip_with_too_many_entries_is_rejected(): void
    {
        config()->set('electronics-bom.import.max_zip_entries', 1);

        $path = $this->dir.'/bomb.xlsx';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE);
        $zip->addFromString('a.xml', '<a/>');
        $zip->addFromString('b.xml', '<b/>');
        $zip->close();

        $this->expectException(ImportRejected::class);
        $this->expectExceptionMessage('内部条目过多');

        app(BomImportService::class)->rowsFromFile($path, 'bomb.xlsx');
    }
}
