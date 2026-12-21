<?php

/*
|--------------------------------------------------------------------------
| 主流 EDA / PCB 设计软件的 BOM 列名映射
|--------------------------------------------------------------------------
| 电子料子表的表头是各家 BOM 字段的并集（见 config/bom-categories.php），
| 这里定义"某家软件的某一列 → 统一字段"的对照，导入时据此自动对列。
|
| 结构：
|   label      工具名（界面展示）
|   signature  识别特征：规范化后的列名 => 权重；分最高且 >0 的工具即为来源
|   columns    统一字段 key => 该工具下可能出现的列名（不区分大小写/空格/下划线）
|
| 统一字段里没定义的列不会丢：导入时连同原值写进该行 attrs 的 extras。
*/
return [

    'altium' => [
        'label' => 'Altium Designer',
        'signature' => [
            'comment' => 3,
            'libraryreference' => 3,
            'libref' => 3,
            'footprintref' => 2,
            'designator' => 1,
            'manufacturerpartnumber' => 1,
        ],
        'columns' => [
            'designator' => ['designator', 'designators', 'refdes', 'reference', 'referencedesignator', '位号'],
            'value' => ['comment', 'value', 'commentvalue', 'val', '名称', '值', '名称值'],
            'footprint' => ['footprint', 'footprintref', 'pcbfootprint', '封装', 'pcb封装'],
            'spec' => ['description', 'desc', '规格', '描述'],
            'datasheet' => ['datasheet', 'datasheeturl', '数据手册'],
            'device_type' => ['parttype', 'device', '器件类型'],
            'library_ref' => ['libraryreference', 'libreference', 'libref', 'schlibreference', '库参考'],
            'sheet_name' => ['sheetname', 'sheet', 'documentnumber', '原理图页', '设计文件'],
            'quantity' => ['quantity', 'qty', '数量', '用量'],
            'part_number' => ['partnumber', 'internalpartnumber', 'internalpn', 'item', '料号', '内部料号', '物料编码'],
            'mpn' => ['manufacturerpartnumber', 'manufacturerpartnumber1', 'manufacturerpart', 'manufacturerpart1', 'manufacturerpn', 'mpn', 'mpn1', '制造商料号', '厂商料号'],
            'alt_mpn' => ['manufacturerpartnumber2', 'mpn2', '第二料号'],
            'manufacturer' => ['manufacturer', 'manufacturername', 'manufacturer1', '制造商', '厂商', '品牌'],
            'supplier' => ['supplier', 'suppliername', 'supplier1', '供应商'],
            'spn' => ['supplierpartnumber', 'supplierpartnumber1', 'supplierpartno', 'supplierpartno1', 'supplierpn', 'supplierpn1', 'supplierpart', 'supplierpart1', '供应商料号', '供应商编号'],
            'supplier2' => ['supplier2', 'suppliername2', '第二供应商'],
            'spn2' => ['supplierpartnumber2', 'spn2', '第二供应商料号'],
            'mount_type' => ['assembly', 'mounttype', 'mount', '贴装方式', '装配'],
            'side' => ['layer', 'side', '装配面'],
            'unit_price' => ['unitprice', 'price', 'unitprice1', 'price1', 'supplierprice', 'supplierprice1', '单价'],
            'notes' => ['notes', 'note', '备注'],
        ],
    ],

    'kicad' => [
        'label' => 'KiCad',
        'signature' => [
            'sheetpath' => 4,
            'datasheet' => 2,
            'reference' => 1,
            'footprint' => 1,
            'qty' => 1,
        ],
        'columns' => [
            'designator' => ['reference', 'ref', 'reference(s)', '位号'],
            'value' => ['value', '值', '名称'],
            'footprint' => ['footprint', '封装'],
            'spec' => ['description', 'desc', '规格', '描述'],
            'datasheet' => ['datasheet', 'datasheeturl', '数据手册'],
            'device_type' => ['device', '器件类型'],
            'library_ref' => ['library', 'lib', '库参考'],
            'sheet_name' => ['sheetpath', 'sheetname', 'sheet', '原理图页'],
            'quantity' => ['qty', 'quantity', '数量'],
            'mpn' => ['mpn', 'manufacturerpartnumber', '制造商料号'],
            'manufacturer' => ['manufacturer', '制造商'],
            'notes' => ['notes', 'note', '备注'],
        ],
    ],

    'orcad' => [
        'label' => 'OrCAD / Allegro',
        'signature' => [
            'pcbfootprint' => 5,
            'partreference' => 4,
            'value' => 1,
        ],
        'columns' => [
            'designator' => ['reference', 'partreference', 'refdes', 'reference(s)', '位号'],
            'value' => ['value', '值', '名称'],
            'footprint' => ['pcbfootprint', 'footprint', '封装'],
            'spec' => ['description', 'desc', '规格', '描述'],
            'quantity' => ['quantity', 'qty', '数量'],
            'part_number' => ['partnumber', 'partnumber1', '料号', '内部料号'],
            'mpn' => ['manufacturerpn', 'manufacturerpartnumber', 'mpn', '制造商料号'],
            'manufacturer' => ['manufacturer', '制造商'],
            'supplier' => ['vendor', 'supplier', '供应商'],
            'spn' => ['vendorpartnumber', 'vendorpn', 'supplierpartnumber', '供应商料号'],
            'notes' => ['notes', 'note', '备注'],
        ],
    ],

    'pads' => [
        'label' => 'PADS',
        'signature' => [
            'pcbdecal' => 5,
            'parttype' => 3,
            'refdes' => 2,
        ],
        'columns' => [
            'designator' => ['refdes', 'referencedesignator', 'reference', '位号'],
            'value' => ['value', 'parttype', '值', '名称'],
            'footprint' => ['pcbdecal', 'decal', 'footprint', '封装'],
            'spec' => ['description', 'desc', '规格', '描述'],
            'quantity' => ['qty', 'quantity', '数量'],
            'part_number' => ['partnumber', '料号'],
            'mpn' => ['manufacturerpartnumber', 'mpn', '制造商料号'],
            'manufacturer' => ['manufacturer', '制造商'],
            'notes' => ['notes', 'note', '备注'],
        ],
    ],

    'easyeda' => [
        'label' => '立创EDA / EasyEDA',
        'signature' => [
            'lcscpart' => 4,
            'supplierpart' => 3,
            'device' => 2,
            'package' => 1,
        ],
        'columns' => [
            'designator' => ['designator', 'refdes', 'reference', '位号'],
            'value' => ['value', 'comment', '值', '名称'],
            'footprint' => ['package', 'footprint', '封装'],
            'spec' => ['description', 'desc', '规格', '描述'],
            'device_type' => ['device', '器件类型'],
            'quantity' => ['quantity', 'qty', '数量'],
            'mpn' => ['manufacturerpart', 'manufacturerpartnumber', 'mpn', '制造商料号'],
            'manufacturer' => ['manufacturer', '制造商'],
            'supplier' => ['supplier', '供应商'],
            'spn' => ['supplierpart', 'supplierpartnumber', 'lcscpart', 'lcscpartnumber', '供应商料号'],
            'notes' => ['notes', 'note', '备注'],
        ],
    ],

    'xpedition' => [
        'label' => 'Mentor / Xpedition',
        'signature' => [
            'cellname' => 5,
            'partnumber' => 2,
            'refdes' => 1,
        ],
        'columns' => [
            'designator' => ['refdes', 'referencedesignator', '位号'],
            'value' => ['value', 'parttype', '值', '名称'],
            'footprint' => ['cellname', 'cell', 'footprint', '封装'],
            'spec' => ['description', 'desc', '规格', '描述'],
            'quantity' => ['qty', 'quantity', '数量'],
            'part_number' => ['partnumber', '料号', '内部料号'],
            'mpn' => ['manufacturerpartnumber', 'mpn', '制造商料号'],
            'manufacturer' => ['manufacturer', '制造商'],
            'notes' => ['notes', 'note', '备注'],
        ],
    ],

    /**
     * 兜底：只按最常见的中英文列名对齐，识别不出工具时用它。
     */
    'generic' => [
        'label' => '通用 / 未识别',
        'signature' => [],
        'columns' => [
            'designator' => ['designator', 'designators', 'refdes', 'reference', 'partreference', '位号'],
            'value' => ['value', 'comment', 'parttype', '值', '名称', '名称值'],
            'footprint' => ['footprint', 'pcbfootprint', 'pcbdecal', 'package', 'cellname', '封装'],
            'spec' => ['description', 'spec', '规格', '描述'],
            'datasheet' => ['datasheet', '数据手册'],
            'device_type' => ['device', 'parttype', '器件类型'],
            'library_ref' => ['libraryreference', 'libreference', 'libref', '库参考'],
            'sheet_name' => ['sheetname', 'sheet', 'sheetpath', '原理图页'],
            'quantity' => ['quantity', 'qty', '数量', '用量'],
            'part_number' => ['partnumber', 'internalpartnumber', '料号', '内部料号'],
            'mpn' => ['manufacturerpartnumber', 'mpn', 'manufacturerpn', '制造商料号'],
            'alt_mpn' => ['manufacturerpartnumber2', 'mpn2'],
            'manufacturer' => ['manufacturer', 'manufacturername', '制造商', '厂商', '品牌'],
            'supplier' => ['supplier', 'vendor', '供应商'],
            'spn' => ['supplierpartnumber', 'supplierpart', 'lcscpart', 'vendorpartnumber', '供应商料号'],
            'mount_type' => ['assembly', 'mounttype', '贴装方式'],
            'side' => ['layer', 'side', '装配面'],
            'unit_price' => ['unitprice', 'price', '单价'],
            'notes' => ['notes', 'note', '备注'],
        ],
    ],
];


