# BOM 系统 v2.0 · 详细任务清单（最小可执行单元）

> 依据：`BOM-PLAN-v2.0.md`｜编制日期：2026-12-17｜执行方式：按编号顺序推进，完成一个勾一个
> 任务粒度：**一个任务 = 一次可独立提交的改动**（1 个迁移 / 1 个类 / 1 个页面 / 1 组测试），估时 0.25–1 人日
> 状态：⬜ 待做｜🚧 进行中｜✅ 完成｜⛔ 阻塞
> 进度总览见 §0；每完成一批，回填状态与提交哈希

---

## 0. 执行进度

| 批次 | 任务区间 | 状态 | 说明 |
| --- | --- | --- | --- |
| M1-1 数据层 | T101–T109 | ✅ | 8 个迁移（分类/品牌/条码/编码规则/别名/搜索日志/物料扩容/供应商补字段）；宿主 `migrate` 与 `migrate:rollback` 均已验证 |
| M1-2 模型层 | T110–T116 | ✅ | 6 个新模型 + 3 个既有模型扩展；分类改码/换父级自动重算子孙 `path` |
| M1-3 服务层 | T117–T124 | ✅ | 分类种子（6 大类 / 38 中类 / 115 小类 = 159 节点）、编码生成、物料写入、搜索 |
| M1-4 界面层 | T125–T139 | ✅ | 路由 7 条 + 布局 + 列表/表单/详情/分类/编码/搜索 6 页 + 分页组件 + CSS v2；T136 供应商页、T137 品牌/制造商页、T139 Excel 导入 → 顺延 M2 |
| M1-5 测试 | T140–T145 | ✅ | 13 个新用例（`MaterialWorkbenchTest`）；全量 89 tests / 339 assertions 全绿；宿主 6 个页面 HTTP 200 冒烟通过 |
| M2 BOM 编辑器 | T201–T218 | ✅ 主体 | 迁移/模型/行服务/三区编辑器/26 列可配置/行内编辑/扫码添加/批量/汇总/校验/成本三口径/CSV 导出/工程列表改版 已完成；**T213 拖拽、T216 500 行压测 未做**（移动改用上移/下移/降级/升级按钮） |
| M3 文档中心 | T301–T315 | ✅ 主体 | 三表 + 上传/多版本/回滚 + 关联解绑 + ZIP 归档（按类型分目录+清单） + 文件中心（筛选/批量作废/回收站/预览抽屉/版本抽屉） + 物料文件页签 + BOM 行附件抽屉 + 历史附件迁移命令 + 密级 Gate；**T307 未走队列**（同步打包，200 文件量级够用） |
| M4 搜索与工作台 | T401–T408 | ✅ | `SearchDriver` 契约 + LIKE / SQLite FTS5(trigram) 双驱动，`auto` 自动降级；权重（精确料号/MPN/前缀/量产/最近查看）+ 物料浏览记录表；Ctrl+K 命令面板；工作台 KPI/6 大类分布/最近工程/最近文档/最近搜索；`/bom` 改为工作台、工程列表移到 `/bom/projects`；压测命令 2 万物料 P95 ≈ 56 ms；**T407 未做独立 tests/Benchmark 目录**（用 `ebom:search-benchmark` 命令替代） |
| M5 变更与版本 | T501–T510 | ✅ | `EcnService` 严格状态机（draft→pending→approved→effective，rejected/effective 终态）+ 生效即生成只读快照并回写 `ecn.snapshot_id`；快照 `items_checksum` 自身指纹 + `verifyIntegrity()`；变更中心（状态/类型/工程/逾期筛选、就地批准/驳回/生效）、变更详情（三步流程、影响评估、旧料处置、生效方式三选一、生效后禁编辑）、工程版本时间轴（快照+ECN 合并倒序、完整性徽标）；差异对比三色（新增/删除/参数/成本）+ 导出带层级/行号/位号/料号/名称，快照被篡改则拒绝对比与导出；`POST /bom/ecn/{id}/decision` 支持宿主登录用户或 HMAC 签名回推（`EBOM_ECN_WEBHOOK_SECRET`）；10 个新用例，全量 135 tests / 536 assertions 全绿 |
| M6 交付与验收 | T601–T612 | ✅ | 三种标签规格（70×50 / 50×30 / 40×30）+ Code128/QR（TCPDF 内置编码器，无新依赖）+ 打印页与 `bom_label_prints` 台账（条码 `print_count` 同步 +1）；导出中心 9 模板（BOM 全量/成本/采购/物料/文档/ECN/条码/替代料/快照）× 可选列 × xlsx/csv；系统设置页（存储上限/回收站天数/搜索驱动/标签默认值/六项开关）落库并在 boot 覆盖配置；Gate 补 7 项（物料 3 / 文档 2 / 标签 / 设置）；`ebom:upgrade-v2`（幂等，含 `--dry-run`）与 `ebom:demo-check`（八步全通过）；安全自查 `SECURITY-CHECK-v2.0.md`；11 个新用例，全量 146 tests / 588 assertions 全绿 |

> 2026-12-17 回填：M1 全部完成。宿主 `laravel12` 已执行 8 个迁移、`vendor:publish`（views/assets）、`ebom:seed-categories`（新增 159 节点），管理员 `admin@admin.com / 123456` 已就绪。
>
> 2026-12-17 回填（M2）：新增 `2026_12_18_000009_add_editor_fields_to_bom_items`；`BomRowsService`（重排/批量/增删移层/校验/成本）；`ProjectEditor` 重写为三区编辑器；`ProjectList` 改版。全量 101 tests / 382 assertions 全绿；宿主 `/bom`、`/bom/projects/2`（50 行）、`/bom/projects/3` 均 200。
>
> 2026-12-17 回填（M3）：新增 `2026_12_18_000010_create_bom_documents_tables`（documents / document_versions / document_links）；`DocumentService`（上传校验 50MB+扩展名白名单、版本 A→Z→AA、回滚改指针、关联幂等、密级鉴权、回收站 purge）；`ArchivePackageService`（ZIP 按类型分目录 + 清单.txt）；`DocumentController`（下载/预览/批量归档）；`DocumentCenter` 文件中心 + `DocumentPanel` 嵌入式面板（物料详情「附件」页签、BOM 行抽屉）；命令 `ebom:migrate-documents`、`ebom:documents-purge`。新增 14 用例（`DocumentCenterTest`），全量 **115 tests / 437 assertions 全绿**；宿主 `migrate` + `publish` 完成，`/bom/documents` 200、文档下载/预览 200（application/pdf），并写入 3 份演示文档（规格书/装配图/CE 证书）挂到物料与工程上。
>
> 2026-12-17 回填（M4）：新增 `2026_12_18_000011_create_bom_material_views_table`、`2026_12_18_000012_create_bom_material_search_index`（SQLite FTS5 trigram，非 SQLite 自动跳过）；`Contracts\SearchDriver` + `Search\LikeSearchDriver` / `Search\FtsSearchDriver` + `SearchService`（auto 选驱动、短词回落 LIKE、权重叠加、最近查看加权）；`CommandPalette`（Ctrl/Cmd+K）、`Workbench`；路由 `/bom` 工作台 + `/bom/projects` 列表；命令 `ebom:search-rebuild`、`ebom:search-benchmark`。新增 10 用例（`SearchTest`），全量 **125 tests / 468 assertions 全绿**；宿主 2 万物料压测 P50 12–55 ms / P95 ≤ 56 ms（目标 300 ms）；`/bom`、`/bom/projects`、`/bom/search`、`/bom/documents`、`/bom/materials` 全部 200，命令面板挂载正常。
>
> 2026-12-17 回填（M5）：`EcnService` 状态机 + `transition()`；生效生成只读快照并回写 `snapshot_id`；`SnapshotService::itemsHash/verifyIntegrity`；`EcnCenter`/`EcnDetail`/`ProjectTimeline` + `EcnController`（decision/status，支持 HMAC 签名）；差异对比重做为三色并导出 12 列差异清单，篡改快照拒绝对比。新增 10 用例（`EcnWorkflowTest`），全量 **135 tests / 536 assertions 全绿**；宿主 `migrate` + `publish` 完成，`/bom/ecn`、`/bom/ecn/112`、`/bom/projects/2/timeline`、`/bom/compare?from=3&to=4` 全部 200，真实换料 ECN 生效并生成快照 #4。
>
> 2026-12-17 回填（M6）：新增 `2026_12_18_000014_create_bom_settings_and_label_prints_tables`；`BarcodeService`（TCPDF Code128/QR → 去 DOCTYPE 的内联 SVG）、`SettingService`（白名单键 + boot 覆盖 config）、`ExportCenterService`（9 模板）、`LabelPrinter`/`ExportCenter`/`Settings` 三页 + `layouts/print`；`UpgradeV2Command`、`DemoCheckCommand`。新增 11 用例（`LabelExportSettingsTest`），全量 **146 tests / 588 assertions 全绿**；宿主迁移 000014、`ebom:upgrade-v2` 与 `ebom:demo-check` 八步全通过；`/bom/settings`、`/bom/labels`、`/bom/exports` 均 200 且标签页含 SVG 条码。

---

## 1. M1 主数据地基（13 人日）

### 1.1 数据层

| ID | 任务（最小单元） | 产出 | 前置 | 验收 |
| --- | --- | --- | --- | --- |
| T101 | 建物料分类表迁移 | `create_bom_material_categories_table` | — | 三级字段齐全；`path` 唯一（同码可挂不同父级）；`parent_id+code`、`parent_id+sort` 有索引；`migrate:rollback` 干净 |
| T102 | 建品牌表迁移 | `create_bom_brands_table` | — | `name` 唯一、`code` 可空唯一、状态字段 |
| T103 | 建条码表迁移 | `create_bom_material_barcodes_table` | T101 | `value` 全局唯一；`material_id` 索引；主码标记 |
| T104 | 建编码规则表迁移 | `create_bom_code_rules_table` | T101 | 按中类唯一；含 `next_serial`/`serial_length`/`separator` |
| T105 | 建旧料号映射表迁移 | `create_bom_part_number_aliases_table` | — | `alias` 唯一；类型区分 legacy/external |
| T106 | 建搜索日志表迁移 | `create_bom_search_logs_table` | — | 关键词索引；可空 user_id |
| T107 | 物料表扩容迁移 | `add_catalog_fields_to_bom_materials` | T101/T102 | 14 个新字段 + 分类/品牌/名称索引；旧数据不丢 |
| T108 | 制造商/供应商/SPN 补字段迁移 | `add_v2_fields_to_master_data` | — | 供应商 `code/币种/状态`；SPN `MOQ/交期/主供`；制造商 `brand_id/简称` |
| T109 | 迁移回滚与幂等验证 | 手工执行记录 | T101–T108 | 全量 rollback 后重新 migrate 成功；无残留表 |

### 1.2 模型层

| ID | 任务 | 产出 | 前置 | 验收 |
| --- | --- | --- | --- | --- |
| T110 | 分类模型（树、路径、删除保护） | `Models/MaterialCategory` | T101 | 保存自动算 `level/path`；有子级/物料时禁止删除并给中文提示 |
| T111 | 品牌模型 | `Models/Brand` | T102 | 与物料/制造商双向关系 |
| T112 | 条码模型（主码唯一） | `Models/MaterialBarcode` | T103 | 设主码自动取消同物料其他主码；类型白名单校验 |
| T113 | 编码规则模型 | `Models/CodeRule` | T104 | 与分类关系；`next_serial` 强转整数 |
| T114 | 旧料号映射模型 | `Models/PartNumberAlias` | T105 | 可按别名反查物料 |
| T115 | 物料模型扩展 | `Models/Material` | T107 | 新增关系（分类/品牌/条码/别名/默认供应商）；`display_part_number` 格式化；`moq/weight` 小数转换 |
| T116 | 制造商/供应商/SPN 模型补字段 | 3 个模型 | T108 | 新字段可写；`code` 可查；主供标记可切换 |

### 1.3 服务与命令

| ID | 任务 | 产出 | 前置 | 验收 |
| --- | --- | --- | --- | --- |
| T117 | 内置分类目录 + 种子命令 | `Support/CategoryCatalog`、`Console/SeedCategoriesCommand`（`ebom:seed-categories`） | T110 | 6 大类 + 38 中类幂等写入；重复执行不产生重复 |
| T118 | 编码生成器：规则解析与预览 | `Services/MaterialCodeService::preview` | T113/T117 | 输入小类返回下一个码；不消耗流水 |
| T119 | 编码生成器：并发安全生成 | `MaterialCodeService::allocate` | T118 | 事务 + 行锁 + 唯一冲突重试；100 次生成无重码 |
| T120 | 编码校验器 | `MaterialCodeService::validate` | T118 | 长度/前缀/字符集/唯一性四项校验；返回中文错误 |
| T121 | 批量预留号段 | `MaterialCodeService::reserve` | T119 | 预留 N 个连续号；返回数组；号段跳过不复用 |
| T122 | 物料写入服务（含查重提示） | `Services/MaterialService` | T115/T119 | 创建自动给码；料号锁定后拒绝改；相似物料返回提示 |
| T123 | 物料搜索服务（打分/分组/条码直查） | `Services/MaterialSearchService` | T115 | 条码精确 1000 分；料号精确 > 前缀 > 包含；返回分组结构 |
| T124 | 搜索日志与最近搜索 | `MaterialSearchService::log`/`recent` | T106 | 同用户同关键词合并计数；最近 10 条可读 |

### 1.4 界面层

| ID | 任务 | 产出 | 前置 | 验收 |
| --- | --- | --- | --- | --- |
| T125 | 新增物料/分类/编码/搜索路由 | `routes/web.php` | T122 | 7 条新路由；`create` 在 `{material}` 之前；`route:list` 无冲突 |
| T126 | 布局 v2：侧栏 + 顶栏 + 全局搜索框 | `layouts/app.blade.php` | T125 | 顶栏搜索回车跳搜索页；当前菜单高亮；移动端折叠 |
| T127 | 物料列表页 | `Livewire/MaterialList` + 视图 | T123 | 分类树筛选 + 关键词 + 生命周期 + 分页；空状态；行点击进详情 |
| T128 | 列表列显隐/列宽持久化 | `MaterialList` 扩展 | T127 | 用户选择写入 localStorage；刷新保留 |
| T129 | 物料新建/编辑页（分区表单） | `Livewire/MaterialForm` + 视图 | T122 | 5 个分区；料号"申请"按钮；保存跳详情 |
| T130 | 表单校验与料号申请交互 | `MaterialForm` 校验规则 | T129 | 必填校验中文提示；分类未选时禁用申请；改码需权限 |
| T131 | 物料详情页（6 页签） | `Livewire/MaterialDetail` + 视图 | T115 | 概况/参数/条码/供应/文件占位/关联 BOM；页签可切 |
| T132 | 条码子面板（增删改 + 主码切换） | `MaterialDetail` + 条码动作 | T112 | 新增条码即时显示；设主码后其他变非主 |
| T133 | 分类维护页（树 + CRUD + 统计） | `Livewire/CategoryManager` + 视图 | T110 | 新建/改名/删除；显示物料数；删除保护提示 |
| T134 | 编码规则页（列表 + 预览 + 预留） | `Livewire/CodingSettings` + 视图 | T121 | 显示每个中类下一个码；预留 N 个号并展示 |
| T135 | 全局搜索页 | `Livewire/GlobalSearch` + 视图 | T123 | 分组结果、耗时、空态"以此新建"、历史记录 |
| T136 | 供应商列表页（含 SPN 抽屉） | `Livewire/SupplierList` + 视图 | T116 | 供应商 CRUD；SPN 增删；主供标记 |
| T137 | 品牌与制造商页 | `Livewire/BrandManager` + 视图 | T111/T116 | 品牌 CRUD；制造商挂品牌；MPN 计数 |
| T138 | 样式系统 v2 | `resources/css/ebom.css` | — | 设计令牌 + 表格 + 标签 + 表单 + 空态 + 侧栏；不影响宿主全局 |
| T139 | 物料 Excel 导入（模板 + 预检 + 生成码） | `Livewire/MaterialImport` | T122 | 100 行导入；错误行可下载；重复料号提示 |

### 1.5 测试

| ID | 任务 | 产出 | 前置 | 验收 |
| --- | --- | --- | --- | --- |
| T140 | 单元测试：编码格式/流水/校验 | `tests/Unit/MaterialCodeTest` | T119 | 覆盖顺序、补零、跨类独立、非法分类、重码 |
| T141 | 单元测试：分类路径/删除保护 | `tests/Unit/MaterialCategoryTest` | T110 | 路径正确；有子级/物料时抛异常 |
| T142 | Feature：物料创建/更新/查重 | `tests/Feature/MaterialCatalogTest` | T122 | 自动给码、锁定、别名、相似提示 |
| T143 | Feature：搜索排序与条码命中 | 同上或独立 | T123 | 条码 > 料号 > 包含；大小写不敏感 |
| T144 | Feature：页面可访问与权限 | `tests/Feature/CatalogPageTest` | T125–T135 | 7 个页面 200；未登录跳登录 |
| T145 | 宿主冒烟：migrate + 种子 + 页面走查 | 命令记录 | T144 | 宿主迁移成功；`/bom/materials` 可打开 |

---

## 2. M2 BOM 编辑器（18 人日）

| ID | 任务 | 产出 | 验收 |
| --- | --- | --- | --- |
| T201 | `bom_items` 扩容迁移（行号/层级/装配方式/关键件/供应商覆盖/快照） | 迁移 | 旧数据默认值合法 |
| T202 | `BomItem` 模型扩展 | 模型 | 新字段可写；关系完整 |
| T203 | 行号与层级重排服务 | `BomRowsService::renumber` | 任意增删后行号连续、层级正确 |
| T204 | 批量保存服务（diff + 校验 + 事务） | `BomRowsService::saveBatch` | 50 行一次保存 ≤ 500ms |
| T205 | 行级供应商/价格覆盖 | 服务 | 覆盖值随快照固化，不反写物料 |
| T206 | 编辑器骨架（左树/中表/右抽屉） | Livewire + 视图 | 三区可独立滚动 |
| T207 | 26 列表格 + 列配置 | 组件 | 默认 18 列；显隐/宽/序持久化 |
| T208 | 行内编辑 + 键盘导航 | 组件 | Enter 保存、Esc 取消、Tab 下一格 |
| T209 | 添加物料弹窗（搜索 + 扫码） | 组件 | 扫码回车直接加入 |
| T210 | 批量操作条（改供应商/损耗/替换/删除） | 组件 | 选中 3 行批量改损耗生效 |
| T211 | 底部汇总条（分类分布/缺价/成本） | 组件 | 数字随编辑实时更新 |
| T212 | 校验面板（阻断/警告 + 定位行） | 组件 | 点击问题跳到对应行 |
| T213 | 结构树视图 + 拖拽 | 组件 | 拖拽后层级与路径正确、无环 |
| T214 | 成本视图（口径切换 + 目标数量试算） | Livewire | 三种口径结果可复算 |
| T215 | 层级/位号/成本导出 | 服务 + 测试 | 导出列与表格列一致 |
| T216 | 性能测试 500 行 | 测试脚本 | 打开 ≤ 2s、保存 ≤ 2s |
| T217 | 发布前强制校验接入 | 服务 | 阻断项不通过不可发布 |
| T218 | 工程列表改版（卡片/表格） | 视图 | 状态/版本/成本/负责人可见 |

---

## 3. M3 文档中心（12 人日）

| ID | 任务 | 产出 | 验收 |
| --- | --- | --- | --- |
| T301 | documents / versions / links 三表迁移 | 迁移 | 版本唯一约束；多态索引 |
| T302 | `bom_attachments` → documents 迁移命令 | `ebom:migrate-documents` | 幂等；条数一致；原文件可下载 |
| T303 | Document / DocumentVersion / DocumentLink 模型 | 模型 | 当前版本、关联对象可查 |
| T304 | 上传服务（校验/命名/磁盘/签名 URL） | `DocumentService::store` | 50MB PDF 可传；非法扩展名拒绝 |
| T305 | 版本替换与回滚 | `DocumentService` | v3 可回滚为当前 |
| T306 | 关联/解绑（物料/工程/行/ECN） | 服务 | 解绑不删文件 |
| T307 | 归档包（队列 + 流式 ZIP） | `ArchivePackageService` | 200 文件 ≤ 60s，目录按类型分组 |
| T308 | 文件中心列表（筛选/批量下载/批量作废） | Livewire | 12 列齐全；批量 20 个可下载 |
| T309 | 预览抽屉（PDF/图片/元信息） | 组件 | 10MB PDF ≤ 3s 打开 |
| T310 | 物料详情-文件页签 | 组件 | 按类型分组显示当前版本 |
| T311 | BOM 行附件抽屉 | 组件 | 上传即挂到该行 |
| T312 | 批量上传 + 待归类列表 | 组件 | 文件名匹配料号；未匹配可人工挂 |
| T313 | 回收站（软删/恢复/清理） | 服务 + 页面 | 30 天后可物理清理 |
| T314 | 文件权限（密级 + 下载鉴权） | Gate | 机密文件无权限返回 403 |
| T315 | 文档测试（上传/版本/权限/归档） | 测试 | 全覆盖 |

---

## 4. M4 搜索与工作台（6 人日）

| ID | 任务 | 产出 | 验收 |
| --- | --- | --- | --- |
| T401 | 搜索驱动接口（LIKE / FTS） | `SearchDriver` | 配置切换生效 |
| T402 | SQLite FTS5 / MySQL FULLTEXT 实现 | 2 个驱动 | 2 万物料 P95 ≤ 300ms |
| T403 | 权重与最近访问加权 | 服务 | 常用物料优先 |
| T404 | 顶栏命令面板（Ctrl+K） | 组件 | 键盘全流程可用 |
| T405 | 工作台（KPI/最近编辑/待办/提醒） | Livewire | 数字准确 |
| T406 | 路由调整：`/bom` 工作台、`/bom/projects` 列表 | 路由 + 兼容 | 旧链接 301 到新地址 |
| T407 | 搜索压测脚本 | `tests/Benchmark` | 输出 P50/P95 报告 |
| T408 | 搜索测试（排序/中文/条码） | 测试 | 覆盖 3 类输入 |

---

## 5. M5 变更与版本（7 人日）

| ID | 任务 | 产出 | 验收 |
| --- | --- | --- | --- |
| T501 | ECN 列表页（状态/责任人/截止筛选） | Livewire | 5 种状态筛选正确 |
| T502 | ECN 详情/编辑（影响评估/旧料处置） | Livewire | 必填校验 |
| T503 | 审批状态流转 + 宿主回推接口 | 服务/接口 | 非法流转被拒 |
| T504 | 生效生成快照（立即/日期/批次） | 服务 | 三种方式各生成 1 个快照 |
| T505 | 版本时间轴页 | Livewire | 显示 ECN 号与摘要 |
| T506 | 差异对比 UI（绿增/红删/黄改） | 组件 | 三类差异着色正确 |
| T507 | 差异清单导出 | 服务 | 列含层级路径与位号 |
| T508 | 换料 ECN 全流程测试 | 测试 | 端到端通过 |
| T509 | 快照校验和校验与阻断 | 服务 | 篡改后导出被拒 |
| T510 | 已发布只读二次拦截 | 服务 | 直接调服务也拒绝 |

---

## 6. M6 条码 / 导入导出 / 设置 / 验收（10 人日）

| ID | 任务 | 产出 | 验收 |
| --- | --- | --- | --- |
| T601 | 标签模板（50×30 / 40×30 / 70×50） | 视图 | 三种尺寸打印不变形 |
| T602 | 条码渲染（Code128/QR） | 服务 | 扫码枪可识别 |
| T603 | 标签打印页（单打/批量） | Livewire | 打印计数 +1 |
| T604 | 导出中心（模板 + 列配置 + 范围） | Livewire | 8 种模板可选 |
| T605 | 设置页（编码/字段/存储/开关） | Livewire | 改配置即时生效 |
| T606 | 权限能力补全（物料/文档/ECN/设置） | Gate | 6 类能力可授权 |
| T607 | `ebom:upgrade-v2` 升级命令 | 命令 | 旧库升级一遍通过 |
| T608 | 文档：INSTALL / UPGRADE / CHANGELOG / README | 文档 | 与实现一致 |
| T609 | E2E 八步演示脚本 | 脚本 | 全流程通过 |
| T610 | 性能与安全自查（越权/路径/上传） | 报告 | 无高危项 |
| T611 | 全量回归 + 打 tag v2.0.0 | 发布 | 测试全绿 |
| T612 | 规划书/任务清单状态回填 | 文档 | 状态与实际一致 |

---

## 7. 执行约定

1. **顺序**：同层内按编号；跨层按"迁移 → 模型 → 服务 → 界面 → 测试"，不允许界面先于服务。
2. **一次提交一个任务**（或一组强关联任务），提交信息格式 `feat(catalog): T119 编码并发生成`。
3. **每个任务完成即跑**：`php -l` 改动文件 → `phpunit` 相关用例 → 全量 `phpunit`（合并前）。
4. **迁移必须可回滚**，并在宿主 `laravel12` 上验证一次 `migrate`。
5. **视图改动后**必须 `php artisan vendor:publish --tag=ebom-views --force`，否则宿主仍用旧副本。
6. 任务若需变更范围，先在本文档追加"变更记录"，再动代码。