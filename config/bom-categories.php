<?php

/*
|--------------------------------------------------------------------------
| 产品 BOM 的六个子表
|--------------------------------------------------------------------------
| 实际生产里一个电子产品的 BOM 由六张独立表头的子表组成，用同一个产品编号
| （本包即项目号 project->code）关联：
|   电子料 / 塑胶料 / 五金料 / 部件料 / 辅料 / 包装料
|
| 字段定义说明：
|   key      列键；source=core 对应 bom_items 表列，source=attr 落到 attrs JSON
|   label    表头文字
|   type     text / number / int / select / textarea
|   source   core / attr / material / computed
|   editable 是否行内可编辑（material 来源默认只读，改物料主数据）
|   options  select 的选项（值 => 显示）
|   width    列宽（px）
|
| 电子料表头取主流 EDA 的并集（Altium / KiCad / OrCAD-Allegro / PADS /
| 立创EDA / Xpedition），字段全部允许为空：哪家软件出的 BOM 都能整列导进来，
| 对不上的格子留空；各家专属列另见 config/bom-eda-profiles.php。
| 其中封装(Footprint)与规格(Description)是两列，不合并。
*/
return [

    'electronic' => [
        'label' => '电子料',
        'short' => '电子',
        'major' => 'EL',
        'description' => 'PCB 贴装/插件物料；表头是多套 EDA 的并集，导入时按来源工具自动对列，空列允许',
        'import_profile' => 'auto',
        'import_family' => 'eda',
        'fields' => [
            ['key' => 'line_no', 'label' => '序号', 'type' => 'int', 'source' => 'core', 'editable' => false, 'width' => 56],
            ['key' => 'designator', 'label' => '位号', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 150],
            ['key' => 'part_number', 'label' => '内部料号', 'type' => 'text', 'source' => 'material', 'editable' => false, 'width' => 140],
            ['key' => 'value', 'label' => '名称/值 (Comment)', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 170],
            ['key' => 'footprint', 'label' => '封装 (Footprint)', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 150],
            ['key' => 'spec', 'label' => '规格 (Description)', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 200],
            ['key' => 'datasheet', 'label' => '数据手册 (Datasheet)', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 170],
            ['key' => 'device_type', 'label' => '器件类型 (Part Type)', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 130],
            ['key' => 'library_ref', 'label' => '库参考 (LibRef)', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 150],
            ['key' => 'sheet_name', 'label' => '原理图页 (Sheet)', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 130],
            ['key' => 'quantity', 'label' => '数量', 'type' => 'number', 'source' => 'core', 'editable' => true, 'width' => 80],
            ['key' => 'unit', 'label' => '单位', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 60],
            ['key' => 'mount_type', 'label' => '贴装方式', 'type' => 'select', 'source' => 'core', 'editable' => true, 'width' => 96, 'options' => [
                'SMT' => 'SMT 贴片',
                'DIP' => 'DIP 插件',
                'HAND' => '手焊',
                'ASSEMBLY' => '整机组装',
            ]],
            ['key' => 'side', 'label' => '装配面 (Layer)', 'type' => 'select', 'source' => 'core', 'editable' => true, 'width' => 90, 'options' => [
                'TOP' => 'Top 面',
                'BOTTOM' => 'Bottom 面',
            ]],
            ['key' => 'manufacturer', 'label' => '制造商', 'type' => 'text', 'source' => 'material', 'editable' => false, 'width' => 130],
            ['key' => 'mpn', 'label' => '制造商料号 (MPN)', 'type' => 'text', 'source' => 'material', 'editable' => true, 'width' => 170],
            ['key' => 'alt_mpn', 'label' => '第二料号 (MPN2)', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 150],
            ['key' => 'supplier', 'label' => '供应商', 'type' => 'text', 'source' => 'material', 'editable' => false, 'width' => 120],
            ['key' => 'spn', 'label' => '供应商料号', 'type' => 'text', 'source' => 'material', 'editable' => false, 'width' => 130],
            ['key' => 'supplier2', 'label' => '第二供应商', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 120],
            ['key' => 'spn2', 'label' => '第二供应商料号', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 130],
            ['key' => 'unit_price', 'label' => '单价', 'type' => 'number', 'source' => 'core', 'editable' => true, 'width' => 80],
            ['key' => 'source_tool', 'label' => '来源工具', 'type' => 'text', 'source' => 'core', 'editable' => false, 'width' => 110],
            ['key' => 'notes', 'label' => '备注', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 160],
        ],
    ],

    'plastic' => [
        'label' => '塑胶料',
        'short' => '塑胶',
        'major' => 'PL',
        'import_family' => 'cad',
        'description' => '塑胶结构件：材料、颜色、表面处理、模具与穴数、单重、尺寸、公差；表头是各家结构设计软件的并集',
        'fields' => [
            ['key' => 'line_no', 'label' => '序号', 'type' => 'int', 'source' => 'core', 'editable' => false, 'width' => 56],
            ['key' => 'part_number', 'label' => '物料编码', 'type' => 'text', 'source' => 'material', 'editable' => false, 'width' => 150],
            ['key' => 'name', 'label' => '名称', 'type' => 'text', 'source' => 'material', 'editable' => true, 'width' => 160],
            ['key' => 'spec', 'label' => '描述', 'type' => 'text', 'source' => 'attr', 'editable' => true, 'width' => 180],
            ['key' => 'drawing_no', 'label' => '图号', 'type' => 'text', 'source' => 'attr', 'editable' => true, 'width' => 120],
            ['key' => 'revision', 'label' => '版本', 'type' => 'text', 'source' => 'attr', 'editable' => true, 'width' => 70],
            ['key' => 'material', 'label' => '材料', 'type' => 'select', 'source' => 'attr', 'editable' => true, 'width' => 120, 'options' => [
                'ABS' => 'ABS', 'PC' => 'PC', 'PC+ABS' => 'PC+ABS', 'PP' => 'PP', 'POM' => 'POM',
                'PA66' => 'PA66', 'PMMA' => 'PMMA', 'TPU' => 'TPU', '其他' => '其他',
            ]],
            ['key' => 'color', 'label' => '颜色', 'type' => 'text', 'source' => 'attr', 'editable' => true, 'width' => 90],
            ['key' => 'surface', 'label' => '表面处理', 'type' => 'select', 'source' => 'attr', 'editable' => true, 'width' => 120, 'options' => [
                '晒纹' => '晒纹', '高光' => '高光', '喷油' => '喷油', '电镀' => '电镀', '丝印' => '丝印', '无' => '无',
            ]],
            ['key' => 'mold_no', 'label' => '模具号', 'type' => 'text', 'source' => 'attr', 'editable' => true, 'width' => 110],
            ['key' => 'cavity', 'label' => '穴数', 'type' => 'int', 'source' => 'attr', 'editable' => true, 'width' => 70],
            ['key' => 'weight', 'label' => '单重(g)', 'type' => 'number', 'source' => 'attr', 'editable' => true, 'width' => 90],
            ['key' => 'dimensions', 'label' => '外形尺寸', 'type' => 'text', 'source' => 'attr', 'editable' => true, 'width' => 150],
            ['key' => 'tolerance', 'label' => '公差', 'type' => 'text', 'source' => 'attr', 'editable' => true, 'width' => 110],
            ['key' => 'quantity', 'label' => '数量', 'type' => 'number', 'source' => 'core', 'editable' => true, 'width' => 80],
            ['key' => 'unit', 'label' => '单位', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 60],
            ['key' => 'supplier', 'label' => '供应商', 'type' => 'text', 'source' => 'material', 'editable' => false, 'width' => 130],
            ['key' => 'unit_price', 'label' => '单价', 'type' => 'number', 'source' => 'core', 'editable' => true, 'width' => 80],
            ['key' => 'notes', 'label' => '备注', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 160],
        ],
    ],

    'hardware' => [
        'label' => '五金料',
        'short' => '五金',
        'major' => 'HW',
        'import_family' => 'cad',
        'description' => '五金结构件：材质、料厚、表面处理、加工工艺、单重、尺寸、公差；表头是各家结构设计软件的并集',
        'fields' => [
            ['key' => 'line_no', 'label' => '序号', 'type' => 'int', 'source' => 'core', 'editable' => false, 'width' => 56],
            ['key' => 'part_number', 'label' => '物料编码', 'type' => 'text', 'source' => 'material', 'editable' => false, 'width' => 150],
            ['key' => 'name', 'label' => '名称', 'type' => 'text', 'source' => 'material', 'editable' => true, 'width' => 160],
            ['key' => 'spec', 'label' => '描述', 'type' => 'text', 'source' => 'attr', 'editable' => true, 'width' => 180],
            ['key' => 'drawing_no', 'label' => '图号', 'type' => 'text', 'source' => 'attr', 'editable' => true, 'width' => 120],
            ['key' => 'revision', 'label' => '版本', 'type' => 'text', 'source' => 'attr', 'editable' => true, 'width' => 70],
            ['key' => 'material', 'label' => '材质', 'type' => 'select', 'source' => 'attr', 'editable' => true, 'width' => 120, 'options' => [
                'SPCC' => 'SPCC 冷轧板', 'SECC' => 'SECC 电镀锌板', 'SUS304' => 'SUS304', 'SUS301' => 'SUS301',
                'AL5052' => 'AL5052', 'AL6063' => 'AL6063', 'H62' => 'H62 黄铜', '其他' => '其他',
            ]],
            ['key' => 'thickness', 'label' => '料厚(mm)', 'type' => 'number', 'source' => 'attr', 'editable' => true, 'width' => 90],
            ['key' => 'surface', 'label' => '表面处理', 'type' => 'select', 'source' => 'attr', 'editable' => true, 'width' => 120, 'options' => [
                '镀锌' => '镀锌', '镀镍' => '镀镍', '阳极氧化' => '阳极氧化', '喷粉' => '喷粉',
                '电泳' => '电泳', '钝化' => '钝化', '无' => '无',
            ]],
            ['key' => 'process', 'label' => '加工工艺', 'type' => 'select', 'source' => 'attr', 'editable' => true, 'width' => 110, 'options' => [
                '冲压' => '冲压', 'CNC' => 'CNC', '压铸' => '压铸', '折弯' => '折弯', '车削' => '车削', '其他' => '其他',
            ]],
            ['key' => 'dimensions', 'label' => '外形尺寸', 'type' => 'text', 'source' => 'attr', 'editable' => true, 'width' => 150],
            ['key' => 'weight', 'label' => '单重(g)', 'type' => 'number', 'source' => 'attr', 'editable' => true, 'width' => 90],
            ['key' => 'tolerance', 'label' => '公差', 'type' => 'text', 'source' => 'attr', 'editable' => true, 'width' => 110],
            ['key' => 'quantity', 'label' => '数量', 'type' => 'number', 'source' => 'core', 'editable' => true, 'width' => 80],
            ['key' => 'unit', 'label' => '单位', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 60],
            ['key' => 'supplier', 'label' => '供应商', 'type' => 'text', 'source' => 'material', 'editable' => false, 'width' => 130],
            ['key' => 'unit_price', 'label' => '单价', 'type' => 'number', 'source' => 'core', 'editable' => true, 'width' => 80],
            ['key' => 'notes', 'label' => '备注', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 160],
        ],
    ],

    'assembly' => [
        'label' => '部件料',
        'short' => '部件',
        'major' => 'AS',
        'description' => '半成品/组件：型号规格、组成说明（可关联子工程）、数量与供应商',
        'fields' => [
            ['key' => 'line_no', 'label' => '序号', 'type' => 'int', 'source' => 'core', 'editable' => false, 'width' => 56],
            ['key' => 'part_number', 'label' => '物料编码', 'type' => 'text', 'source' => 'material', 'editable' => false, 'width' => 150],
            ['key' => 'name', 'label' => '名称', 'type' => 'text', 'source' => 'material', 'editable' => true, 'width' => 160],
            ['key' => 'model', 'label' => '型号/规格', 'type' => 'text', 'source' => 'attr', 'editable' => true, 'width' => 170],
            ['key' => 'composition', 'label' => '组成说明', 'type' => 'text', 'source' => 'attr', 'editable' => true, 'width' => 200],
            ['key' => 'quantity', 'label' => '数量', 'type' => 'number', 'source' => 'core', 'editable' => true, 'width' => 80],
            ['key' => 'unit', 'label' => '单位', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 60],
            ['key' => 'supplier', 'label' => '供应商', 'type' => 'text', 'source' => 'material', 'editable' => false, 'width' => 130],
            ['key' => 'unit_price', 'label' => '单价', 'type' => 'number', 'source' => 'core', 'editable' => true, 'width' => 80],
            ['key' => 'notes', 'label' => '备注', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 160],
        ],
    ],

    'auxiliary' => [
        'label' => '辅料',
        'short' => '辅料',
        'major' => 'AX',
        'description' => '生产辅料：胶水、锡膏、助焊剂、清洁剂、扎带等，按用量与单位核算',
        'fields' => [
            ['key' => 'line_no', 'label' => '序号', 'type' => 'int', 'source' => 'core', 'editable' => false, 'width' => 56],
            ['key' => 'name', 'label' => '名称', 'type' => 'text', 'source' => 'material', 'editable' => true, 'width' => 170],
            ['key' => 'spec', 'label' => '规格型号', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 180],
            ['key' => 'brand', 'label' => '品牌', 'type' => 'text', 'source' => 'attr', 'editable' => true, 'width' => 110],
            ['key' => 'quantity', 'label' => '用量', 'type' => 'number', 'source' => 'core', 'editable' => true, 'width' => 80],
            ['key' => 'unit', 'label' => '单位', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 60],
            ['key' => 'supplier', 'label' => '供应商', 'type' => 'text', 'source' => 'material', 'editable' => false, 'width' => 130],
            ['key' => 'unit_price', 'label' => '单价', 'type' => 'number', 'source' => 'core', 'editable' => true, 'width' => 80],
            ['key' => 'notes', 'label' => '备注', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 160],
        ],
    ],

    'packaging' => [
        'label' => '包装料',
        'short' => '包装',
        'major' => 'PK',
        'description' => '包装材料：纸箱、珍珠棉、PE 袋、吸塑、标签，含印刷内容',
        'fields' => [
            ['key' => 'line_no', 'label' => '序号', 'type' => 'int', 'source' => 'core', 'editable' => false, 'width' => 56],
            ['key' => 'name', 'label' => '名称', 'type' => 'text', 'source' => 'material', 'editable' => true, 'width' => 170],
            ['key' => 'spec', 'label' => '规格/尺寸', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 180],
            ['key' => 'material', 'label' => '材质', 'type' => 'select', 'source' => 'attr', 'editable' => true, 'width' => 130, 'options' => [
                '瓦楞纸箱' => '瓦楞纸箱', '彩盒' => '彩盒', '珍珠棉' => '珍珠棉', 'PE袋' => 'PE袋',
                '吸塑' => '吸塑', '胶袋' => '胶袋', '标签' => '标签', '其他' => '其他',
            ]],
            ['key' => 'print_content', 'label' => '印刷内容', 'type' => 'text', 'source' => 'attr', 'editable' => true, 'width' => 180],
            ['key' => 'quantity', 'label' => '数量', 'type' => 'number', 'source' => 'core', 'editable' => true, 'width' => 80],
            ['key' => 'unit', 'label' => '单位', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 60],
            ['key' => 'supplier', 'label' => '供应商', 'type' => 'text', 'source' => 'material', 'editable' => false, 'width' => 130],
            ['key' => 'unit_price', 'label' => '单价', 'type' => 'number', 'source' => 'core', 'editable' => true, 'width' => 80],
            ['key' => 'notes', 'label' => '备注', 'type' => 'text', 'source' => 'core', 'editable' => true, 'width' => 160],
        ],
    ],

];
