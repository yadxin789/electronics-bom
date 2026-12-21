<?php

/*
|--------------------------------------------------------------------------
| 主流结构设计软件的 BOM 列名映射（塑胶料 / 五金料）
|--------------------------------------------------------------------------
| 与 config/bom-eda-profiles.php 同构：塑胶、五金子表的表头同样是各家结构
| 设计软件导出的并集，导入时先按 signature 猜来源，再按 columns 对列。
|
| 结构：
|   label      工具名（界面展示）
|   signature  识别特征：规范化后的列名 => 权重；分最高且 >0 的工具即为来源
|   columns    统一字段 key => 该工具下可能出现的列名（不区分大小写/空格/下划线）
|
| 统一字段取自六类子表配置里塑胶/五金实际存在的列；对不上的列不丢，
| 导入时连同原值写进该行 attrs 的 extras。
*/
return [

    'solidworks' => [
        'label' => 'SolidWorks',
        'signature' => [
            'itemnumber' => 3,
            'itemno' => 3,
            'mass' => 1,
            'partnumber' => 1,
            'description' => 1,
        ],
        'columns' => [
            'line_no' => ['itemnumber', 'itemno', 'no', '序号', '项次'],
            'part_number' => ['partnumber', 'partno', '零件号', '零件编号', '物料编码', '物料编号'],
            'name' => ['partname', 'name', '零部件名称', '名称', '品名'],
            'spec' => ['description', 'desc', '说明', '描述', '规格'],
            'drawing_no' => ['drawingnumber', 'drawingno', 'dwgno', '图号', '图纸号'],
            'revision' => ['revision', 'rev', 'version', '版本', '版次'],
            'material' => ['material', 'mat', '材质', '材料', '材料牌号'],
            'surface' => ['finish', 'surfacefinish', '表面处理', '表面处理方式'],
            'thickness' => ['thickness', 'sheetthickness', '料厚', '板厚', '厚度'],
            'weight' => ['mass', 'weight', 'unitweight', '质量', '重量', '单重'],
            'dimensions' => ['boundingbox', 'size', 'dimensions', '外形尺寸', '尺寸'],
            'tolerance' => ['tolerance', 'tol', '公差'],
            'quantity' => ['qty', 'quantity', '数量', '用量'],
            'unit' => ['unit', '单位'],
            'supplier' => ['vendor', 'supplier', '供应商', '厂商'],
            'unit_price' => ['unitprice', 'price', '单价'],
            'notes' => ['notes', 'note', 'remark', '备注'],
        ],
    ],

    'creo' => [
        'label' => 'PTC Creo / Pro-E',
        'signature' => [
            'itemno' => 3,
            'level' => 2,
            'partnumber' => 1,
            'qty' => 1,
        ],
        'columns' => [
            'line_no' => ['itemno', 'itemnumber', 'no', '序号'],
            'part_number' => ['partnumber', 'partno', 'pl_number', '零件号', '物料编码'],
            'name' => ['partname', 'name', '名称', '零件名称'],
            'spec' => ['description', 'desc', '说明', '描述'],
            'drawing_no' => ['drawingnumber', 'drawingno', '图号'],
            'revision' => ['revision', 'rev', '版本', '版次'],
            'material' => ['material', '材料', '材质'],
            'surface' => ['finish', 'surfacefinish', '表面处理'],
            'thickness' => ['thickness', '料厚', '板厚'],
            'weight' => ['mass', 'weight', '重量', '单重'],
            'dimensions' => ['size', 'dimensions', '外形尺寸', '尺寸'],
            'tolerance' => ['tolerance', 'tol', '公差'],
            'quantity' => ['qty', 'quantity', '数量', '用量'],
            'unit' => ['unit', '单位'],
            'supplier' => ['vendor', 'supplier', '供应商'],
            'unit_price' => ['unitprice', 'price', '单价'],
            'notes' => ['notes', 'note', '备注'],
        ],
    ],

    'nx' => [
        'label' => 'Siemens NX',
        'signature' => [
            '零件号' => 2,
            '序号' => 1,
            '材料' => 2,
            '质量' => 1,
        ],
        'columns' => [
            'line_no' => ['序号', '项次', 'no', 'itemno'],
            'part_number' => ['零件号', '零件编号', 'partnumber', 'partno'],
            'name' => ['名称', '零件名称', 'name'],
            'spec' => ['说明', '描述', 'description'],
            'drawing_no' => ['图号', '图纸号', 'drawingnumber'],
            'revision' => ['版本', '版次', 'revision', 'rev'],
            'material' => ['材料', '材质', '材料牌号', 'material'],
            'surface' => ['表面处理', '表面处理方式', 'finish'],
            'thickness' => ['料厚', '板厚', '厚度', 'thickness'],
            'weight' => ['质量', '重量', '单重', 'mass', 'weight'],
            'dimensions' => ['外形尺寸', '尺寸', 'size', 'dimensions'],
            'tolerance' => ['公差', 'tolerance'],
            'quantity' => ['数量', '用量', 'quantity', 'qty'],
            'unit' => ['单位', 'unit'],
            'supplier' => ['供应商', '厂商', 'supplier', 'vendor'],
            'unit_price' => ['单价', 'unitprice', 'price'],
            'notes' => ['备注', 'notes', 'remark'],
        ],
    ],

    'inventor' => [
        'label' => 'Autodesk Inventor',
        'signature' => [
            'stocknumber' => 3,
            'item' => 1,
            'partnumber' => 1,
            'mass' => 1,
        ],
        'columns' => [
            'line_no' => ['item', 'itemnumber', 'no', '序号'],
            'part_number' => ['partnumber', 'partno', 'stocknumber', '零件号', '物料编码'],
            'name' => ['partname', 'name', '名称'],
            'spec' => ['description', 'desc', '说明', '描述'],
            'drawing_no' => ['drawingnumber', 'drawingno', '图号'],
            'revision' => ['revision', 'rev', '版本', '版次'],
            'material' => ['material', '材料', '材质'],
            'surface' => ['finish', 'surfacefinish', '表面处理'],
            'thickness' => ['thickness', '料厚', '板厚'],
            'weight' => ['mass', 'weight', '重量', '单重'],
            'dimensions' => ['size', 'dimensions', '外形尺寸', '尺寸'],
            'tolerance' => ['tolerance', 'tol', '公差'],
            'quantity' => ['qty', 'quantity', '数量'],
            'unit' => ['unit', '单位'],
            'supplier' => ['vendor', 'supplier', '供应商'],
            'unit_price' => ['unitprice', 'price', '单价'],
            'notes' => ['notes', 'note', '备注'],
        ],
    ],

    'catia' => [
        'label' => 'CATIA / 3DEXPERIENCE',
        'signature' => [
            'nomenclature' => 4,
            'revision' => 2,
            'number' => 1,
            'source' => 1,
        ],
        'columns' => [
            'line_no' => ['item', 'itemnumber', 'no', '序号'],
            'part_number' => ['number', 'partnumber', '零件号', '物料编码'],
            'name' => ['nomenclature', 'name', '名称'],
            'spec' => ['description', 'desc', '说明', '描述'],
            'drawing_no' => ['drawingnumber', '图号'],
            'revision' => ['revision', 'rev', '版本', '版次'],
            'material' => ['material', '材料', '材质'],
            'surface' => ['finish', 'surfacefinish', '表面处理'],
            'thickness' => ['thickness', '料厚', '板厚'],
            'weight' => ['mass', 'weight', '重量', '单重'],
            'dimensions' => ['size', 'dimensions', '外形尺寸', '尺寸'],
            'tolerance' => ['tolerance', '公差'],
            'quantity' => ['quantity', 'qty', '数量'],
            'unit' => ['unit', '单位'],
            'supplier' => ['supplier', 'vendor', '供应商'],
            'unit_price' => ['unitprice', 'price', '单价'],
            'notes' => ['notes', 'note', '备注'],
        ],
    ],

    'autocad' => [
        'label' => 'AutoCAD / 二维图 BOM',
        'signature' => [
            '图号' => 3,
            '序号' => 1,
            '材料' => 1,
        ],
        'columns' => [
            'line_no' => ['序号', 'no', 'itemno'],
            'part_number' => ['图号', '零件号', '物料编码', 'partnumber'],
            'name' => ['名称', '零件名称', 'name'],
            'spec' => ['规格', '说明', '描述', 'description'],
            'drawing_no' => ['图纸号', '图号', 'drawingnumber'],
            'revision' => ['版本', '版次', 'revision'],
            'material' => ['材料', '材质', 'material'],
            'surface' => ['表面处理', '表面处理方式'],
            'thickness' => ['料厚', '板厚', '厚度', 'thickness'],
            'weight' => ['重量', '单重', '质量', 'weight'],
            'dimensions' => ['外形尺寸', '尺寸', 'size'],
            'tolerance' => ['公差', 'tolerance'],
            'quantity' => ['数量', '用量', 'quantity', 'qty'],
            'unit' => ['单位', 'unit'],
            'supplier' => ['供应商', 'supplier'],
            'unit_price' => ['单价', 'unitprice'],
            'notes' => ['备注', 'notes'],
        ],
    ],

    'freecad' => [
        'label' => 'FreeCAD',
        'signature' => [
            'label' => 3,
            'material' => 1,
            'quantity' => 1,
        ],
        'columns' => [
            'line_no' => ['no', 'index', '序号'],
            'part_number' => ['number', 'partnumber', '零件号', '物料编码'],
            'name' => ['label', 'name', '名称'],
            'spec' => ['description', 'desc', '说明', '描述'],
            'drawing_no' => ['drawingnumber', '图号'],
            'revision' => ['revision', 'rev', '版本'],
            'material' => ['material', '材料', '材质'],
            'surface' => ['finish', '表面处理'],
            'thickness' => ['thickness', '料厚', '厚度'],
            'weight' => ['mass', 'weight', '重量'],
            'dimensions' => ['size', 'dimensions', '外形尺寸', '尺寸'],
            'tolerance' => ['tolerance', '公差'],
            'quantity' => ['quantity', 'qty', '数量'],
            'unit' => ['unit', '单位'],
            'supplier' => ['supplier', 'vendor', '供应商'],
            'notes' => ['notes', '备注'],
        ],
    ],

    'generic' => [
        'label' => '通用结构 BOM',
        'signature' => [],
        'columns' => [
            'line_no' => ['序号', 'no', 'itemno', 'itemnumber', 'item'],
            'part_number' => ['物料编码', '物料编号', '零件号', '零件编号', '图号', 'partnumber', 'partno', 'number'],
            'name' => ['名称', '品名', '零件名称', 'partname', 'name', 'label'],
            'spec' => ['规格', '规格型号', '描述', '说明', 'description', 'desc'],
            'drawing_no' => ['图号', '图纸号', 'drawingnumber', 'drawingno'],
            'revision' => ['版本', '版次', 'revision', 'rev', 'version'],
            'material' => ['材料', '材质', '材料牌号', 'material'],
            'color' => ['颜色', '色号', 'color', 'colour'],
            'surface' => ['表面处理', '表面处理方式', 'finish', 'surfacefinish'],
            'thickness' => ['料厚', '板厚', '厚度', 'thickness'],
            'weight' => ['单重', '重量', '质量', '净重', 'weight', 'mass'],
            'dimensions' => ['外形尺寸', '尺寸', '规格尺寸', 'size', 'dimensions'],
            'tolerance' => ['公差', 'tolerance'],
            'mold_no' => ['模具号', '模具编号', 'moldno'],
            'cavity' => ['穴数', '模穴数', 'cavity'],
            'process' => ['工艺', '加工工艺', '制程', 'process'],
            'quantity' => ['数量', '用量', '单机用量', 'quantity', 'qty'],
            'unit' => ['单位', 'unit'],
            'supplier' => ['供应商', '厂商', 'supplier', 'vendor'],
            'supplier_part' => ['供应商料号', '供应商编号', 'supplierpartnumber'],
            'unit_price' => ['单价', '价格', 'unitprice', 'price'],
            'notes' => ['备注', 'notes', 'remark'],
        ],
    ],

];
