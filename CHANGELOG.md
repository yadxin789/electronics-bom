# Changelog

本文件记录 Electronics BOM 的所有重要变更。格式基于 [Keep a Changelog](https://keepachangelog.com/zh-CN/1.0.0/)，版本号遵循 [语义化版本](https://semver.org/lang/zh-CN/)。

> **说明**：Composer 包尚未发布到 Packagist/私有仓库。包名 `electronics-bom/electronics-bom`；`0.2.0` ~ `0.4.0` 为文档基线版本，记录形态变更、边界定稿与功能补全；本地 path 仓库安装已完成验证。

---

## [2.4.3] - 2026-12-21

### 新增：分类树补「卡扣」「脚垫」两个小类

- `CategoryCatalog`：塑胶类 · 支架/固定件 下新增 `PL/04/04 卡扣`；塑胶类 · 套管/装饰 下新增 `PL/06/04 脚垫`（分类树 159 → 161 节点）
- 归类规则改为指向新小类：`卡扣 / 卡勾 / 卡钩 / 卡子 / snap fit / clip` → PL/04/04，`脚垫 / 垫脚 / 机脚 / 胶垫 / 防滑垫 / foot pad` → PL/06/04；`PL/04/03 胶柱` 只留 胶柱/塑胶柱/热熔柱/boss，`PL/06/03 胶塞` 只留 胶塞/塞子/堵头/plug/grommet
- `ebom:demo-data` 建物料时也用同一套归类规则（显式 category_path 优先），演示工程 7 的塑胶 6 行不再全落面壳，而是面壳 / 底壳 / 电源键 / 卡扣 / 导光板 / 脚垫 各一

### 验证

- `MaterialClassifierTest`：卡扣 → PL/04/04、脚垫 → PL/06/04、胶柱 → PL/04/03 三例
- 宿主 `ebom:seed-categories` 新增 2 个节点；工程 8 重导后 脚垫 = PL/06/04、卡扣 = PL/04/04
- `php vendor\bin\phpunit`：210 tests / 788 assertions 全绿

---

## [2.4.2] - 2026-12-21

### 新增：六类都有归类规则，绝大多数行不用手选

- `config/bom-material-rules.php` 从 43 条扩到 106 条：
  - 塑胶 18 条：面壳/上壳/前盖/中框/后盖/底壳/电池盖/电源键/组合键/侧键/镜片/导光板(柱)/灯罩/机芯架/PCB 支架/胶柱·卡扣/装饰圈/胶塞·脚垫·热缩管
  - 五金 14 条：螺母、自攻螺丝、螺丝、散热器、散热片、导热垫、铜柱、支柱、后板/底盖/顶盖、弹簧、弹片、金属装饰件
  - 部件 9 条：PCBA 主板/副板/控制板、适配器、充电模块、内部/外接线束、半成品/整机
  - 辅料 14 条：锡膏/锡线/助焊剂、UV 胶/硅胶/快干胶、酒精/清洗剂/无尘布、双面胶/泡棉/保护膜、扎带/线扣
  - 包装 17 条：彩盒/内盒、说明书/保修卡/合格证、铭牌/条码贴/警示贴、吸塑/EVA/纸托、外箱/刀卡/隔板、PE/气泡/防静电袋
- 中英文都匹配（`Upper housing`、`Bottom cover`、`Light guide`、`heatsink`、`cable tie`）
- 塑胶件靠「描述」里的部位词判断，因为结构设计软件常没有名称列

### 验证

- 演示数据 44 行（六类）：自动归类 44/44
- 真实 SolidWorks 结构件样本 6 行：以前全落「面壳」，现在 6 行分别落到面壳 / 底壳 / 电源键 / 导光板 / 胶塞 / 胶柱
- 新增 `MaterialClassifierTest` 的塑胶/五金/部件/辅料/包装 22 个样本与「演示数据全归类」用例
- `php vendor\bin\phpunit`：208 tests / 786 assertions 全绿

---

## [2.4.1] - 2026-12-21

### 新增：认不出的行可手工指定分类

- 预览接口 `previewEdaFile()` 新增 `rows`：逐行给出名称/零件号/规格与自动归类结果（路径或 null），顺序与导入时一致
- 导入向导新增「行分类」表：每行一行记录，自动判不出的标红「未识别」，右侧下拉可选该子表下任一末级小类（塑胶 PL/01/01 面壳、PL/02/02 底壳、PL/05/02 导光板…），可逐行指定
- `importEdaFile()` / `importEdaRows()` 新增 `$categoryOverrides`（行序 => 分类路径），`resolveEdaMaterial()` 按「手工指定 > 关键词归类 > 大类默认小类」取分类
- 「清除手工指定」按钮一键回到全自动归类；换文件、换子表、换工具都会清空手工选择，避免串行
- 已存在物料（同料号/MPN/名称+封装）仍沿用原分类，手工指定只作用于新建物料

### 验证

- `tests/Feature/RealExportImportTest`：新增 3 用例（预览标出未识别行、手工指定优先于自动归类、无指定时落默认小类）
- 新增 `tests/Feature/ImportManualCategoryTest`：预览表格渲染与清除按钮
- `php vendor\bin\phpunit`：184 tests / 755 assertions 全绿

---

## [2.4.0] - 2026-12-21

### 新增：导入时按名称/规格自动归类

- 新增 `config/bom-material-rules.php`：关键词规则表（电子料 34 条、五金料 9 条），自上而下匹配，越具体的规则越靠前（保险电阻先于电阻、安规电容先于电容、肖特基先于二极管）
- 新增 `Support\MaterialClassifier`：把名称 + 规格 + 封装 + MPN 拼成一段文本做不分大小写匹配，命中返回分类路径，否则返回 null
- `BomImportService` 建料时先尝试归类，猜不到才落大类默认小类；同一工程内 `TPS54331` 归「电源 IC」、`SS34` 归「肖特基」、`100nF` 归「贴片电容」、`Header 2x5` 归「排针排母」、`LED_GREEN` 归「LED」，料号前缀也跟着分类变（EL-06-01-…、EL-04-02-…）
- 五金料同理：机牙螺丝 → HW/03/01、螺母 → HW/03/03、铝挤散热器 → HW/02/01、接地弹片 → HW/05/02
- 归类只在新建物料时生效；已存在同名/同 MPN 物料沿用原分类，不会把人工整理过的分类改掉

### 验证

- 新增 `tests/Unit/MaterialClassifierTest.php`（18 个电子料样本 + 五金/边界用例）
- `php vendor\bin\phpunit`：179 tests / 738 assertions 全绿
- 宿主复测：Altium 7 行、SolidWorks 6 行重新导入后分类全部正确

---

## [2.3.1] - 2026-12-21

### 修复：真实软件导出文件的端到端导入

- Altium Designer 导出的 BOM 常用带序号后缀的列名（`Manufacturer Part Number 1` / `Supplier Part Number 1` / `Supplier Price 1`），此前这三列识别不了、MPN 与供应商料号整列丢失；已补充别名，实测整表零未映射列
- SolidWorks 导出的 BOM 用 `ITEM NO.` 作为项次列，此前被误判成 PTC Creo；已补识别特征，SolidWorks 档案得分正确，`BOUNDING BOX` 也能对上「外形尺寸」
- 结构设计软件的零件清单常只有描述、没有名称列，此前会建出「未命名物料」；现在名称依次退回描述、零件号
- `BomItem::columnValue('material')` 取到了物料关联模型对象，导致塑胶/五金的「材料/材质」列不显示；改为只取子表字段值
- 电子料「器件类型」在源文件没有该列时不再拿物料分类名冒充，直接留空

### 验证

- 新增 `tests/Feature/RealExportImportTest.php`（Altium 带序号列、SolidWorks 无名称列、无器件类型三个用例）
- `php vendor\bin\phpunit`：159 tests / 714 assertions 全绿

---

## [2.3.0] - 2026-12-21

### 新增：六表现象级演示数据

- 新增 `Support\DemoBomCatalog`：一台 120W 电源适配器的完整虚拟 BOM，六类共 44 行（电子 18 / 塑胶 6 / 五金 5 / 部件 4 / 辅料 5 / 包装 6），电子料带位号、封装、规格、MPN、制造商、供应商与单价，塑胶/五金带材料、表面处理、模具号、单重、尺寸、公差
- 新增 `Services\DemoBomSeeder`：按各子表字段字典落位写行（core 写列、attr 写 `attrs`、物料字段建料），物料按分类自动取号；电子行按物料分类树归到具体小类（如 `EL/06/01` 电源 IC），器件类型写入 `device_type`；重复执行按位号/名称跳过，`--reset` 先清本工程行与无引用的演示物料
- 新增 `php artisan ebom:demo-data {--project=} {--name=} {--reset}`：默认建/复用「EB-PSU120 120W 电源适配器（六表示范）」工程并写入演示数据，输出各类行数与工程地址

### 验证

- `php vendor\bin\phpunit`：156 tests / 673 assertions 全绿
- 宿主实测：44 行 / 44 种物料 / 阻断 0 警告 0 / 缺价 0 / 总成本 104.39；六页签行数正确，电子料 24 列并集表头（封装与规格分列），塑胶/五金结构软件列正常显示

---

## [2.2.0] - 2026-12-21

### 新增：塑胶料 / 五金料对接结构设计软件

- 新增 `config/bom-cad-profiles.php`：SolidWorks、PTC Creo / Pro-E、Siemens NX、Autodesk Inventor、CATIA / 3DEXPERIENCE、AutoCAD 二维图 BOM、FreeCAD、通用结构 BOM 八套档案，各含识别特征与列名别名
- 塑胶料、五金料子表补三列通用结构字段：描述、图号、版本（存 `attrs`）；表头成为各家结构 BOM 的并集，任何一家导出的零件清单都能整列导入，对不上的列留空
- `Support\EdaBomProfiles` 升级为双档案族：新增 `FAMILY_EDA` / `FAMILY_CAD`，`all/detect/mapping/label/isUsable` 均按族取配置；`BomCategorySchema::importFamily()` 决定子表走哪一族（电子料 eda，塑胶/五金 cad）
- 导入向导：切到塑胶/五金时来源工具列表自动换成结构设计软件，电子料仍是 PCB 软件；切换「导入到」会重置工具为自动识别
- `BomImportService` 行写入改为按字段字典落位（core 写列、attr 写 `attrs`、material 只用于建料），数值列自动从「12.5 g / 1.2mm」这类值里取数字；新增 `supplier_part` → `attrs.spn` 映射
- 说明：电子料里已归类的散热片等结构件保持原样，不做自动改类

### 验证

- 只做语法检查与列映射自检（六家结构软件表头识别与落列正常），未跑测试套件；按约定待六套表结构定稿、生成完整虚拟演示数据后再统一测试

---

## [2.1.0] - 2026-12-21

### 新增：六类 BOM 子表

- 现有 BOM 条目增加 `category`（electronic / plastic / hardware / assembly / auxiliary / packaging）与六类专属字段；同一工程内六表并列，行号按子表各自编号，结构树、移动/缩进、成本与汇总都按类别隔离
- 字段字典 `config/bom-categories.php`：电子料 24 列、塑胶 16、五金 15、部件 10、辅料 9、包装 10，全部为行业通用字段
- 迁移 `2026_12_21_000001_add_six_category_fields_to_bom_items`（核心列 + 索引 + 按分类树根编码回填）、`2026_12_21_000002_add_eda_union_fields_to_bom_items`（九个 EDA 并集列，均可空）

### 新增：多 EDA 并集表头与自动识别导入

- `config/bom-eda-profiles.php`：Altium Designer / KiCad / OrCAD-Allegro / PADS / 立创EDA / Xpedition / generic 七套 profile，含表头别名与识别权重
- `Support\EdaBomProfiles`：表头规范化、按特征列打分识别、列映射（mapping / unmapped / missing）
- 导入向导新增「PCB 软件 BOM」模式：可选自动识别或指定工具，预览列映射与前 5 行样例，未映射列原样存入 `attrs.extras`
- 电子料**封装（Footprint）与规格（Description）保持两列**；所有列允许为空，任一软件导出的 BOM 都能整列导入

### 新增：六表 Excel 导出

- `ExportFileService::excelSixSheets()` 一次导出六个 sheet；表头可选「并集」或「Altium 列名」两种风格，供不同软件回灌

### 变更

- 工程详情页改为六个类别页签；列设置、CSV 导出、添加物料按当前子表进行，添加他类物料自动跳转到对应页签
- **升级后必须重新发布视图**：`php artisan vendor:publish --tag=ebom-views --force && php artisan view:clear`，再 `php artisan migrate`；否则旧发布视图会因字段结构变化报错

### 验证

- 156 tests / 673 assertions 全绿（新增 `tests/Feature/BomSixCategoryTest.php` 10 用例，覆盖六类字段、分表编号、六工具识别、Altium/KiCad/OrCAD 导入与六 sheet 导出）
- 宿主实测：`/bom/projects/2` 六页签与 24 列并集表头正常，`?cat=plastic` 切换后显示塑胶 16 列表头与空态，`/bom/import` EDA 模式可选工具与目标子表

---

## [Unreleased]

### 已实现

- 包代码基线：ServiceProvider 自动发现、`ebom:install` / `ebom:uninstall` / `ebom:dsl:validate` 命令
- 15 张迁移与领域模型、DSL 模板加载/校验、动态表单、用户模板覆盖内置模板
- 核心服务：阶梯价匹配、数量/成本计算、层级上卷、位号校验、校验和、健康检查、快照归档、反查、版本对比、ECN、同步、查重
- Livewire + Blade 界面：工程列表与状态标识、多级 BOM 结构树、品类树、替代料组、阶梯报价、ECN 面板、规格书/附件、健康检查、对比、反查、导入导出
- Excel / PDF / zip 三类文件导出（PhpSpreadsheet + TCPDF + ZipArchive），导出面板提供四个下载按钮
- 宿主集成：认证与 Gate/Policy 复用、事件载荷契约、审批回推契约、服务端许可守卫、六项功能开关门控

### 验证状态（2026-12-16）

- `php -l` 全量通过；PHPUnit 12.5.50 全量执行通过：48 tests / 179 assertions
- 复制的干净 Laravel 12 宿主完成 `require → ebom:install → /bom 访问 → Excel/PDF/zip 导出 → ebom:uninstall → composer remove` 闭环，无 DB/文件/路由残留
- 三类导出文件在宿主真实生成并读回验证：xlsx 可由 PhpSpreadsheet 打开（中文表头正常）、PDF 结构完整（`%PDF-1.7` / `%%EOF`）、zip 可由 ZipArchive 打开且含 `bom.json`
- 50 并发实测：250 请求错误率 0%、无崩溃、队列无积压；P95=5650.7ms 未达 <1000ms（`artisan serve` 单进程限制，待 PHP-FPM/Nginx 复测，详见 DEV-CHECKLIST 附录 B）
- 旧产品名 PowerBOM 已从文档与代码提示中全部清除（含需求文档重命名）
- 2026-12-17：Git 仓库初始化并推送 GitHub `yadxin789/electronics-bom`（`main`，152 个文件）；`.gitignore` 排除 `vendor/`、本地验证宿主 `laravel12/`、`.composer-home/`、`.tmp/`、SQLite 库与 `.env`，`.gitattributes` 统一 LF 行尾
- Packagist/私有仓库发布、`v0.4.0` tag、第三方按 INSTALL 安装与角色签收待完成

### 界面缺陷修复（2026-12-17，E2E 宿主走查）

走查报告见 `E2E-WALKTHROUGH-2026-12-17.md`。以下 19 项在真实 Laravel 12 宿主中暴露并已修复：

- **布局与前端**：`layouts/app.blade.php` 缺 `@livewireStyles/@livewireScripts`（整站按钮失效）；5 个页面 `render()` 未指定布局导致 `MissingLayoutException`
- **路由绑定**：`ProjectEditor::mount(int $project)` 与 `{project}` 隐式模型绑定冲突（新建工程后 500）
- **Livewire 3 交互**：门控型 `wire:model` 改 `.live`（否则导入/导出按钮永久禁用）；附件上传改为「选中文件即入库」，规避 `$wire.upload` 的 morph 竞态
- **位号与导入**：`DesignatorService` 支持 `C1-C24` / `R1~R10` 区间展开；新增 Excel/CSV 导入（`rowsFromFile`）+ 中英文表头别名；重复导入按「同项目 + 同位号」更新而非重复插入；询价 Excel 的「单价」列可回填为通用阶梯价；移除 `mpn`→`part_number` 错误别名（导出含 MPN 列时料号被清空）
- **替代料**：面板拆「主物料/替代物料」，`updateOrCreate` 去重，新增「切换」动作（自动写 `alternate_switch` ECN）
- **阶梯报价**：新增供应商新建、SPN 绑定、报价归属、目标数量切换与供应商比价表
- **条目编辑**：详情页挂载 `ebom-item-editor`（原按钮无反应），支持数量、位号、父项（多级 BOM，成环拒绝）与 DSL 参数；已发布工程拒绝编辑
- **验证与发布**：`BomValidationService::validate()` 语义修正（人工验证即写入 checksum 并置 validated，不再需要点两次）
- **其他**：ECN 时间线截断最近 20 条；`pathFor()` 改用料号表达层级路径（`PCB1/U2`）；结构树按父子递归展开并支持折叠

测试基线：51 tests / 190 assertions 全绿（新增 `tests/Feature/WalkthroughRegressionTest.php` 覆盖导入幂等+回价、替代切换 ECN、已发布只读）。

### E2E 走查结果（2026-12-17）

- 通过：E2E-01、02、03、04、05、08、09、10
- 部分通过（受功能缺口限制）：E2E-06、07、11、12、13、14
- 遗留缺口：MPN/制造商录入、ECN 生效动作、生效区间与版本锁定、阶段评审、版本差异导出、组件层 `authorize()`

### P1 缺口补齐（2026-12-17）

- **MPN 与制造商录入**：新增 `Livewire\MpnPanel`（`ebom-mpn-panel`，挂在工程详情页，随 `features.material_library` 门控）。物料下拉取自当前工程的 BOM 物料；支持下拉选择制造商或就地新建（`firstOrCreate`，新建后提示手动选中，规避 Livewire morph 回灌）、按 `(material_id, mpn)` 去重保存（重复保存即更新制造商）、移除；任何写操作都会 `markStale` 让工程回到待验证
- **ECN 发起 → 批准 → 生效升版**：重写 `Livewire\EcnTimeline`。新增「发起变更申请」表单（类型 `EcnTimeline::TYPES` 四选一、内容必填、原因选填，服务端 trim + `Rule::in` 校验，写 `pending` + `affected_version` = 当前版本）；列表补「版本」列与操作列，`pending` 显示「批准」、`approved` 显示「标记生效」；生效走 `EcnService::markEffective()`，版本 patch +1（`1.0.0`→`1.0.1`）并派发 `EcnEffective` 事件。未批准的 ECN 点生效会被拒绝并提示
- 走查补充：导出「询价 BOM」的 MPN 列已能带出面板录入的制造商料号（`U2 → IRF3205PBF`）
- 测试基线：55 tests / 224 assertions 全绿（新增 `tests/Feature/MpnAndEcnFlowTest.php` 4 用例：制造商新建 + MPN 去重更新/移除/置待验证、必填校验、ECN 全链路升版 + 事件、空内容拒绝）

### P1 收尾（2026-12-17，第二轮）

- **生效区间与版本锁定**：新增 `Livewire\VersionPanel`（`ebom-version-panel`，挂在工程详情页）。维护当前版本 `effective_from/to`（`after_or_equal` 校验）；已发布版本的生效起始日锁定、只允许提前关闭截止日；版本历史表列出每个发布快照的版本号、快照标识、校验和、发布时间、生效截止与「只读锁定」状态
- **ECN 指定日期生效**：`EcnTimeline` 增加生效方式（立即 / 指定日期）。`EcnService::markEffective()` 在日期模式下把工程 `effective_from` 置为该日期、清空 `effective_to`，并把上一发布快照的 `meta.effective_to` 锁到生效前一天（写元数据，快照仍只读）；已发布工程在 ECN 生效后回到草稿，旧版本由只读快照锁定，需重新评审发布
- **阶段评审**：工程状态流转补齐 `draft → review → released`。新增「提交评审」（要求 BOM 已验证）、「评审通过并发布」、「驳回评审」；从草稿直接发布会被拒绝并提示先提交评审
- **版本差异清单导出**：`BomCompare` 新增「导出差异清单」，按「变更类型 / 条目 / 位号 / 字段 / 原值 / 新值 / 基准版本 / 对比版本」输出 CSV（UTF-8 BOM），新增/删除/参数变更/成本变化四类全部覆盖；`BomCompareService` 的变更条目补带位号
- **ECN 驳回**：待批准的 ECN 可驳回（ECN 不可删除，驳回是唯一关闭方式）
- **组件层权限**：新增 `Support\AuthorizesBomActions`，`ProjectEditor / ItemEditor / AlternatePanel / QuotePanel / MpnPanel / AttachmentPanel / ImportWizard / VersionPanel / EcnTimeline` 写操作前统一 `Gate::denies('bom.edit')` → 403；包内默认 Gate 改为「宿主已定义则不覆盖」，宿主可用自定义角色覆盖
- **测试基建**：`tests/TestCase.php` 每次用例前重发布 `ebom-views` 并清视图缓存（此前测试跑的是过期视图副本）；新增 `tests/Support/TestUser.php` 与 `actingAsBomUser()`；新增 `tests/Feature/VersionReviewAuthorizationTest.php` 8 用例
- 测试基线：63 tests / 257 assertions 全绿

### P2 收尾（2026-12-17，第三轮）

- **ECN 自动留痕降噪**：`Observers\BomObserver` 加缓冲合并（`flush()` + `app()->terminating()` 落库），新增配置 `ecn_auto_log`（env `EBOM_ECN_AUTO_LOG`）：`summary`（默认）同请求同类记录合并为一条并标注「（本页合并 N 次）」、`full` 逐条记录、`off` 只留人工 ECN。工程台账字段（验证状态 / 校验和 / 生效区间）变化不再产生噪声记录。实测一次请求内 3 建 3 删由 6 条降为 2 条
- **界面文案全部走翻译**：`lang/{zh_CN,en}/bom.php`（键 `electronics-bom::bom.*`）覆盖工程状态、验证状态、ECN 类型与 ECN 状态；Blade 里用 `trans()->has()` 兜底，自动记录类型（如 `BomItem_updated`）原样显示。宿主切 `APP_LOCALE=zh_CN` 后页头显示「已发布 / 已验证」、ECN 表显示「条目变更 / 已生效」
- **替代切换后提示补录**：`AlternatePanel::switchTo()` 检查替代料是否已有 SPN 或阶梯价，缺失时提示「替代料尚未维护 SPN/阶梯价，请到阶梯报价面板补录」
- **INSTALL.md 补三处**：Composer 2.7+ advisory 拦截与放开方式、组件层 `authorize()` 与宿主 Gate 覆盖关系、`ecn_auto_log` 三档说明；卸载段落明确「回滚迁移删除全部包表数据，不可逆」
- 新增 `tests/Feature/EcnAutoLogTest.php` 4 用例（合并计数 / 台账字段不记 / off / full）
- 测试基线：67 tests / 262 assertions 全绿
- 归档包复核：工程 2 导出 `bom-archive.zip`（5222 B）解压后含 `bom.json`（122459 B，键 `project` / `items` / `ecns`，50 条条目），可被 JSON 解析器直接读取
- **发布方式定稿**：打 `v0.4.0` tag 并推送；安装改为私有 Git 仓库（VCS）方式，INSTALL 写明 append 仓库、`^0.4` 与 `dev-main` 差异、CI 的 `COMPOSER_AUTH` 只读 token 写法
- **实测 advisory 阻断范围扩大**：除 `phpspreadsheet` 外，`livewire ^3.0`（3.0.0~3.7.1）全部版本命中 4 条公告，默认策略下任何宿主都无法安装，INSTALL 已按实测改写并给出 `ignore-id` 与 `block false` 两种放行方式。真实 VCS dry-run 已能解析到 `electronics-bom/electronics-bom v0.4.0`

### 安全加固（2026-12-17，第四轮 / 0.4.1）

> 目标是把「上游没有补丁版本」的公告对本包的**实际暴露面**降到最小，而不是等上游。

- **导入路径重写**：`BomImportService::rowsFromFile()` 不再调用 `IOFactory::load()`（自动探测格式 = 公告 `PKSA-8cfg-tzhf-fr83` 的触发点，文件名可控时 SSRF/RCE）。改为：
  - 扩展名白名单 `.xlsx` / `.csv`，`.xls` / `.ods` 明确拒绝并提示另存
  - 文件头校验：xlsx 必须 `PK\x03\x04`，csv 不得含 NUL 字节
  - xlsx 走 `Reader\Xlsx` + `setReadDataOnly(true)` + `setReadEmptyCells(false)`，ODS / XLS / Gnumeric / SpreadsheetML 读取器不再可达
  - 压缩包结构检查：条目数、解压后累计体积（防解压炸弹）
  - 体积与行数上限：默认 5 MB / 5000 行，超限整份拒绝（新增 `Exceptions\ImportRejected`）
  - CSV 自动识别逗号 / 分号 / 制表符分隔并去 UTF-8 BOM
- **新增配置**：`import.max_bytes` / `max_rows` / `max_uncompressed_bytes` / `max_zip_entries`（对应 `EBOM_IMPORT_MAX_BYTES` 等 env）
- **界面同步**：`ImportWizard` 上传校验由 20 MB 收到 5 MB，捕获 `ImportRejected` 并把原因直接显示在结果区；JSON 粘贴方式同样按 `max_rows` 限行
- **INSTALL.md** 补「公告 → 本包暴露面 → 已做缓解 → 剩余风险」对照表，并给出宿主侧 CSP 建议与升级触发条件（`livewire ≥ 3.8.3` / `4.3.4`、`phpspreadsheet ≥ 5.9.1`）
- 新增 `tests/Feature/ImportHardeningTest.php` 9 用例（BOM 去除、分号分隔、xlsx 正常导入、`.xls` 拒绝、二进制伪装 csv、假 xlsx、体积上限、行数上限、zip 条目上限）
- 宿主实测：`.xls` 被拒「仅支持 .xlsx 与 .csv 文件…」、正常 csv 解析出 1 行 `PN-1`、条目上限调 1 后 `b.xlsx` 被拒「内部条目过多（2 个，上限 1）」
- 测试基线：76 tests / 282 assertions 全绿

---

## v2.0 里程碑（2026-12-17 ~ 2026-12-18，规划书 `BOM-PLAN-v2.0.md`）

针对宿主 v0.4 走查暴露的四条硬伤（缺 BOM 文件管理、BOM 表字段不全、料号不合电子厂规则、缺全局物料搜索）重做，任务清单见 `IMPLEMENTATION-TASKS-v2.0.md`。

- **M1 物料主数据地基**：6 大类/38 中类/115 小类分类树、12 位料号规则（`EL-01-02-000317`）、品牌/供应商/厂商条码/别名/搜索日志表；物料列表（筛选/分页）、新建/编辑（自动取号+锁定）、详情（六页签）、分类管理、编码设置、全局搜索页
- **M2 BOM 编辑器**：行结构服务（DFS 重排行号、缩进/升级带环检测、区间位号展开）、三区编辑器（结构树 / 18 默认 + 8 可选列行内编辑 / 右侧抽屉）、扫码添加、批量损耗与装配方式、校验（阻断/警告）、成本三口径、CSV 导出、工程列表改版
- **M3 文档中心**：文档/版本/关联三表，单文件多版本（A→Z→AA）与指针回滚、50 MB + 扩展名白名单、ZIP 归档（按类型分目录 + `清单.txt`）、文件中心（筛选/批量上传/回收站/打包下载）、物料详情与 BOM 行抽屉附件面板、历史附件迁移命令、密级 Gate
- **M4 搜索与工作台**：`SearchDriver` 契约 + LIKE / SQLite FTS5(trigram) 双驱动自动降级；权重（精确料号 900 / MPN 700 / 前缀 500 / 量产 / 最近查看）；Ctrl+K 命令面板；工作台 KPI + 六大类分布 + 最近工程/文档/搜索；2 万物料压测 P95 ≈ 56 ms
- **M5 变更与版本**：ECN 严格状态机（draft→pending→approved→effective，终态不可逆）、生效即升版并生成只读快照（`ecn.snapshot_id` 回写）、快照 `items_checksum` 自身指纹与 `verifyIntegrity()`、变更中心与变更详情（影响评估/旧料处置/生效方式）、工程版本时间轴、差异对比三色 + 差异清单导出（层级/行号/位号/料号/名称），快照被篡改则拒绝对比；`POST /bom/ecn/{id}/decision` 支持登录用户或 HMAC 签名回推（`EBOM_ECN_WEBHOOK_SECRET`）
- 测试基线：135 tests / 536 assertions 全绿
- **M6 交付与验收**：三种标签规格（70×50/50×30/40×30）+ Code128/QR（TCPDF 内置编码器，无新依赖）+ 打印台账 `bom_label_prints`；导出中心 9 模板 × 可选列 × xlsx/csv；系统设置页（存储上限/回收站/搜索驱动/标签默认值/六项开关）落库并在 boot 覆盖 config；Gate 补物料/文档/标签/设置 7 项；`ebom:upgrade-v2`（幂等 + `--dry-run`）、`ebom:demo-check`（八步）；安全自查 `SECURITY-CHECK-v2.0.md`
- v2.0.0 测试基线：146 tests / 588 assertions 全绿

---

## v2.0.1 - 2026-12-21

### Security

依赖安全公告清理（Composer 2.11.3 + 官方 Packagist 索引实测）。原 `0.4.1` 的结论「上游无修复版」已随上游发版失效，本轮直接把约束抬到修复线：

- `livewire/livewire`：`^3.0` → `^3.8.3`（实装 **v3.8.15**）。修复 `PKSA-bgw4-5zmg-2njg`（客户端状态处理 DOM XSS，受影响 3.0.0-beta.1~3.8.2 / 4.0.0-beta.1~4.3.3）
- `phpoffice/phpspreadsheet`：`^5.0` → `^5.9.1`（实装 **5.13.0**）。修复 13 条公告，含 critical `PKSA-8cfg-tzhf-fr83`（`IOFactory::load` 文件名可控 SSRF/RCE）、XXE `PKSA-zb3c-6qhx-m249` / `PKSA-96jv-mtjg-g2v8`、多条 DoS 与 HTML writer XSS
- `guzzlehttp/guzzle`（经 `laravel/framework` 间接）：7.19.0 → **7.19.1**，修复 `PKSA-m2sm-vwsc-j9wy`（代理请求头被当作 HTTP 代理）
- `tecnickcom/tcpdf` 保持 `^6.11`（6.11.4）：`PKSA-2q83-1815-s24b`（medium，加载远程资源跟随跳转 SSRF）只有 7.0.0 修复，而 7.x 是重写版——不再自带 `fonts/*.json`、移除 `TCPDFBarcode`，实测直接升级导致 146 用例中 4 错 2 败（PDF 字体与条码），故不在本补丁跨大版本

### Added

- `ExportFileService::stripRemoteResources()`：`writeHTML` 前剥离 `<img>`、`@import`、`url(http…)`，作为 TCPDF 6.x 剩余公告的兜底，保证包内 PDF 路径不会发起远程请求
- `composer.json` 与宿主 `laravel12/composer.json` 均以 `policy.advisories.ignore-id` 只放过 `PKSA-2q83-1815-s24b`，替换原先的 `policy.advisories.block false`

### Changed

- 宿主验证环境 `laravel12` 移除了整体关闭公告拦截的配置，依赖同步到 livewire 3.8.15 / phpspreadsheet 5.13.0 / guzzle 7.19.1 / tcpdf 6.11.4
- 本机 Composer 全局镜像由索引滞后的阿里云镜像改回官方 `repo.packagist.org`（旧镜像看不到 livewire 3.8.x 与 phpspreadsheet 5.10+，会误判「无修复版」）
- `INSTALL.md` 安全公告章节按实测重写（约束、修复线、tcpdf 例外与理由），安装版本改为 `^2.0`

### Verification

- `php vendor\bin\phpunit`：**146 tests / 588 assertions 全绿**
- `php artisan ebom:demo-check`：八步全部 PASS（含 Code128 + QR 条码渲染，SVG 1821 字节）
- 宿主登录后 `/bom/projects`、`/bom/import`、`/bom/export`、`/bom/projects/2` 均 200；工程 2 导出 PDF 20716 字节、文件头 `%PDF`
- `composer audit`：仅剩已登记放行的 tcpdf medium 一条

---

## [0.4.0] - 2026-12-16

### Added

- `ElectronicsBOM-REQUIREMENTS.md`：对标 InvenTree / ERPNext 等开源方案，新增 FR-BOM-14~17（制造商/MPN 与供应商/SPN、条目高级属性与数量计算、BOM 校验和与健康检查、生效区间/版本锁定与 ECN 影响评估）
- 通用附件（图纸/认证/测试报告）随物料或工程归档；P1 候选清单（变体继承、IPN 自动生成、条码标签、分销商 API、自定义字段/打印模板/多语言）
- `DEV-CHECKLIST.md`：新增 BOM-58~70、E2E-13~14、RED-18；G-12 完备性范围扩至 BOM-70

### Changed

- **命名统一**：Artisan 命令统一为 `ebom:*`，配置为 `config/electronics-bom.php`，发布 tag 为 `ebom-*`，环境变量为 `EBOM_*`；Storage 磁盘/目录统一为 `ebom` / `electronics-bom/specs`
- 需求文档升 v0.4、验收清单升 v1.2；安装/升级文档同步更新命令、配置路径与迁移影响

### Removed

- 变体/BOM 继承、IPN 自动生成、条码标签、分销商 API 导入、自定义字段/打印模板/多语言——列为 P1 或宿主能力，不进 P0

---

## [0.3.0] - 2026-12-16

### Added

- `ElectronicsBOM-REQUIREMENTS.md`：新增「功能边界与集成契约」章节，明确包内 / 宿主 / 接口 / P1 四分边界
- 需求 FR-BOM-13「多级 BOM 结构」；FR-BOM-01/03/04/05/06/08/09/11 补齐状态机、位号校验、替代条件与优先级、层级成本上卷、ECN 审批生效、轻量主数据、反查与版本对比
- `DEV-CHECKLIST.md`：新增 BOM-43~57 完备性验收、INT-11~15 接口契约验收、RED-14~17 边界红线、G-12 完备性门禁

### Changed

- Composer 包名确定为 `electronics-bom/electronics-bom`（旧命名已全部移除）
- 需求文档升 v0.3、验收清单升 v1.1；命令前缀在 0.4.0 统一为 `ebom:*`
- `README.md` 增补功能边界矩阵与集成契约，`INSTALL.md` 补充入站/出站契约，`UPGRADE.md` 增加 0.3.0 迁移影响说明

### Removed

- 企业级物料/供应商主数据治理、内置工作流引擎、跨工程子模块复用、替代料自动选型、汇率自动更新——明确划为宿主职责或 P1，不进 P0

---

## [0.2.0] - 2026-12-16

### Added

- `README.md`：包总览、功能、环境要求、配置与功能开关、命令、DSL 速览、文档索引
- `INSTALL.md`：Laravel 12 宿主集成、安装验证、卸载与常见问题
- `UPGRADE.md`：升级步骤、已发布资源处理、破坏性变更与回滚
- `DEV-CHECKLIST.md`：新增 INT（宿主集成）、PKG（装卸与开关）、REL（发版文档）验收系列；附录 B 改为负载测试记录
- `ElectronicsBOM-REQUIREMENTS.md`：新增形态变更说明、ERP/MES/PM 宿主边界、Livewire + Blade UI 结构、功能开关、服务端许可

### Changed

- 产品定位：由「电源行业研发 BOM 桌面工具（Qt）」改为「电子产品 BOM 管理 Laravel 12 扩展包」
- 交付形态：Qt 静态 exe / 绿色包 → Composer 包；本地 SQLite → 宿主数据库迁移
- UI：Qt Widgets → Livewire + Blade，路由挂到宿主应用
- 文件存储：本地固定路径 → Laravel Storage disk + Web 预览
- 授权：启动校验 + 离线缓存 7 天 → 服务端许可（按宿主实例 / 站点）
- 验收编号：`C / INS / SIM / BOM / E2E / PKG / RED` → `DSL / BOM / INT / PKG / E2E / RED / REL / T / BL`
- 发布门槛：72h 浸泡测试 → 50 并发负载测试；新增安装卸载闭环与功能开关门禁

### Removed

- BMS-Inspector / BMS-Simulator 双产品线相关需求与验收项（串口、协议 DSL、CRC 校验、实时曲线、虚拟串口、真实硬件联调等）
- 多租户 / 多组织权限、自建用户体系、运行时热插拔等包层面不实现项（改由宿主系统或配置开关处理）

---

## [0.1.0] - 文档阶段（桌面需求，未发布）

- 初始需求文档：电源行业研发 BOM、替代料、阶梯报价与成本核算、ECN、规格书归档
- 物料模板 DSL（`.bomtemplate`）v0.1 规范
- 原 DEV-CHECKLIST：BMS 双产品线 + Electronics BOM 统一验收口径

> 该阶段无 Composer 包，无法升级至 0.2.0；需按 `INSTALL.md` 全新安装。
