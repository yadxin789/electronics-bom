<?php

return [

    /*
    |--------------------------------------------------------------------------
    | 路由
    |--------------------------------------------------------------------------
    */
    'route' => [
        'prefix' => env('EBOM_ROUTE_PREFIX', 'bom'),
        'middleware' => ['web', 'auth'],
    ],

    /*
    |--------------------------------------------------------------------------
    | 数据库
    |--------------------------------------------------------------------------
    | connection 为 null 时使用宿主默认连接；table_prefix 用于避免与宿主表名冲突。
    */
    'database' => [
        'connection' => null,
        'table_prefix' => 'bom_',
    ],

    /*
    |--------------------------------------------------------------------------
    | 文件存储（规格书与通用附件）
    |--------------------------------------------------------------------------
    */
    'storage' => [
        'disk' => 'ebom',
        'path' => 'electronics-bom/specs',
    ],

    /*
    |--------------------------------------------------------------------------
    | 文档中心
    |--------------------------------------------------------------------------
    | 一个文档可有多个版本；文件只落盘一次。 confidential/secret 需对应 Gate
    | （bom.document.confidential / bom.document.secret），负责人与上传人例外。
    */
    'documents' => [
        'disk' => env('EBOM_DOCUMENT_DISK', 'ebom'),
        'path' => env('EBOM_DOCUMENT_PATH', 'electronics-bom/documents'),
        'max_bytes' => (int) env('EBOM_DOCUMENT_MAX_BYTES', 52428800), // 50 MB
        'retention_days' => (int) env('EBOM_DOCUMENT_RETENTION_DAYS', 30),
        'secret_user_ids' => [],
        'extensions' => [
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'txt',
            'dwg', 'dxf', 'step', 'stp', 'iges', 'igs', 'zip', 'rar', '7z',
            'png', 'jpg', 'jpeg', 'gif', 'webp', 'tif', 'tiff',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 搜索
    |--------------------------------------------------------------------------
    | driver：auto = 有 FTS5 索引就用 FTS，否则 LIKE；like / fts 可强制指定。
    | 权重用于排序叠加，数值越大越靠前。
    */
    'search' => [
        'driver' => env('EBOM_SEARCH_DRIVER', 'auto'),
        'min_fts_length' => 3,
        'recent_days' => 30,
        'weights' => [
            'exact_part_number' => 900,
            'exact_mpn' => 700,
            'prefix_part_number' => 500,
            'prefix_name' => 400,
            'production' => 10,
            'recent_view' => 8,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 队列（大批量导入导出）
    |--------------------------------------------------------------------------
    */
    'queue' => [
        'connection' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | 服务端许可
    |--------------------------------------------------------------------------
    */
    'license' => [
        'endpoint' => env('EBOM_LICENSE_ENDPOINT'),
        'key' => env('EBOM_LICENSE_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | 功能开关（关闭后不注册对应路由、菜单、组件，且数据不写入）
    |--------------------------------------------------------------------------
    */
    'features' => [
        'alternates' => true,
        'ecn' => true,
        'specs' => true,
        'quotes' => true,
        'material_library' => true,
        'excel_export' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | 自动 ECN 记录粒度
    |--------------------------------------------------------------------------
    | off     ：模型变更不写 ECN（仅人工发起）
    | summary ：同一请求内的同类自动记录合并为一条（默认，避免导入 50 条刷屏）
    | full    ：每次模型变更各写一条（审厂留痕最细，但噪声大）
    */
    'ecn_auto_log' => env('EBOM_ECN_AUTO_LOG', 'summary'),

    /*
    |--------------------------------------------------------------------------
    | ECN 审批回推（宿主 OA / 钉钉 / 自研审批 → 本系统）
    |--------------------------------------------------------------------------
    | webhook_secret 非空时，POST /bom/ecn/{id}/decision 允许服务端直接调用：
    | 请求体 JSON 原文用 HMAC-SHA256 计算，放在 X-EBOM-Signature 头里。
    | 留空则只接受宿主登录用户（需 bom.ecn.approve 权限）。
    */
    'ecn' => [
        'webhook_secret' => env('EBOM_ECN_WEBHOOK_SECRET', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | 导入文件限制
    |--------------------------------------------------------------------------
    | 导入是唯一让宿主接收外部文件的入口，按「只认 xlsx/csv + 体积/行数上限 +
    | 解压炸弹防护」处理，并且不调用 IOFactory 自动探测格式（自动探测会打开
    | ODS/XLS/Gnumeric 等 PhpSpreadsheet 读取器，正是安全公告集中命中的位置）。
    */
    'import' => [
        'max_bytes' => (int) env('EBOM_IMPORT_MAX_BYTES', 5242880),        // 5 MB
        'max_rows' => (int) env('EBOM_IMPORT_MAX_ROWS', 5000),             // 数据行上限
        'max_uncompressed_bytes' => (int) env('EBOM_IMPORT_MAX_UNZIPPED', 52428800), // xlsx 解压后上限 50 MB
        'max_zip_entries' => (int) env('EBOM_IMPORT_MAX_ENTRIES', 2000),
    ],

];
