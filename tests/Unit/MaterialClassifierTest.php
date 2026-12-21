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
        $this->assertNull(MaterialClassifier::classify('plastic', ['上壳', '黑色磨砂']));
    }

    public function test_hardware_fasteners_and_heatsinks_are_classified(): void
    {
        $this->assertSame('HW/03/01', MaterialClassifier::classify('hardware', ['M3x8 机牙螺丝']));
        $this->assertSame('HW/03/03', MaterialClassifier::classify('hardware', ['M3 六角螺母']));
        $this->assertSame('HW/02/01', MaterialClassifier::classify('hardware', ['铝挤散热器 60x40']));
        $this->assertSame('HW/05/02', MaterialClassifier::classify('hardware', ['接地弹片']));
    }
}
