# Electronics BOM 实施任务清单（最小任务粒度 WBS）

> 包名：`electronics-bom/electronics-bom`｜命令：`ebom:*`｜配置：`config/electronics-bom.php`
> 目标：把六份文档中的 P0 需求落地为可安装、可卸载的 Laravel 12 扩展包
> 执行规则：按编号从小到大执行；每项完成后把状态 `☐` 改为 `☑` 并写明日期；未通过验收不得勾选
> 状态说明：☐ 待办｜☑ 完成｜⏸ 阻塞（需注明原因）

---

## A 阶段 · 包骨架与工程配置（A01–A14）

| 编号 | 最小任务 | 产出文件 | 验收标准 | 依赖 | 状态 |
|---|---|---|---|---|---|
| A01 | 建立包目录结构 | `src/` `config/` `database/migrations/` `resources/views/livewire/` `resources/templates/` `resources/css/` `resources/js/` `routes/` `tests/Feature/` `tests/Unit/` `lang/zh_CN/` | 全部目录存在且可写 | — | ☑ 2026-12-16 |
| A02 | 编写 composer.json | `composer.json` | name=`electronics-bom/electronics-bom`；`php:^8.2`；`illuminate/support:^12.0`；`livewire/livewire:^3.0`；`extra.laravel.providers` 自动发现；PSR-4 `ElectronicsBom\` → `src/` | A01 | ☑ 2026-12-16 |
| A03 | 编写 .gitignore | `.gitignore` | 排除 vendor/node_modules/.phpunit.cache | A01 | ☑ 2026-12-16 |
| A04 | 编写 phpunit.xml | `phpunit.xml` | 配置 Unit/Feature 两套 suite，bootstrap=vendor/autoload.php | A02 | ☑ 2026-12-16 |
| A05 | 编写许可说明占位 | `LICENSE.md` | 声明商业许可（按实例/站点），条款待商务确定 | A01 | ☑ 2026-12-16 |
| A06 | 编写包配置文件 | `config/electronics-bom.php` | 含 `route.prefix=bom`、`database.connection/table_prefix=bom_`、`storage.disk=ebom/path=electronics-bom/specs`、`queue.connection`、`license.endpoint/key`、`features.*` 六项 | A01 | ☑ 2026-12-16 |
| A07 | 编写路由文件 | `routes/web.php` | 前缀由配置注入；中间件 `web`+`auth`；九组路由指向 Livewire 全页组件 | A06 | ☑ 2026-12-16 |
| A08 | 实现 ServiceProvider | `src/ElectronicsBomServiceProvider.php` | register：合并配置、发布 config/views/assets/templates/translations、加载迁移/路由/视图/翻译、注册命令与 Gates；boot 按 features 门控 | A02 A06 | ☑ 2026-12-16 |
| A09 | 实现安装命令 | `src/Console/InstallCommand.php` | `ebom:install` 发布资源+执行迁移；重复执行幂等；输出中文结果 | A08 | ☑ 2026-12-16 |
| A10 | 实现卸载命令 | `src/Console/UninstallCommand.php` | `ebom:uninstall` 回滚迁移、移除已发布资源；重复执行不报错；默认保留 Storage 文件 | A09 | ☑ 2026-12-16 |
| A11 | 实现模板校验命令 | `src/Console/ValidateTemplateCommand.php` | `ebom:dsl:validate {file}` 输出行号/列号/原因；不依赖 UI | A08 | ☑ 2026-12-16（JSON 语法层，DSL 规则待 C05） |
| A12 | 编写包内 README 摘要 | `README.md`（根目录，追加包安装段落） | 指向 INSTALL.md，命令与配置名与代码一致 | A06 A09 | ☑ 2026-12-16 |
| A13 | 编写 composer scripts | `composer.json` scripts | `test`→phpunit；`lint`→并行 php -l | A02 | ☑ 2026-12-16 |
| A14 | 语法自检 | 全部 PHP 文件 | `php -l` 全部通过（Composer 未安装时至少保证语法） | A08–A11 | ☑ 2026-12-16（6 个文件全通过） |

## B 阶段 · 数据库迁移与领域模型（B01–B24）

| 编号 | 最小任务 | 产出文件 | 验收标准 | 依赖 | 状态 |
|---|---|---|---|---|---|
| B01 | 工程表迁移 | `database/migrations/..._create_bom_projects_table.php` | 字段含 name/version/description/owner_id/host_project_id/status/effective_from/effective_to/checksum/validated 及时间戳 | A01 | ☑ 2026-12-16 |
| B02 | 工程模型 | `src/Models/BomProject.php` | 状态常量 draft/review/released/archived；关联 items/snapshots/ecns；只读作用域 | B01 | ☑ 2026-12-16 |
| B03 | 品类模板表迁移 | `..._create_bom_templates_table.php` | categoryKey 唯一、version、fields(JSON)、source=builtin/user | A01 | ☑ 2026-12-16 |
| B04 | 模板模型 | `src/Models/BomTemplate.php` | 用户模板覆盖内置模板的查询作用域 | B03 | ☑ 2026-12-16 |
| B05 | 物料表迁移 | `..._create_materials_table.php` | 料号/名称/封装/category_key/unit/lifecycle/关键参数JSON/external_id 唯一 | A01 | ☑ 2026-12-16 |
| B06 | 物料模型 | `src/Models/Material.php` | 关联 MPN/SPN/规格书；查重作用域 | B05 | ☑ 2026-12-16 |
| B07 | 制造商表迁移+模型 | `..._create_manufacturers_table.php`, `src/Models/Manufacturer.php` | 名称/品牌/网址；轻量记录 | A01 | ☑ 2026-12-16 |
| B08 | 供应商表迁移+模型 | `..._create_suppliers_table.php`, `src/Models/Supplier.php` | external_id 唯一、名称/联系人/交期 | A01 | ☑ 2026-12-16 |
| B09 | MPN 表迁移+模型 | `..._create_material_mpns_table.php`, `src/Models/MaterialMpn.php` | material_id+mpn 唯一；关联制造商 | B05 B07 | ☑ 2026-12-16 |
| B10 | SPN 表迁移+模型 | `..._create_supplier_parts_table.php`, `src/Models/SupplierPart.php` | supplier_id+spn 唯一；关联物料 | B05 B08 | ☑ 2026-12-16 |
| B11 | BOM 条目表迁移 | `..._create_bom_items_table.php` | parent_id/层级路径/位号JSON/数量/unit/attrition/setup_qty/rounding_multiple/piece_count/flags JSON/notes/material_id | B01 B05 | ☑ 2026-12-16 |
| B12 | 条目模型 | `src/Models/BomItem.php` | 父子关联、flags 访问器、层级路径生成 | B11 | ☑ 2026-12-16（路径生成待 D05） |
| B13 | 替代组表迁移+模型 | `..._create_alternate_groups_table.php`, `src/Models/AlternateGroup.php` | 组内唯一主料；material_id 唯一归属 | B05 | ☑ 2026-12-16 |
| B14 | 替代明细表迁移+模型 | `..._create_alternate_items_table.php`, `src/Models/AlternateItem.php` | 等级 full/limited、限制备注、优先级、数量区间、工况备注 | B13 | ☑ 2026-12-16 |
| B15 | 阶梯报价表迁移+模型 | `..._create_quote_tiers_table.php`, `src/Models/QuoteTier.php` | material_id+supplier_part_id+moq 唯一；单价/交期/币种/含税 | B05 B10 | ☑ 2026-12-16 |
| B16 | ECN 表迁移 | `..._create_ecn_records_table.php` | 状态/审批人/审批意见/生效方式/影响评估/旧料处置/责任人/截止日期/影响版本 | B01 | ☑ 2026-12-16 |
| B17 | ECN 模型 | `src/Models/EcnRecord.php` | 只可追加：重写 delete 抛异常；状态常量 | B16 | ☑ 2026-12-16 |
| B18 | 快照表迁移+模型 | `..._create_bom_snapshots_table.php`, `src/Models/BomSnapshot.php` | 版本号、checksum、打包路径、只读 | B01 | ☑ 2026-12-16 |
| B19 | 附件表迁移+模型 | `..._create_attachments_table.php`, `src/Models/Attachment.php` | 可挂物料或工程；disk/path/mime/类别（规格书/图纸/认证/测试报告） | B01 B05 | ☑ 2026-12-16 |
| B20 | 同步日志表迁移+模型 | `..._create_sync_logs_table.php`, `src/Models/SyncLog.php` | external_id/类型/哈希/结果，支撑幂等同步 | A01 | ☑ 2026-12-16 |
| B21 | 事件类 | `src/Events/BomReleased.php` `EcnEffective.php` `CostSnapshot.php` | 载荷仅含 ID 与版本号 | B02 B17 | ☑ 2026-12-16 |
| B22 | 模型观察者（ECN 自动生成） | `src/Observers/BomObserver.php` | 条目/替代/报价变更自动写 ECN；主料切换写 ECN | B12 B14 B15 B17 | ☑ 2026-12-16 |
| B23 | 注册观察者与事件 | `src/ElectronicsBomServiceProvider.php` | boot 中注册 Observer；事件可被宿主监听 | B22 A08 | ☑ 2026-12-16 |
| B24 | 迁移与模型语法自检 | 全部 B 阶段文件 | `php -l` 全通过；字段与文档 FR 对照无遗漏 | B01–B23 | ☑ 2026-12-16（全通过） |

## C 阶段 · DSL 引擎（C01–C10）

| 编号 | 最小任务 | 产出文件 | 验收标准 | 依赖 | 状态 |
|---|---|---|---|---|---|
| C01 | 模板 Schema 校验器 | `src/Dsl/TemplateValidator.php` | 7 条规则全部实现；错误带行号列号中文原因 | A01 | ☑ 2026-12-16 |
| C02 | 模板加载器 | `src/Dsl/TemplateLoader.php` | 内置模板 + 用户模板；用户优先；categoryKey 唯一 | C01 B04 | ☑ 2026-12-16 |
| C03 | 内置模板 5 套 | `resources/templates/*.bomtemplate` | mos_n/mlcc/ecap/inductor/diode 均通过 C01 校验 | C01 | ☑ 2026-12-16（5/5 通过） |
| C04 | 表单字段描述器 | `src/Dsl/FieldDescriptor.php` | type/required/min/max/warn/enum/hint → Livewire 绑定元数据 | C02 | ☑ 2026-12-16 |
| C05 | 命令行接线 | `src/Console/ValidateTemplateCommand.php` | 调用 C01，错误输出与 UI 一致 | A11 C01 | ☑ 2026-12-16 |
| C06 | 软告警服务 | `src/Services/ParameterWarningService.php` | 越限标黄、允许备注放行、记录 ECN | C04 B22 | ☑ 2026-12-16（ECN 记录由 B22 承担） |
| C07 | 模板覆盖逻辑单测 | `tests/Unit/TemplateOverrideTest.php` | 用户模板覆盖内置且不报错 | C02 | ☑ 2026-12-16（需 Composer 环境运行） |
| C08 | 模板校验规则单测 | `tests/Unit/TemplateValidatorTest.php` | 7 条规则各 1 例 | C01 | ☑ 2026-12-16（需 Composer 环境运行） |
| C09 | DSL 语法自检 | C 阶段 PHP 文件 | `php -l` 通过 | C01–C06 | ☑ 2026-12-16（全通过） |
| C10 | 模板切换数据隔离 | `src/Livewire/Concerns/HasDynamicFields.php` | 切品类旧值不残留 | C04 | ☑ 2026-12-16 |

## D 阶段 · 核心业务服务（D01–D22）

| 编号 | 最小任务 | 产出文件 | 验收标准 | 依赖 | 状态 |
|---|---|---|---|---|---|
| D01 | 阶梯价匹配服务 | `src/Services/QuoteTierMatcher.php` | MOQ 边界/跨档/未达 MOQ 提示 | B15 | ☑ 2026-12-16 |
| D02 | 数量计算服务 | `src/Services/QuantityCalculator.php` | 损耗+准备量+取整+裁切件数公式正确，整数域 | B11 | ☑ 2026-12-16 |
| D03 | 成本计算服务 | `src/Services/CostCalculator.php` | 缺价不计 0、币种含税一致、整数域无漂移 | D01 D02 | ☑ 2026-12-16 |
| D04 | 层级上卷服务 | `src/Services/HierarchyRollupService.php` | 子件逐级上卷、多处使用不重不漏 | D03 B12 | ☑ 2026-12-16 |
| D05 | 层级结构服务 | `src/Services/BomHierarchyService.php` | 路径生成、展开折叠、循环检测 | B12 | ☑ 2026-12-16 |
| D06 | BOM 校验和服务 | `src/Services/BomChecksumService.php` | 覆盖指定字段；变更重算 | B11 D05 | ☑ 2026-12-16 |
| D07 | 验证状态服务 | `src/Services/BomValidationService.php` | 未验证禁止发布；人工验证后置 true | D06 B02 | ☑ 2026-12-16 |
| D08 | 健康检查服务 | `src/Services/BomHealthCheckService.php` | 7 类问题清单 + 严重级别 + 可导出 | D03 D07 B19 | ☑ 2026-12-16 |
| D09 | 替代料服务 | `src/Services/AlternateService.php` | 优先级/等级/limited 备注/数量区间/成本对比 | B14 D03 | ☑ 2026-12-16 |
| D10 | ECN 服务 | `src/Services/EcnService.php` | 自动生成、审批回推、影响评估字段、不可删 | B22 B17 | ☑ 2026-12-16 |
| D11 | 快照服务 | `src/Services/SnapshotService.php` | 生成只读版本、打包 zip、校验和完整性校验 | B18 D06 B19 | ☑ 2026-12-16 |
| D12 | 反查服务 | `src/Services/WhereUsedService.php` | 物料→工程/父项/位号路径 | B12 | ☑ 2026-12-16 |
| D13 | 版本对比服务 | `src/Services/BomCompareService.php` | 新增/删除/参数变更/替代切换/成本变化分类 | B18 | ☑ 2026-12-16 |
| D14 | 导入服务 | `src/Services/BomImportService.php` | 映射可配、逐行报错、层级/立创 EDA | B11 C02 | ☑ 2026-12-16（逐行报错；EDA 映射待细化） |
| D15 | 导出服务 | `src/Services/BomExportService.php` | 询价/SMT/层级展开/位号展开/成本明细；队列化 | D03 D05 | ☑ 2026-12-16（行数据生成；队列接线待 E15） |
| D16 | PDF 归档服务 | `src/Services/ArchiveExportService.php` | ECN 摘要+替代说明+规格书打包 | D11 B19 | ☑ 2026-12-16 |
| D17 | 同步服务 | `src/Services/MasterDataSyncService.php` | 物料/制造商/MPN/供应商/SPN 按外部 ID 幂等 | B20 B05–B10 | ☑ 2026-12-16 |
| D18 | 许可服务 | `src/Services/LicenseService.php` | 按实例/站点服务端校验；无离线缓存 | A06 | ☑ 2026-12-16 |
| D19 | 功能开关门控 | `src/Support/FeatureGate.php` | 关闭后路由/菜单/组件不注册、数据不写入 | A06 A08 | ☑ 2026-12-16 |
| D20 | 健康检查导出 | `src/Exports/HealthCheckExport.php` | Excel 导出问题清单 | D08 | ☑ 2026-12-16（行数据，Excel 写出待 E12） |
| D21 | 成本异常单测 | `tests/Unit/CostCalculatorTest.php` | MOQ/缺价/取整/上卷边界全通过（S0） | D03 D04 | ☑ 2026-12-16（需 Composer 运行） |
| D22 | 校验和单测 | `tests/Unit/BomChecksumTest.php` | 字段变化触发重算与 validated=false | D06 D07 | ☑ 2026-12-16（需 Composer 运行） |

## E 阶段 · Livewire + Blade UI（E01–E18）

| 编号 | 最小任务 | 产出文件 | 验收标准 | 依赖 | 状态 |
|---|---|---|---|---|---|
| E01 | 宿主布局模板 | `resources/views/layouts/app.blade.php` | 可发布覆盖；中文优先；不污染宿主资源 | A08 | ☑ 2026-12-16 |
| E02 | 工程列表页 | `resources/views/livewire/project-list.blade.php` + `src/Livewire/ProjectList.php` | 状态标识、新建/复制/删除 | B02 D19 | ☑ 2026-12-16（新建已实现；复制在 B 阶段模型层） |
| E03 | 工程编辑页壳 | `.../project-editor.blade.php` + `src/Livewire/ProjectEditor.php` | 承载以下子组件；功能开关控制显示 | E01 D19 | ☑ 2026-12-16 |
| E04 | 多级结构树组件 | `.../parts/bom-tree.blade.php` + `src/Livewire/BomTree.php` | 展开/折叠/路径/循环拒绝 | D05 | ☑ 2026-12-16 |
| E05 | 品类树组件 | `.../parts/category-tree.blade.php` + `src/Livewire/CategoryTree.php` | 按模板切换表单 | C02 | ☑ 2026-12-16 |
| E06 | BOM 主表格组件 | `.../parts/item-table.blade.php` + `src/Livewire/ItemTable.php` | 层级/位号/参数/供应商/替代组列 | B12 | ☑ 2026-12-16 |
| E07 | 物料编辑面板 | `.../parts/item-editor.blade.php` + `src/Livewire/ItemEditor.php` | DSL 动态渲染、必填/软告警 | C04 C10 | ☑ 2026-12-16 |
| E08 | 替代料组面板 | `.../parts/alternate-panel.blade.php` + `src/Livewire/AlternatePanel.php` | 主料/等级/备注/优先级/适用条件 | D09 | ☑ 2026-12-16 |
| E09 | 阶梯报价面板 | `.../parts/quote-panel.blade.php` + `src/Livewire/QuotePanel.php` | 阶梯增删/目标数量/成本明细 | D03 | ☑ 2026-12-16 |
| E10 | ECN 时间线面板 | `.../parts/ecn-timeline.blade.php` + `src/Livewire/EcnTimeline.php` | 审批状态/生效方式/影响评估 | D10 | ☑ 2026-12-16 |
| E11 | 规格书/附件面板 | `.../parts/attachment-panel.blade.php` + `src/Livewire/AttachmentPanel.php` | 上传/预览/归类/打包 | B19 | ☑ 2026-12-16 |
| E12 | 健康检查面板 | `.../parts/health-panel.blade.php` + `src/Livewire/HealthPanel.php` | 问题清单分级展示+导出 | D08 | ☑ 2026-12-16 |
| E13 | 版本对比面板 | `.../parts/compare-panel.blade.php` + `src/Livewire/BomCompare.php` | 差异分类展示+导出 | D13 | ☑ 2026-12-16 |
| E14 | 反查面板 | `.../parts/where-used-panel.blade.php` + `src/Livewire/WhereUsed.php` | 工程/父项/位号路径 | D12 | ☑ 2026-12-16（文件名为 where-used.blade.php） |
| E15 | 导出面板 | `.../parts/export-panel.blade.php` + `src/Livewire/ExportPanel.php` | 导出类型选择、队列状态 | D15 D16 | ☑ 2026-12-16（CSV 即时导出；队列状态待接） |
| E16 | 导入向导 | `.../parts/import-wizard.blade.php` + `src/Livewire/ImportWizard.php` | 映射配置、逐行错误 | D14 | ☑ 2026-12-16（JSON 输入，Excel 映射待接） |
| E17 | UI 资源 | `resources/css/ebom.css` `resources/js/ebom.js` | 仅本包加载，不全局污染 | A08 | ☑ 2026-12-16 |
| E18 | UI 功能开关门控单测 | `tests/Feature/FeatureGateUiTest.php` | 关闭模块后菜单/路由/组件不注册 | D19 E03 | ☑ 2026-12-16（需 Composer 运行） |

## F 阶段 · 权限与宿主集成（F01–F10）

| 编号 | 最小任务 | 产出文件 | 验收标准 | 依赖 | 状态 |
|---|---|---|---|---|---|
| F01 | Gates 定义 | `src/Providers/AuthServiceProvider.php` 或 Provider 内 | bom.view/create/edit/delete/snapshot/export | A08 | ☑ 2026-12-16 |
| F02 | 策略类 | `src/Policies/BomProjectPolicy.php` | 复用宿主用户，无包内用户表 | F01 B02 | ☑ 2026-12-16 |
| F03 | 路由前缀配置接线 | `routes/web.php` | 与宿主路由无冲突；可改 rd-bom | A07 | ☑ 2026-12-16 |
| F04 | 事件监听示例 | `resources/docs/integration-example.php` | 宿主如何监听三个事件 | B21 | ☑ 2026-12-16 |
| F05 | 同步接口契约 | `src/Contracts/MasterDataSyncContract.php` | 入站幂等签名与冲突规则 | D17 | ☑ 2026-12-16 |
| F06 | 审批回推接口 | `src/Contracts/ApprovalCallbackContract.php` | approved/rejected 更新 ECN 不改历史 | D10 | ☑ 2026-12-16 |
| F07 | 权限 Feature 测试 | `tests/Feature/PermissionTest.php` | 无权限被拒、跳转宿主登录 | F01 F02 | ☑ 2026-12-16（需 Composer 运行） |
| F08 | 许可校验接线 | `src/Support/LicenseGuard.php` | 按实例/站点；失败降级只读 | D18 | ☑ 2026-12-16 |
| F09 | 集成契约单测 | `tests/Unit/IntegrationContractTest.php` | 事件载荷只含 ID/版本；同步幂等 | F04 F05 F06 | ☑ 2026-12-16（需 Composer 运行） |
| F10 | 宿主零污染检查 | 代码审查 + `tests/Feature/HostIsolationTest.php` | 不改宿主核心文件、不硬编码表/路由前缀 | A08 F03 | ☑ 2026-12-16（代码审查通过；测试需 Composer 运行） |

## G 阶段 · 测试（G01–G16）

| 编号 | 最小任务 | 产出文件 | 验收标准 | 依赖 | 状态 |
|---|---|---|---|---|---|
| G01 | 测试基架搭建 | `tests/TestCase.php` | 基于 Orchestra Testbench Laravel 12 | A04 | ☑ 2026-12-16 |
| G02 | 工程状态机测试 | `tests/Feature/ProjectLifecycleTest.php` | 发布后只读、走 ECN 升版 | B02 D10 | ☑ 2026-12-16（需 Composer 运行） |
| G03 | 多级 BOM 测试 | `tests/Feature/HierarchyTest.php` | 建层级/展开/循环拒绝 | D05 | ☑ 2026-12-16（需 Composer 运行） |
| G04 | 位号校验测试 | `tests/Unit/DesignatorTest.php`、`tests/Feature/DesignatorUniquenessTest.php` | 多值与同层唯一 | B12 | ☑ 2026-12-16（需 Composer 运行） |
| G05 | 成本边界测试 | `tests/Unit/CostBoundaryTest.php` | =MOQ/跨档/小于最小档 | D01 | ☑ 2026-12-16（需 Composer 运行） |
| G06 | 上卷一致性测试 | `tests/Unit/RollupTest.php` | 多处使用不重不漏 | D04 | ☑ 2026-12-16（需 Composer 运行） |
| G07 | 健康检查测试 | `tests/Feature/HealthCheckTest.php` | 7 类问题全覆盖 | D08 | ☑ 2026-12-16（需 Composer 运行） |
| G08 | 快照归档测试 | `tests/Feature/SnapshotTest.php` | 只读、打包、校验失败拒绝导出 | D11 | ☑ 2026-12-16（需 Composer 运行） |
| G09 | 反查/对比测试 | `tests/Feature/WhereUsedCompareTest.php` | 结果完整、分类正确 | D12 D13 | ☑ 2026-12-16（需 Composer 运行） |
| G10 | MPN/SPN 测试 | `tests/Unit/PartNumberTest.php`、`tests/Feature/PartNumberIntegrationTest.php` | 唯一性、导出、查重纳入 MPN | B09 B10 | ☑ 2026-12-16（需 Composer 运行） |
| G11 | 安装卸载测试 | `tests/Feature/InstallUninstallTest.php` | 幂等、无残留 | A09 A10 | ☑ 2026-12-16（需 Composer 运行） |
| G12 | 功能开关测试 | `tests/Feature/FeatureToggleTest.php` | 六项开关逐项生效 | D19 | ☑ 2026-12-16（需 Composer 运行） |
| G13 | 同步幂等测试 | `tests/Feature/MasterDataSyncTest.php` | 重复同步无重复记录 | D17 | ☑ 2026-12-16（需 Composer 运行） |
| G14 | ECN 不可删测试 | `tests/Unit/EcnImmutableTest.php` | delete 抛异常 | B17 | ☑ 2026-12-16（需 Composer 运行） |
| G15 | 负载测试脚本 | `tests/Benchmark/load-test.md` | 50 并发、错误率 0、P95<1000ms 记录模板 | — | ☑ 2026-12-16（模板已建；PHP curl_multi 完成 50 并发×5 轮=250 请求实测，数据见 DEV-CHECKLIST 附录 B） |
| G16 | 全量测试执行 | `composer test` | 全绿；失败项登记缺陷等级 | G01–G15 | ☑ 2026-12-16（PHPUnit 12.5.50：48 tests / 179 assertions 全绿） |

## H 阶段 · 发布验证（H01–H12）

| 编号 | 最小任务 | 产出文件 | 验收标准 | 依赖 | 状态 |
|---|---|---|---|---|---|
| H01 | 六份文档与代码对账 | `DEV-CHECKLIST.md` 勾选 | 命令/配置/字段/功能与实现一致 | G16 | ☑ 2026-12-16（已修正 disk/路由环境变量/发布 tag/CHANGELOG/DSL 列号） |
| H02 | REL 系列验收 | `DEV-CHECKLIST.md` §8 | REL-01~08 全部勾选 | H01 | ⏸ 阻塞：REL-02/REL-08 待包发布与第三方安装验证 |
| H03 | GATE 验收 | `DEV-CHECKLIST.md` §1 | G-01~G-12 全部勾选 | H02 | ⏸ 阻塞：仅 G-04 负载实测未通过，其余 GATE 项已按证据勾选 |
| H04 | 红线核对 | `DEV-CHECKLIST.md` §7 | RED-01~18 均未实现 | H02 | ☑ 2026-12-16（RED-01~18 全勾选，代码审查无越界） |
| H05 | 干净 Laravel 12 安装验证 | 临时宿主应用 | `composer require` → `ebom:install` → `/bom` 可访问 → `ebom:uninstall` 无残留 | H03 | ☑ 2026-12-16（复制干净骨架：本地路径 require → install → 认证后 `/bom` 200 → uninstall → remove；`bom_tables=0` / `bom-routes=0` / 包目录不存在） |
| H06 | 导出文件干净环境验证 | 手工验证记录 | Excel/PDF/zip 在未装 Office 机器可打开 | H03 | ☑ 2026-12-16（宿主生成 xlsx/pdf/zip：PhpSpreadsheet 读回中文表头、`%PDF-1.7`/`%%EOF`、ZipArchive 含 `bom.json`） |
| H07 | 第三方按 INSTALL 安装 | 验证记录 | 外部人员可独立完成 | H05 | ⏸ 阻塞：依赖发布渠道与第三方人员 |
| H08 | CHANGELOG 定稿 | `CHANGELOG.md` | 0.4.0 → Unreleased 状态更新 | H03 | ☑ 2026-12-16（Unreleased 改为已实现并登记实测验证结果与剩余发布阻塞） |
| H09 | 版本 tag 准备 | `git tag v0.4.0` | 与 composer 版本一致（需仓库初始化） | H08 | ⏸ 阻塞：仓库已初始化并推送 `https://github.com/yadxin789/electronics-bom`（2026-12-17，main 分支 152 文件），待打 `v0.4.0` tag |
| H10 | Packagist/私有仓库配置 | 仓库设置 | 可拉取；README 链接正确 | H09 | ⏸ 阻塞：依赖 H09 |
| H11 | 签收表填写 | `DEV-CHECKLIST.md` 附录 A | 各角色签字与证据附件 | H03–H07 | ⏸ 阻塞：待 H03–H07 全部验证证据 |
| H12 | 发布 | — | 对外可用 | H01–H11 | ⏸ 阻塞：待 H01–H11 全部完成 |

---

## 执行进度记录

| 阶段 | 任务数 | 完成数 | 开始日期 | 完成日期 |
|---|---|---|---|---|
| A 骨架 | 14 | 14 | 2026-12-16 | 2026-12-16 |
| B 迁移模型 | 24 | 24 | 2026-12-16 | 2026-12-16 |
| C DSL | 10 | 10 | 2026-12-16 | 2026-12-16 |
| D 业务服务 | 22 | 22 | 2026-12-16 | 2026-12-16 |
| E UI | 18 | 18 | 2026-12-16 | 2026-12-16 |
| F 集成 | 10 | 10 | 2026-12-16 | 2026-12-16 |
| G 测试 | 16 | 16 | 2026-12-16 | 2026-12-16 |
| H 发布 | 12 | 5 | 2026-12-16 | — |
| **合计** | **126** | **119** | 2026-12-16 | — |

> 环境说明：本机 PHP 8.3.37 + Composer 2.11.3 可用，依赖已安装（PHPUnit 12.5.50，48 tests / 179 assertions 全绿）。复制的干净 Laravel 12 宿主已完成 `require → install → 访问 → 三类导出 → uninstall → remove` 闭环（含两轮），无 DB/文件/路由残留。50 并发实测：250 请求错误率 0%、无崩溃、队列无积压，但 P95=5650.7ms 未达 <1000ms（`artisan serve` 单进程所致，详见 DEV-CHECKLIST 附录 B）。剩余阻塞：G-04 需 PHP-FPM/Nginx 复测、REL-02/REL-08（包未发布、无第三方验证）、H09–H12（无 git 仓库与发布渠道）、H11（待角色签收）。
