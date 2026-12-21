<?php

namespace ElectronicsBom\Tests\Unit;

use ElectronicsBom\Support\MaterialClassifier;
use ElectronicsBom\Tests\TestCase;

/**
 * 导入时按名称/规格猜物料小类：PCB 软件导出的 BOM 没有本厂分类，
 * 靠关键词把器件归到 EL/xx/yy，避免全部落进「贴片电阻」。
 */
class MaterialClassifierTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: array<int, string>, 2: string}>
     */
    public static function electronicSamples(): array
    {
        return [
            '电源 IC' => ['electronic', ['TPS54331', '3A 28V 同步降压转换器 SOP-8', 'SOIC-8'], 'EL/06/01'],
            'LDO 稳压' => ['electronic', ['AMS1117-3.3', '1A 低压差线性稳压器', 'SOT-223'], 'EL/06/01'],
            'MCU' => ['electronic', ['STM32F103C8T6', 'ARM Cortex-M3 MCU', 'LQFP-48'], 'EL/06/02'],
            '肖特基' => ['electronic', ['SS34', '40V 3A 肖特基二极管', 'DO-214AC'], 'EL/04/02'],
            '整流桥' => ['electronic', ['GBU406', '4A 600V 整流桥', 'GBU'], 'EL/04/01'],
            'LED' => ['electronic', ['LED_GREEN', '绿色 0805 发光二极管', '0805'], 'EL/04/05'],
            'MOSFET' => ['electronic', ['12N60', '600V 8A N 沟道 MOSFET', 'TO-220F'], 'EL/05/02'],
            '贴片电容' => ['electronic', ['100nF', '50V X7R ±10% 贴片电容', '0603'], 'EL/02/01'],
            '电解电容' => ['electronic', ['100uF', '400V 105℃ 铝电解电容', 'Radial'], 'EL/02/05'],
            '安规电容' => ['electronic', ['MPX224K', '0.22uF 275VAC X2 安规电容', 'THT'], 'EL/02/06'],
            '共模电感' => ['electronic', ['UU10.5', '10mH 2A 共模电感', 'THT'], 'EL/03/02'],
            '变压器' => ['electronic', ['EE25', '12V/5A 65kHz 高频变压器', 'EE25'], 'EL/03/01'],
            '排针' => ['electronic', ['Header 2x5', '2.54mm 双排排针 10P', 'HDR_2X5'], 'EL/08/03'],
            'Type-C' => ['electronic', ['TYPE-C-16P', 'USB Type-C 母座 16P', 'SMD'], 'EL/08/02'],
            '保险丝' => ['electronic', ['T3.15A', 'T3.15A 250V 慢断 保险丝', '5x20'], 'EL/09/03'],
            '保险电阻' => ['electronic', ['FUS1206', '10Ω 1/4W 熔断型 保险电阻', '1206'], 'EL/09/04'],
            '贴片电阻' => ['electronic', ['RC0805', '100KΩ 1% 1/8W 贴片电阻', '0805'], 'EL/01/01'],
            'PCB' => ['electronic', ['PCB-PSU120', 'FR-4 1.6mm 2 层 线路板', '100x60mm'], 'EL/10/02'],
        ];
    }

    /**
     * @param  array<int, string>  $parts
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('electronicSamples')]
    public function test_electronic_parts_are_classified(string $category, array $parts, string $expected): void
    {
        $this->assertSame($expected, MaterialClassifier::classify($category, $parts));
    }

    public function test_unknown_text_falls_back_to_null(): void
    {
        $this->assertNull(MaterialClassifier::classify('electronic', ['XYZ-123', '', '']));
        $this->assertNull(MaterialClassifier::classify('plastic', ['MISC-001', '待定结构件']));
    }

    public function test_hardware_fasteners_and_heatsinks_are_classified(): void
    {
        $this->assertSame('HW/03/01', MaterialClassifier::classify('hardware', ['M3x8 机牙螺丝']));
        $this->assertSame('HW/03/03', MaterialClassifier::classify('hardware', ['M3 六角螺母']));
        $this->assertSame('HW/02/01', MaterialClassifier::classify('hardware', ['铝挤散热器 60x40']));
        $this->assertSame('HW/05/02', MaterialClassifier::classify('hardware', ['接地弹片']));
        $this->assertSame('HW/02/03', MaterialClassifier::classify('hardware', ['导热硅胶垫 30x30x2']));
        $this->assertSame('HW/04/01', MaterialClassifier::classify('hardware', ['M3 六角铜柱 10mm']));
        $this->assertSame('HW/01/02', MaterialClassifier::classify('hardware', ['底盖 SPCC 1.0mm']));
        $this->assertSame('HW/06', MaterialClassifier::classify('hardware', ['不锈钢装饰圈']));
    }

    /**
     * 结构设计软件的描述写法：部位词 + 颜色 + 表面处理 + 特征。
     *
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function cadSamples(): array
    {
        return [
            '上壳' => ['plastic', '上壳 黑色磨砂 含 4 个卡扣位', 'PL/01/01'],
            '下壳当底壳' => ['plastic', '下壳 黑色磨砂 含散热窗', 'PL/02/02'],
            '后盖' => ['plastic', '后盖 白色 ABS', 'PL/02/01'],
            '中框' => ['plastic', '中框 铝合金包边', 'PL/01/03'],
            '电源按键' => ['plastic', '电源按键 白色高光', 'PL/03/01'],
            '组合键' => ['plastic', '按键组 五键', 'PL/03/02'],
            '导光柱' => ['plastic', '导光柱 透明 PC', 'PL/05/02'],
            '镜片' => ['plastic', '镜片 透明 PMMA', 'PL/05/01'],
            '胶塞' => ['plastic', '胶塞 黑色 TPE', 'PL/06/03'],
            '脚垫' => ['plastic', '脚垫 黑色硅胶 背胶', 'PL/06/04'],
            '卡扣' => ['plastic', '卡扣 白色 POM 弹臂 4mm', 'PL/04/04'],
            '胶柱' => ['plastic', '胶柱 D3x8 热熔', 'PL/04/03'],
            '英文上壳' => ['plastic', 'Upper housing, black matte, 4 clips', 'PL/01/01'],
            '英文底壳' => ['plastic', 'Bottom cover, black, ventilation slots', 'PL/02/02'],
            '英文导光' => ['plastic', 'Light guide, transparent PC', 'PL/05/02'],
            'PCBA' => ['assembly', '主控 PCBA PSU120-MB-V1.2', 'AS/01/01'],
            '线束' => ['assembly', '输出线束 DC5521-1M', 'AS/03/01'],
            '锡膏' => ['auxiliary', '无铅锡膏 SAC305 500g', 'AX/01/01'],
            '扎带' => ['auxiliary', '尼龙扎带 2.5x100mm', 'AX/05/01'],
            '导热硅脂' => ['auxiliary', '导热硅脂 1.5W/m·K', 'AX/02/02'],
            '珍珠棉' => ['packaging', '珍珠棉内衬 110x60x35mm', 'PK/04/02'],
            'PE 袋' => ['packaging', 'PE 袋 150x220mm', 'PK/06/01'],
            '说明书' => ['packaging', '说明书 A5 双面彩印 4 页', 'PK/02/01'],
            '外箱' => ['packaging', '外箱 400x300x250mm 五层瓦楞', 'PK/05/01'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('cadSamples')]
    public function test_structural_and_other_categories_are_classified(string $category, string $text, string $expected): void
    {
        $this->assertSame($expected, MaterialClassifier::classify($category, [$text]));
    }

    public function test_demo_catalog_is_fully_classified(): void
    {
        $total = 0;
        $unmatched = [];

        foreach (\ElectronicsBom\Support\DemoBomCatalog::all() as $category => $rows) {
            foreach ($rows as $row) {
                $total++;
                $guess = MaterialClassifier::classify($category, [
                    (string) ($row['name'] ?? ''),
                    (string) ($row['spec'] ?? ''),
                    (string) ($row['footprint'] ?? ''),
                    (string) ($row['mpn'] ?? ''),
                ]);

                if ($guess === null) {
                    $unmatched[] = $category.':'.$row['name'];
                }
            }
        }

        $this->assertSame([], $unmatched, '演示数据的 44 行应全部能自动归类');
        $this->assertSame(44, $total);
    }
}
