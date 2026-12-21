<?php

/*
|--------------------------------------------------------------------------
| 导入时按名称 / 规格自动归类
|--------------------------------------------------------------------------
| PCB 软件导出的 BOM 只有 Comment、Description、Footprint，没有本厂物料分类，
| 直接导入会把所有器件塞进该大类的第一个小类（例如电子料全进「贴片电阻」）。
|
| 这里按「名称 + 规格 + 封装 + MPN」的关键词做一次归类，命中第一条规则就用
| 对应分类；都不命中才退回大类默认小类。
|
| 规则自上而下匹配，越具体的放越前面（保险电阻要排在电阻前，安规电容要排在
| 电容前）。patterns 里写的是不分大小写的正则片段。
*/

return [

    'electronic' => [
        ['path' => 'EL/09/04', 'patterns' => ['保险电阻', '熔断电阻']],
        ['path' => 'EL/09/03', 'patterns' => ['保险丝', '\bfuse\b', 'fuse\\d']],
        ['path' => 'EL/02/06', 'patterns' => ['安规', '\bX2\b', '\bY1\b', '\bY2\b', '\bX1\b']],
        ['path' => 'EL/02/04', 'patterns' => ['钽电容', 'tantalum', '\b[0-9.]+uF\s*[0-9.]+V\s*钽']],
        ['path' => 'EL/02/05', 'patterns' => ['电解', 'electrolytic']],
        ['path' => 'EL/02/03', 'patterns' => ['薄膜电容', 'film cap', 'metallized film']],
        ['path' => 'EL/02/02', 'patterns' => ['瓷片', '陶瓷电容']],
        ['path' => 'EL/02/01', 'patterns' => ['MLCC', '贴片电容', '瓷介', '[0-9.]+\\s*(pF|nF|uF|μF)\\b']],
        ['path' => 'EL/04/05', 'patterns' => ['\\bLED\\b', '发光二极管', 'light emitting']],
        ['path' => 'EL/04/02', 'patterns' => ['肖特基', 'schottky']],
        ['path' => 'EL/04/04', 'patterns' => ['\\bTVS\\b', '瞬态抑制', 'transient voltage']],
        ['path' => 'EL/04/03', 'patterns' => ['稳压二极管', 'zener']],
        ['path' => 'EL/04/01', 'patterns' => ['整流桥', '整流二极管', 'bridge rectifier']],
        ['path' => 'EL/05/04', 'patterns' => ['\\bIGBT\\b']],
        ['path' => 'EL/05/02', 'patterns' => ['MOSFET', 'N-MOS', 'N沟道', '场效应']],
        ['path' => 'EL/05/01', 'patterns' => ['三极管', '晶体管', 'transistor']],
        ['path' => 'EL/06/02', 'patterns' => ['\\bMCU\\b', '单片机', 'STM32', 'ESP32', 'Cortex-?M']],
        ['path' => 'EL/06/01', 'patterns' => ['\\bIC\\b', '芯片', '稳压', '\\bLDO\\b', '\\bPWM\\b', 'DC-?DC', '降压', '升压', '转换器', 'regulator', '驱动', '光耦', '运放', 'op-?amp']],
        ['path' => 'EL/03/02', 'patterns' => ['共模']],
        ['path' => 'EL/03/03', 'patterns' => ['磁珠', 'ferrite bead']],
        ['path' => 'EL/03/01', 'patterns' => ['电感', 'inductor', '变压器', 'transformer']],
        ['path' => 'EL/07/01', 'patterns' => ['晶振', 'crystal', 'oscillator']],
        ['path' => 'EL/08/02', 'patterns' => ['Type-?C']],
        ['path' => 'EL/08/01', 'patterns' => ['\\bUSB\\b']],
        ['path' => 'EL/08/05', 'patterns' => ['DC\\s*座', 'DC jack', 'power jack']],
        ['path' => 'EL/08/04', 'patterns' => ['\\bFPC\\b', '\\bFFC\\b']],
        ['path' => 'EL/08/03', 'patterns' => ['排针', '排母', 'header', '端子', '连接器', 'connector', '插座']],
        ['path' => 'EL/09/01', 'patterns' => ['轻触开关', '拨动开关', '开关', 'switch']],
        ['path' => 'EL/10/02', 'patterns' => ['\\bPCB\\b', '线路板', 'FR-?4', '覆铜板']],
        ['path' => 'EL/11/02', 'patterns' => ['电源线', 'DC\\s*线', '线材', 'AWG', '\\bcable\\b']],
        ['path' => 'EL/01/04', 'patterns' => ['热敏', '\\bNTC\\b', '\\bPTC\\b']],
        ['path' => 'EL/01/03', 'patterns' => ['排阻']],
        ['path' => 'EL/01/02', 'patterns' => ['插件电阻', '直插电阻']],
        ['path' => 'EL/01/01', 'patterns' => ['电阻', 'resistor', 'Ω', 'ohm']],
    ],

    'hardware' => [
        ['path' => 'HW/03/03', 'patterns' => ['螺母', 'nut']],
        ['path' => 'HW/05/02', 'patterns' => ['接地弹片', '弹片', '弹弓']],
        ['path' => 'HW/03/02', 'patterns' => ['自攻螺丝', '自攻']],
        ['path' => 'HW/03/01', 'patterns' => ['螺丝', '螺钉', 'screw', '螺栓']],
        ['path' => 'HW/02/01', 'patterns' => ['散热器', '铝挤', 'heatsink', 'heat sink']],
        ['path' => 'HW/02/02', 'patterns' => ['散热片']],
        ['path' => 'HW/02/03', 'patterns' => ['导热垫', '导热硅胶垫']],
        ['path' => 'HW/04/01', 'patterns' => ['铜柱']],
        ['path' => 'HW/04/02', 'patterns' => ['支柱', '隔离柱']],
    ],

];
