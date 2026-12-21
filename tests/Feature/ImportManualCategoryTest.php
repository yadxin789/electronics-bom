<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Livewire\ImportWizard;
use ElectronicsBom\Services\BomImportService;
use ElectronicsBom\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;

/**
 * 导入预览里「未识别行」的手工分类界面：能标红、能选、选择能带到导入。
 */
class ImportManualCategoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('ebom:seed-categories');
    }

    protected function csv(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'ebom_manual_').'.csv';
        file_put_contents($path, $content);

        return $path;
    }

    public function test_wizard_shows_unmatched_rows_and_category_select(): void
    {
        $this->actingAsBomUser();

        $csv = $this->csv(implode("\n", [
            'ITEM NO.,PART NUMBER,DESCRIPTION,QTY.,MATERIAL,FINISH',
            '1,PL-PSU120-01,上壳 黑色磨砂 含 4 个卡扣位,1,PC+ABS,晒纹',
        ]));

        $preview = app(BomImportService::class)->previewEdaFile($csv, '结构件.csv', 'auto', 'plastic');
        @unlink($csv);

        Livewire::test(ImportWizard::class)
            ->set('mode', 'eda')
            ->set('targetCategory', 'plastic')
            ->set('preview', $preview)
            ->assertSee('没能自动归类')
            ->assertSee('未识别')
            ->assertSee('PL-PSU120-01')
            ->assertSee('面壳');
    }

    public function test_wizard_clears_overrides(): void
    {
        $this->actingAsBomUser();

        Livewire::test(ImportWizard::class)
            ->set('categoryOverrides', [0 => 'PL/02/02'])
            ->call('clearOverrides')
            ->assertSet('categoryOverrides', []);
    }
}
