<?php

namespace ElectronicsBom\Support;

/**
 * 六类 BOM 的整机演示数据（EB-PSU120 120W 电源适配器）。
 *
 * 每类都是一张独立子表的真实字段组合：电子料覆盖位号/封装/规格/MPN/贴装面，
 * 塑胶料覆盖材料/颜色/表面处理/模具/穴数/单重，五金料覆盖材质/料厚/工艺，
 * 其余三类按行业常用字段。用 ebom:demo-data 写入某个工程。
 */
class DemoBomCatalog
{
    public const PROJECT_NAME = 'EB-PSU120 120W 电源适配器（六表示范）';

    /**
     * 电子料的归类与器件类型：名称 => [物料分类路径, 器件类型]。
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function electronicMeta(): array
    {
        return [
            'PWM 控制 IC' => ['EL/06/01', '电源 IC'],
            '光耦' => ['EL/06/01', '光耦'],
            'N 沟道 MOSFET' => ['EL/05/02', 'MOSFET'],
            '整流桥' => ['EL/04/01', '整流桥'],
            '肖特基二极管' => ['EL/04/02', '肖特基二极管'],
            'X2 安规电容' => ['EL/02/06', '安规电容'],
            '铝电解电容' => ['EL/02/05', '铝电解电容'],
            'MLCC 电容' => ['EL/02/01', '贴片电容'],
            'Y1 安规电容' => ['EL/02/06', '安规电容'],
            '贴片电阻' => ['EL/01/01', '贴片电阻'],
            '保险电阻' => ['EL/09/04', '保险电阻'],
            '共模电感' => ['EL/03/02', '共模电感'],
            '高频变压器' => ['EL/03/01', '高频变压器'],
            '保险丝' => ['EL/09/03', '保险丝'],
            '指示灯 LED' => ['EL/04/05', '发光二极管'],
            'AC 输入端子' => ['EL/08/03', '连接器'],
            'DC 输出线' => ['EL/11/02', '线材'],
            '主控 PCB' => ['EL/10/02', 'PCB'],
        ];
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function all(): array
    {
        return [
            'electronic' => [
                ['name' => 'PWM 控制 IC', 'designators' => 'U1', 'footprint' => 'SOP-8', 'spec' => '电流模式 PWM 控制器 65kHz', 'mpn' => 'OB2269CP', 'manufacturer' => 'On-Bright 昂宝', 'supplier' => '华强电子', 'spn' => 'SP-IC-2269', 'mount_type' => 'SMT', 'side' => 'TOP', 'quantity' => 1, 'unit_price' => 1.85],
                ['name' => '光耦', 'designators' => 'U2', 'footprint' => 'DIP-4', 'spec' => '光电耦合器 CTR 50~600%', 'mpn' => 'PC817B', 'manufacturer' => 'Sharp 夏普', 'supplier' => '华强电子', 'spn' => 'SP-OP-817', 'mount_type' => 'DIP', 'side' => 'TOP', 'quantity' => 1, 'unit_price' => 0.42],
                ['name' => 'N 沟道 MOSFET', 'designators' => 'Q1', 'footprint' => 'TO-220F', 'spec' => '600V / 8A / Rds(on) 0.85Ω', 'mpn' => '12N60', 'manufacturer' => '华润微 CR Micro', 'supplier' => '赛格电子', 'spn' => 'SP-Q-12N60', 'mount_type' => 'DIP', 'side' => 'TOP', 'quantity' => 1, 'unit_price' => 2.60],
                ['name' => '整流桥', 'designators' => 'D1-D4', 'footprint' => 'GBU', 'spec' => '4A / 600V', 'mpn' => 'GBU406', 'manufacturer' => '固锝 GOOD-ARK', 'supplier' => '赛格电子', 'spn' => 'SP-D-GBU406', 'mount_type' => 'DIP', 'side' => 'TOP', 'quantity' => 4, 'unit_price' => 0.95],
                ['name' => '肖特基二极管', 'designators' => 'D5', 'footprint' => 'DO-201', 'spec' => '5A / 100V', 'mpn' => 'SR5100', 'manufacturer' => '固锝 GOOD-ARK', 'supplier' => '赛格电子', 'spn' => 'SP-D-SR5100', 'mount_type' => 'DIP', 'side' => 'TOP', 'quantity' => 1, 'unit_price' => 0.55],
                ['name' => 'X2 安规电容', 'designators' => 'C1,C2', 'footprint' => 'THT P10', 'spec' => '0.22uF 275VAC X2', 'mpn' => 'MPX224K31C3', 'manufacturer' => '法拉 FALA', 'supplier' => '华强电子', 'spn' => 'SP-C-X2224', 'mount_type' => 'DIP', 'side' => 'TOP', 'quantity' => 2, 'unit_price' => 0.78],
                ['name' => '铝电解电容', 'designators' => 'C3', 'footprint' => 'Radial 12.5x20', 'spec' => '100uF 400V 105℃', 'mpn' => '400V100UF-12.5', 'manufacturer' => '艾华 Aishi', 'supplier' => '华强电子', 'spn' => 'SP-C-400V100', 'mount_type' => 'DIP', 'side' => 'TOP', 'quantity' => 1, 'unit_price' => 3.40],
                ['name' => 'MLCC 电容', 'designators' => 'C4,C5,C6', 'footprint' => '0805', 'spec' => '1nF 50V X7R ±10%', 'mpn' => 'CC0805KRX7R9BB102', 'manufacturer' => '国巨 Yageo', 'supplier' => '立创商城', 'spn' => 'C1538', 'mount_type' => 'SMT', 'side' => 'TOP', 'quantity' => 3, 'unit_price' => 0.02],
                ['name' => 'Y1 安规电容', 'designators' => 'C7', 'footprint' => 'THT P7.5', 'spec' => '2.2nF 250VAC Y1', 'mpn' => 'CY222M250', 'manufacturer' => '法拉 FALA', 'supplier' => '华强电子', 'spn' => 'SP-C-Y1222', 'mount_type' => 'DIP', 'side' => 'TOP', 'quantity' => 1, 'unit_price' => 0.65],
                ['name' => '贴片电阻', 'designators' => 'R1,R3', 'footprint' => '0805', 'spec' => '100KΩ 1% 1/8W', 'mpn' => 'RC0805FR-07100KL', 'manufacturer' => '国巨 Yageo', 'supplier' => '立创商城', 'spn' => 'C105580', 'mount_type' => 'SMT', 'side' => 'TOP', 'quantity' => 2, 'unit_price' => 0.01],
                ['name' => '保险电阻', 'designators' => 'R2', 'footprint' => '1206', 'spec' => '10Ω 1% 1/4W 熔断型', 'mpn' => 'FUS1206-10R', 'manufacturer' => '厚声 UniOhm', 'supplier' => '立创商城', 'spn' => 'C128935', 'mount_type' => 'SMT', 'side' => 'TOP', 'quantity' => 1, 'unit_price' => 0.05],
                ['name' => '共模电感', 'designators' => 'L1', 'footprint' => 'THT UU10.5', 'spec' => '10mH 2A', 'mpn' => 'UU10.5-10MH', 'manufacturer' => '顺络 Sunlord', 'supplier' => '赛格电子', 'spn' => 'SP-L-UU105', 'mount_type' => 'DIP', 'side' => 'TOP', 'quantity' => 1, 'unit_price' => 1.60],
                ['name' => '高频变压器', 'designators' => 'T1', 'footprint' => 'EE25 卧式', 'spec' => '12V/5A 65kHz 浸漆', 'mpn' => 'EE25-12V5A', 'manufacturer' => '本厂绕制', 'supplier' => '内部绕制', 'spn' => 'IN-HF-EE25', 'mount_type' => 'DIP', 'side' => 'TOP', 'quantity' => 1, 'unit_price' => 9.50],
                ['name' => '保险丝', 'designators' => 'F1', 'footprint' => 'THT 5x20', 'spec' => 'T3.15A 250V 慢断', 'mpn' => 'T3.15AL250V', 'manufacturer' => 'Littelfuse', 'supplier' => '华强电子', 'spn' => 'SP-F-315', 'mount_type' => 'DIP', 'side' => 'TOP', 'quantity' => 1, 'unit_price' => 0.60],
                ['name' => '指示灯 LED', 'designators' => 'LED1', 'footprint' => '3mm 红', 'spec' => '红色 20mA 2.0V', 'mpn' => 'L-53HD', 'manufacturer' => 'Kingbright', 'supplier' => '立创商城', 'spn' => 'C2895529', 'mount_type' => 'DIP', 'side' => 'TOP', 'quantity' => 1, 'unit_price' => 0.18],
                ['name' => 'AC 输入端子', 'designators' => 'J1', 'footprint' => 'THT 5.08mm 2P', 'spec' => '300V 10A 直脚', 'mpn' => 'KF128-2P', 'manufacturer' => 'KF 康发', 'supplier' => '赛格电子', 'spn' => 'SP-J-KF128', 'mount_type' => 'DIP', 'side' => 'TOP', 'quantity' => 1, 'unit_price' => 0.70],
                ['name' => 'DC 输出线', 'designators' => 'J2', 'footprint' => '5.5x2.1 线长 1m', 'spec' => '20AWG 12V/5A', 'mpn' => 'DC5521-1M', 'manufacturer' => '自定义线材', 'supplier' => '线材厂', 'spn' => 'SP-W-DC5521', 'mount_type' => 'HAND', 'side' => 'BOTTOM', 'quantity' => 1, 'unit_price' => 2.20],
                ['name' => '主控 PCB', 'designators' => 'PCB1', 'footprint' => '100x60mm 2 层', 'spec' => 'FR-4 1.6mm 1oz 绿油', 'mpn' => 'PCB-PSU120-V1.2', 'manufacturer' => '嘉立创', 'supplier' => '嘉立创', 'spn' => 'JLCPCB-PSU120', 'mount_type' => 'ASSEMBLY', 'side' => 'TOP', 'quantity' => 1, 'unit_price' => 6.80],
            ],

            'plastic' => [
                ['name' => '上壳', 'spec' => '黑色磨砂，壁厚 2.0mm', 'drawing_no' => 'PL-PSU120-01', 'revision' => 'B', 'material' => 'PC+ABS', 'color' => '黑色', 'surface' => '晒纹', 'mold_no' => 'M-PSU120-01', 'cavity' => 2, 'weight' => 42.5, 'dimensions' => '96x58x32mm', 'tolerance' => '±0.15mm', 'quantity' => 1, 'unit_price' => 3.20],
                ['name' => '下壳', 'spec' => '黑色磨砂，含 4 个卡扣位', 'drawing_no' => 'PL-PSU120-02', 'revision' => 'B', 'material' => 'PC+ABS', 'color' => '黑色', 'surface' => '晒纹', 'mold_no' => 'M-PSU120-02', 'cavity' => 2, 'weight' => 38.6, 'dimensions' => '96x58x32mm', 'tolerance' => '±0.15mm', 'quantity' => 1, 'unit_price' => 3.00],
                ['name' => '电源按键', 'spec' => '白色高光，行程 1.2mm', 'drawing_no' => 'PL-PSU120-03', 'revision' => 'A', 'material' => 'ABS', 'color' => '白色', 'surface' => '高光', 'mold_no' => 'M-PSU120-03', 'cavity' => 4, 'weight' => 0.8, 'dimensions' => '12x8x5mm', 'tolerance' => '±0.05mm', 'quantity' => 1, 'unit_price' => 0.15],
                ['name' => '导光柱', 'spec' => '透明，透光率 ≥90%', 'drawing_no' => 'PL-PSU120-04', 'revision' => 'A', 'material' => 'PMMA', 'color' => '透明', 'surface' => '高光', 'mold_no' => 'M-PSU120-04', 'cavity' => 4, 'weight' => 0.6, 'dimensions' => '6x4x8mm', 'tolerance' => '±0.05mm', 'quantity' => 1, 'unit_price' => 0.12],
                ['name' => '脚垫', 'spec' => '灰色，背胶', 'drawing_no' => 'PL-PSU120-05', 'revision' => 'A', 'material' => 'TPU', 'color' => '灰色', 'surface' => '无', 'mold_no' => 'M-PSU120-05', 'cavity' => 8, 'weight' => 0.35, 'dimensions' => 'D10x2mm', 'tolerance' => '±0.10mm', 'quantity' => 4, 'unit_price' => 0.05],
                ['name' => '卡扣', 'spec' => '本色，弹臂 4mm', 'drawing_no' => 'PL-PSU120-06', 'revision' => 'A', 'material' => 'POM', 'color' => '本色', 'surface' => '无', 'mold_no' => 'M-PSU120-06', 'cavity' => 8, 'weight' => 0.4, 'dimensions' => '8x4x3mm', 'tolerance' => '±0.05mm', 'quantity' => 2, 'unit_price' => 0.06],
            ],

            'hardware' => [
                ['name' => '铝散热片', 'spec' => '齿间距 3mm，导热面 Ra1.6', 'drawing_no' => 'HW-PSU120-01', 'revision' => 'A', 'material' => 'AL6063', 'thickness' => 1.5, 'surface' => '阳极氧化', 'process' => 'CNC', 'dimensions' => '40x30x12mm', 'weight' => 18.2, 'tolerance' => '±0.10mm', 'quantity' => 1, 'unit_price' => 1.90],
                ['name' => '散热片压条', 'spec' => '弹压式，双折边', 'drawing_no' => 'HW-PSU120-02', 'revision' => 'A', 'material' => 'SPCC', 'thickness' => 1.0, 'surface' => '镀锌', 'process' => '冲压', 'dimensions' => '38x8x1mm', 'weight' => 2.4, 'tolerance' => '±0.05mm', 'quantity' => 1, 'unit_price' => 0.25],
                ['name' => '机牙螺丝', 'spec' => 'M3x8 十字盘头', 'drawing_no' => 'HW-PSU120-03', 'revision' => 'A', 'material' => 'SUS304', 'thickness' => null, 'surface' => '钝化', 'process' => '车削', 'dimensions' => 'M3x8', 'weight' => 0.9, 'tolerance' => '±0.03mm', 'quantity' => 4, 'unit_price' => 0.03],
                ['name' => '六角螺母', 'spec' => 'M3 对边 5.5', 'drawing_no' => 'HW-PSU120-04', 'revision' => 'A', 'material' => 'SUS304', 'thickness' => null, 'surface' => '钝化', 'process' => '车削', 'dimensions' => 'M3', 'weight' => 0.5, 'tolerance' => '±0.03mm', 'quantity' => 4, 'unit_price' => 0.02],
                ['name' => '接地弹片', 'spec' => '接触压力 ≥1.5N', 'drawing_no' => 'HW-PSU120-05', 'revision' => 'A', 'material' => 'SUS301', 'thickness' => 0.2, 'surface' => '镀镍', 'process' => '冲压', 'dimensions' => '15x8x0.2mm', 'weight' => 0.3, 'tolerance' => '±0.02mm', 'quantity' => 1, 'unit_price' => 0.08],
            ],

            'assembly' => [
                ['name' => '主控 PCBA', 'model' => 'PSU120-MB-V1.2', 'composition' => 'PCB + 18 项电子料，SMT 贴片 + DIP 插件混装', 'quantity' => 1, 'unit_price' => 28.50],
                ['name' => '变压器组件', 'model' => 'EE25-12V5A', 'composition' => '骨架 + 磁芯 + 漆包线，含浸漆与耐压测试', 'quantity' => 1, 'unit_price' => 11.20],
                ['name' => '输出线束', 'model' => 'DC5521-1M', 'composition' => 'DC 头 + 20AWG 线 + 磁环 + 热缩管', 'quantity' => 1, 'unit_price' => 3.40],
                ['name' => '风扇组件', 'model' => 'FAN4010-12V', 'composition' => '40x40x10 风扇 + 2P 线束 + 减震垫', 'quantity' => 1, 'unit_price' => 5.60],
            ],

            'auxiliary' => [
                ['name' => '无铅锡膏', 'spec' => 'SAC305 500g/瓶，Type 4 粉', 'brand' => '千住 Senju', 'quantity' => 6, 'unit' => 'g', 'unit_price' => 0.45],
                ['name' => '免清洗助焊剂', 'spec' => '100ml/瓶，固含量 3.5%', 'brand' => 'AMTECH', 'quantity' => 2, 'unit' => 'ml', 'unit_price' => 0.06],
                ['name' => '导热硅脂', 'spec' => '1.5W/m·K 灰色', 'brand' => '信越 Shin-Etsu', 'quantity' => 0.5, 'unit' => 'g', 'unit_price' => 0.90],
                ['name' => '硅胶固定胶', 'spec' => '704 白色 45g/支', 'brand' => '回天', 'quantity' => 0.3, 'unit' => 'g', 'unit_price' => 0.05],
                ['name' => '尼龙扎带', 'spec' => '2.5x100mm 白色', 'brand' => 'KSS', 'quantity' => 2, 'unit' => 'pcs', 'unit_price' => 0.01],
            ],

            'packaging' => [
                ['name' => '彩盒', 'spec' => '120x70x45mm 350g 铜版纸，覆哑膜', 'material' => '彩盒', 'print_content' => '产品名 / 型号 / 输入输出规格 / 条码 / 认证标识', 'quantity' => 1, 'unit_price' => 1.60],
                ['name' => '珍珠棉内衬', 'spec' => '110x60x35mm 25kg/m³', 'material' => '珍珠棉', 'print_content' => '无', 'quantity' => 1, 'unit_price' => 0.45],
                ['name' => 'PE 袋', 'spec' => '150x220mm 0.05mm，带透气孔', 'material' => 'PE袋', 'print_content' => '无', 'quantity' => 1, 'unit_price' => 0.05],
                ['name' => '说明书', 'spec' => 'A5 双面彩印 4 页', 'material' => '其他', 'print_content' => '中英文安装与安全说明', 'quantity' => 1, 'unit_price' => 0.18],
                ['name' => '保修卡', 'spec' => 'A6 单面 250g 白卡', 'material' => '其他', 'print_content' => '一年保修条款 / 序列号栏', 'quantity' => 1, 'unit_price' => 0.06],
                ['name' => '外箱', 'spec' => '400x300x250mm 五层瓦楞，装箱 20 台', 'material' => '瓦楞纸箱', 'print_content' => '唛头 / 装箱数 / 毛重 / 产地', 'quantity' => 0.05, 'unit_price' => 3.80],
            ],
        ];
    }
}
