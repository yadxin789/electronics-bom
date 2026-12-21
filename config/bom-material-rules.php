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
        ['path' => 'HW/02/02', 'patterns' => ['散热片', '散热板']],
        ['path' => 'HW/02/03', 'patterns' => ['导热垫', '导热硅胶垫', '硅胶垫', 'thermal pad', 'gap pad']],
        ['path' => 'HW/04/01', 'patterns' => ['铜柱']],
        ['path' => 'HW/04/02', 'patterns' => ['支柱', '隔离柱', '六角柱', 'standoff']],
        ['path' => 'HW/01/01', 'patterns' => ['后板', '背板', 'rear panel', 'back panel']],
        ['path' => 'HW/01/02', 'patterns' => ['底盖', '底板', '金属底', 'bottom plate']],
        ['path' => 'HW/01/03', 'patterns' => ['顶盖', '上盖板', '金属上盖', 'top plate']],
        ['path' => 'HW/06', 'patterns' => ['金属装饰', '铝装饰', '不锈钢装饰', 'decorative metal']],
        ['path' => 'HW/05/01', 'patterns' => ['弹簧', 'spring']],
    ],

    /*
    | 塑胶件：结构设计软件的「描述」通常写成「上壳 黑色磨砂 含 4 个卡扣位」，
    | 名称列常常没有，所以规则要落在描述里的部位词上。越具体的放越前。
    */
    'plastic' => [
        ['path' => 'PL/02/03', 'patterns' => ['电池盖', '电池门', 'battery (cover|door|lid)']],
        ['path' => 'PL/02/02', 'patterns' => ['底壳', '下壳', '底座', '下盖', 'bottom (housing|cover|case)', 'lower (housing|cover|case)']],
        ['path' => 'PL/02/01', 'patterns' => ['后盖', '背盖', '后壳', 'rear (cover|housing|case)', 'back (cover|housing|case)']],
        ['path' => 'PL/01/02', 'patterns' => ['前盖', '前壳', '前罩', 'front (cover|bezel|housing)']],
        ['path' => 'PL/01/03', 'patterns' => ['中框', '中壳', '中盖', 'middle frame', 'mid ?frame', 'midframe']],
        ['path' => 'PL/01/01', 'patterns' => ['面壳', '上壳', '主壳', '外壳', '壳体', '面盖', 'upper (housing|cover|case)', 'top (housing|cover|case)', 'housing', 'enclosure']],
        ['path' => 'PL/03/01', 'patterns' => ['电源键', '电源按键', '开关按键', 'power (button|key)']],
        ['path' => 'PL/03/03', 'patterns' => ['侧键', '音量键', 'side (key|button)', 'volume (key|button)']],
        ['path' => 'PL/03/02', 'patterns' => ['组合键', '按键', '按钮', '键盘', 'keypad', 'button']],
        ['path' => 'PL/05/02', 'patterns' => ['导光板', '导光柱', '导光件', 'light ?guide', 'lightguide']],
        ['path' => 'PL/05/03', 'patterns' => ['灯罩', '指示灯罩', 'lamp cover', 'light cover']],
        ['path' => 'PL/05/01', 'patterns' => ['镜片', '透镜', '视窗', 'lens', 'window']],
        ['path' => 'PL/04/01', 'patterns' => ['机芯架', '骨架', '主体架', 'chassis', 'main frame']],
        ['path' => 'PL/04/02', 'patterns' => ['PCB 支架', 'PCB支架', '板支架', '板托', 'pcb (support|bracket|holder)', 'board support']],
        ['path' => 'PL/04/04', 'patterns' => ['卡扣', '卡勾', '卡钩', '卡子', '卡爪', 'snap ?fit', '\\bclip\\b']],
        ['path' => 'PL/04/03', 'patterns' => ['胶柱', '塑胶柱', '热熔柱', '\\bboss\\b']],
        ['path' => 'PL/06/02', 'patterns' => ['装饰圈', '装饰环', '装饰件', '装饰盖', 'decorative (ring|trim)', 'trim ring']],
        ['path' => 'PL/06/04', 'patterns' => ['脚垫', '垫脚', '机脚', '胶垫', '防滑垫', 'foot ?pad', 'rubber foot']],
        ['path' => 'PL/06/03', 'patterns' => ['胶塞', '塞子', '堵头', '\\bplug\\b', 'grommet']],
        ['path' => 'PL/06/01', 'patterns' => ['热缩管', '热缩', 'heat ?shrink']],
    ],

    /*
    | 部件料：PCBA、电源模组、线束、半成品/整机。
    */
    'assembly' => [
        ['path' => 'AS/02/02', 'patterns' => ['充电模块', '充电板', 'charging module']],
        ['path' => 'AS/02/01', 'patterns' => ['适配器', '电源适配', 'adapter']],
        ['path' => 'AS/01/03', 'patterns' => ['控制板', '控制模块', 'control board']],
        ['path' => 'AS/01/02', 'patterns' => ['副板', '小板', '子板', 'sub ?board', 'daughter ?board']],
        ['path' => 'AS/01/01', 'patterns' => ['主板', 'PCBA', 'main ?board', 'mother ?board']],
        ['path' => 'AS/03/02', 'patterns' => ['外接线束', '外部线束', '外接排线', 'external (cable|harness)']],
        ['path' => 'AS/03/01', 'patterns' => ['线束', '排线', '连接线', 'harness', 'wire assembly']],
        ['path' => 'AS/04/01', 'patterns' => ['半成品', '组件', '风扇', 'semi-?finished']],
        ['path' => 'AS/04/02', 'patterns' => ['整机', '成品机', 'finished (unit|product)']],
    ],

    /*
    | 辅料：锡膏焊料、胶粘剂、清洁防护、粘贴缓冲、扎带线扣。
    */
    'auxiliary' => [
        ['path' => 'AX/01/01', 'patterns' => ['锡膏', 'solder paste']],
        ['path' => 'AX/01/02', 'patterns' => ['锡线', '焊锡丝', '锡丝', 'solder wire']],
        ['path' => 'AX/01/03', 'patterns' => ['助焊剂', '松香', 'flux']],
        ['path' => 'AX/02/01', 'patterns' => ['UV ?胶', '紫外胶', 'uv glue']],
        ['path' => 'AX/02/02', 'patterns' => ['硅胶', '导热硅脂', '硅脂', 'silicone']],
        ['path' => 'AX/02/03', 'patterns' => ['快干胶', '502', '瞬干胶', 'super glue']],
        ['path' => 'AX/03/01', 'patterns' => ['酒精', '乙醇', 'alcohol']],
        ['path' => 'AX/03/02', 'patterns' => ['清洗剂', '洗板水', '清洁剂', 'cleaner']],
        ['path' => 'AX/03/03', 'patterns' => ['无尘布', '无尘纸', 'wiper']],
        ['path' => 'AX/04/01', 'patterns' => ['双面胶', '胶带', 'tape']],
        ['path' => 'AX/04/02', 'patterns' => ['泡棉', '海绵', 'foam']],
        ['path' => 'AX/04/03', 'patterns' => ['保护膜', 'protective film']],
        ['path' => 'AX/05/01', 'patterns' => ['扎带', '尼龙扎带', 'cable tie', 'zip tie']],
        ['path' => 'AX/05/02', 'patterns' => ['线扣', '固线夹', 'cable clip']],
    ],

    /*
    | 包装料。
    */
    'packaging' => [
        ['path' => 'PK/06/03', 'patterns' => ['防静电袋', '静电袋', 'antistatic bag']],
        ['path' => 'PK/06/02', 'patterns' => ['气泡袋', '气泡膜', 'bubble bag']],
        ['path' => 'PK/06/01', 'patterns' => ['PE ?袋', '胶袋', '塑料袋', 'poly bag', 'pe bag']],
        ['path' => 'PK/01/02', 'patterns' => ['内盒', '内包装盒', 'inner box']],
        ['path' => 'PK/01/01', 'patterns' => ['彩盒', '彩箱', 'color box', 'gift box']],
        ['path' => 'PK/02/01', 'patterns' => ['说明书', 'manual', 'user guide']],
        ['path' => 'PK/02/02', 'patterns' => ['保修卡', 'warranty card']],
        ['path' => 'PK/02/03', 'patterns' => ['合格证', '质检卡', 'certificate']],
        ['path' => 'PK/03/01', 'patterns' => ['铭牌', 'nameplate', 'rating label']],
        ['path' => 'PK/03/03', 'patterns' => ['警示贴', '警告贴', 'warning label']],
        ['path' => 'PK/03/02', 'patterns' => ['条码贴', '条码', 'barcode', 'sn 贴']],
        ['path' => 'PK/04/02', 'patterns' => ['EVA', '珍珠棉', 'EPE']],
        ['path' => 'PK/04/03', 'patterns' => ['纸托', '纸卡', '内衬', 'paper tray']],
        ['path' => 'PK/04/01', 'patterns' => ['吸塑', '吸塑罩', 'blister']],
        ['path' => 'PK/05/02', 'patterns' => ['刀卡', '隔卡', 'partition']],
        ['path' => 'PK/05/03', 'patterns' => ['隔板', '分隔板', 'divider']],
        ['path' => 'PK/05/01', 'patterns' => ['外箱', '纸箱', 'carton', 'shipping box']],
    ],

];
