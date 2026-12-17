# E2E 界面走查报告（2026-12-17）

> 目的：在真实 Laravel 12 宿主上逐条执行 `DEV-CHECKLIST.md` 第 6 章 E2E-01~14，补齐发布门禁中最大的一块空白。
> 环境：Windows 11 + PHP 8.3.37 + Laravel 12 + Livewire 3 + SQLite，`php artisan serve --port=8123`，包版本 0.4.0（走查期间已修复多处缺陷）。

## 1. 走查环境

| 项 | 值 |
| --- | --- |
| 宿主 | `laravel12/`（干净 Laravel 12 副本，`composer require` 方式安装本包） |
| 数据库 | `laravel12/database/database.sqlite`，15 张 `bom_*` 表 |
| 测试账号 | `verify@example.test`（宿主侧临时补的 `/login` 页面，仅走查用） |
| 存储 | `ebom` disk → `storage/app/ebom` |
| 走查数据 | `tests/e2e/fixtures/bom-50-rows.xlsx`（50 行真实电子料，含 MOS/MLCC/电解/电感/连接器）、`IRF3205-datasheet.pdf` |

## 2. 走查中修复的缺陷（已改包内代码）

| # | 现象 | 根因 | 修复 |
| --- | --- | --- | --- |
| 1 | 界面所有按钮无响应，`window.Livewire` 未定义 | 布局只输出 `@stack`，从未输出 `@livewireStyles/@livewireScripts` | `layouts/app.blade.php` 补齐两处指令与 `ebom.css` 条件引用 |
| 2 | 新建工程后详情页 500（`must be of type int, BomProject given`） | 路由 `{project}` 隐式模型绑定与 `mount(int $project)` 冲突 | `ProjectEditor::mount(int\|BomProject $project)` |
| 3 | 导入/导出/健康/对比/反查 5 个页面 500（`MissingLayoutException`） | `render()` 未指定布局，回落到 `components.layouts.app` | 5 处统一 `->layout('electronics-bom::layouts.app')` |
| 4 | 导入/导出按钮永久禁用 | Livewire 3 `wire:model` 默认延迟同步，`@disabled(! $projectId)` 读不到服务端状态 | 门控型下拉/输入改 `wire:model.live` |
| 5 | `C1-C24` 区间位号只入库首段，50 行只进 31 行且无提示 | `DesignatorService` 只接受单一位号正则 | 新增区间正则与 `expand()`（`C1-C24`、`R1~R10`），补零宽度按起始数字位数 |
| 6 | 无 Excel/CSV 导入，仅支持 JSON 粘贴 | 缺文件解析 | `BomImportService::rowsFromFile()` + 表头别名 `HEADER_ALIASES`，导入页支持选文件 |
| 7 | 附件上传报 `Alpine Expression Error: "$wire.upload"`，附件不落库 | `wire:model` 文件输入与二次点击上传按钮的 morph 时序冲突 | 改为「选中文件即入库」（`updatedFile()` → `upload()`） |
| 8 | 替代料组主料与替代料是同一颗（自引用），无法指定主物料 | `AlternateGroup::firstOrCreate(['material_id' => $materialId])` 又把同一物料写成替代项 | 面板拆「主物料 / 替代物料」两个下拉，`updateOrCreate` 去重，新增「切换」动作与列表 |
| 9 | 阶梯报价无供应商/SPN 字段，无法比价 | 组件没有 `supplier_part_id` 维度 | 增加供应商新建、SPN 绑定、报价归属选择、目标数量切换与供应商比价表 |
| 10 | 重复导入同一份 BOM 会重复插入条目 | `BomItem::create` 无去重 | 按「同项目 + 同位号组合」`update`，重复导入只更新 |
| 11 | 询价 Excel 改价后重导入，价格不生效 | 导入不识别价格列 | 表头别名新增 `unit_price/单价/报价单价`，写入该物料通用阶梯价（MOQ 1） |
| 12 | 询价/MPN 双列时料号变空，整表 0 行导入 | `mpn` 被当作 `part_number` 别名，后出现的 MPN 列覆盖料号 | 移除 `mpn` 别名（MPN 是独立字段） |
| 13 | 条目「编辑」按钮无反应 | `ItemEditor` 组件从未挂载到详情页 | 详情页挂载 `ebom-item-editor`，面板补数量、位号、父项、DSL 字段 |
| 14 | 「验证 BOM」点一次仍显示「未验证」，必须点两次 | `validate()` 先比对 checksum，不同就置回 stale | 人工验证即写入当前 checksum 并置 `validated=true`；漂移由发布前 `assertCanPublish()` 判断 |
| 15 | 已发布工程仍可改条目 | 组件未做状态校验（Policy 未被调用） | `ItemEditor::save()` 对 `released` 工程直接拒绝并提示走 ECN |
| 16 | ECN 时间线被 50 条 `BomItem_created` 刷屏 | 无上限 | 时间线限制最近 20 条 |
| 17 | 反查/导出的「层级路径」显示条目 ID | `pathFor()` 返回 `getKey()` | 改为料号路径（`PCB1/U2`），无料号回退 ID |
| 18 | 结构树不体现父子关系，缩进恒为 12px | 模板用 `count(explode('/'))*12`，且按 `parent_id` 分组平铺 | 组件按父子递归展开，`+/-` 折叠，深度缩进 |
| 19 | 无法建立多级 BOM | 无父项设置入口 | `ItemEditor` 增加父项下拉（带位号消歧），保存前 `wouldCycle()` 拒绝成环 |

## 3. 逐条结果

| 编号 | 结果 | 证据 |
| --- | --- | --- |
| E2E-01 | 通过 | 上传 `bom-50-rows.xlsx` → 「成功导入 50 行，失败 0 行」，`bom_items=50`，`C1-C24` 展开为 C1..C24 |
| E2E-02 | 通过 | 主料 U1 + 替代料 U2、`limited`、备注「仅 -20~85℃ 允许使用，导通电阻高 15%」、评审人 1 入库 |
| E2E-03 | 通过 | 3 家供应商 × 3 档（100/1000/10000）；目标 100 → 立讯 820.00 最低，1000 → 6500.00，10000 → 华芯 50000.00；数量 50 提示「未达最小档」 |
| E2E-04 | 通过 | 点「切换」→ 条目 U1 的 `material_id` 32→33，ECN 内容「位号 U1：U1 切换为 U2（替代级别 limited）」 |
| E2E-05 | 通过 | 导出询价 xlsx → 把 U2 单价改 99.99 → 重导入「50 行成功 0 失败」→ 条目数仍 50，`bom_quote_tiers` 通用档更新为 99.99 |
| E2E-06 | 通过 | 附件 `IRF3205-datasheet.pdf` 上传成功并落 `storage/app/ebom/electronics-bom/specs/…`（394 B）；快照已生成（`snapshot id=1`）。**P2 复核**：导出 `bom-archive.zip`（5222 B）解压后含 `bom.json`（122459 B，`project`/`items`/`ecns` 三键、50 条条目），JSON 可直接解析；PDF 结构完整（`%PDF-1.7`…`%%EOF`）。附件目录仅在存在附件时生成 |
| E2E-07 | 通过 | 未登录访问 `/bom` 返回 302 → `/login`；宿主 `AppServiceProvider` 用 `Gate::define('bom.edit', …)` 给 `nogate@example.test` 拒绝后，该用户点「提交申请」返回 403、库里无记录；同一操作换 `verify@example.test` 正常落库。顺带修掉「包内默认 Gate 覆盖宿主定义」的问题（改为宿主已定义则不覆盖） |
| E2E-08 | 通过 | `excel_export=false` + `config:clear` → `/bom/export` 404、菜单项消失；改回 true 后恢复 |
| E2E-09 | 通过 | `ebom:uninstall` 删除全部 15 张表、`ebom:install` 重建（数据清空）、重复 install 幂等 |
| E2E-10 | 通过 | 把 U1 条目挂到 PCB1 下（两级），结构树折叠/展开正确（子级缩进 16px）；PCB1 反向挂到 U1 被拒绝「父项设置会形成环」；成本上卷金额由 `tests/Unit/RollupTest.php` 覆盖，界面未逐一核对数字 |
| E2E-11 | 通过 | 验证 →「提交评审」（状态评审中）→「评审通过并发布」生成快照 `1.0.2`（宿主收到 `BomReleased`）；ECN「发起申请 → 批准 → 标记生效」把版本 `1.0.0`→`1.0.1`→`1.0.2`；已发布状态下改数量被拒「已发布版本的 BOM 为只读」；版本对比 1.0.0 vs 1.0.2 导出 `bom-diff.csv`（`参数变更 / quantity / 1 → 3 / 1.0.0 / 1.0.2`） |
| E2E-12 | 通过 | 反查 U2 得到两条引用，层级路径分别 `PCB1/U2`、`U2`，位号 `U1`、`U2,U3`；宿主 `AppServiceProvider` 监听 `BomReleased` 与 `EcnEffective` 均落日志（`ecn_id:102, version:"1.0.1"`） |
| E2E-13 | 通过 | SPN 可录入并绑定供应商；**P1 补齐后**新增 MPN 面板：新建制造商「英飞凌」→ 为 U2 录 `IRF3205PBF` → 询价/层级导出 MPN 列带出该值（SMT 贴片清单按设计只含位号/料号/封装/数量）；用量 1→3 后 `checksum` 由 `a58f37f8…` 变 `4c561799…`、`validated` 变 0 |
| E2E-14 | 通过 | 健康检查列出缺价/缺规格书/未验证三类问题并导出 `bom-health.csv`（6036 B）；「生效区间与版本」面板保存 `effective_from=2026-12-20`，ECN 指定 2027-01-01 生效后工程版本 `1.0.2`、生效自 2027-01-01，旧快照 `1.0.0-…` 的 `meta.effective_to` 锁到 2026-12-31，版本历史两条均显示「只读锁定」 |

## 4. 遗留缺陷（P1 + P2 已全部修完）

1. ~~**MPN / 制造商录入缺失**~~（已修：新增 `MpnPanel` 面板，支持新建制造商、按 `(物料, MPN)` 去重保存/移除，导出带出 MPN）
2. ~~**ECN 生效动作缺失**~~（已修：`EcnTimeline` 补「发起申请 → 批准 → 标记生效」，版本 patch +1 并派发 `EcnEffective`；待批准记录另补「驳回」）
3. ~~**生效区间与版本锁定缺失**~~（已修：新增 `VersionPanel`，生效起止日可维护、发布后起始日锁定、版本历史标注只读；ECN 日期生效时把旧快照区间锁到生效前一天）
4. ~~**阶段评审缺失**~~（已修：`draft → review → released` 流转，「提交评审」要求已验证，支持驳回；草稿直接发布被拒）
5. ~~**差异清单导出缺失**~~（已修：版本对比页「导出差异清单」输出 CSV，含变更类型/条目/位号/字段/原值/新值/版本）
6. ~~**权限未在组件层强制**~~（已修：新增 `AuthorizesBomActions`，9 个写组件统一 `Gate::denies('bom.edit') → 403`；包内默认 Gate 不再覆盖宿主定义）
7. ~~**ECN 自动记录噪声**~~（已修：`BomObserver` 加请求内合并 + `ecn_auto_log` 三档；实测 3 建 3 删由 6 条降为 2 条，工程台账字段变化不再记录）
8. ~~**`lang/zh_CN/` 为空目录**~~（已修：`lang/{zh_CN,en}/bom.php` 提供工程状态/验证状态/ECN 类型与状态翻译，宿主 `APP_LOCALE=zh_CN` 下页头显示「已发布 / 已验证」、ECN 表显示「条目变更 / 已驳回 / 已生效」）
9. ~~**Composer 安装被安全公告阻断**~~（已修：INSTALL.md 写明 advisory 拦截与 `composer config policy.advisories.block false` 的处理方式）
10. ~~**替代切换后供应商报价不随行**~~（已修：切换后检测替代料是否已有 SPN/阶梯价，缺失时提示「请到阶梯报价面板补录」）
11. ~~**归档包可读性未复核**~~（已复核：ZIP 解压 `bom.json` 122459 B 可解析，50 条条目；E2E-06 转通过）

## 5. 安全基线验收（2026-12-17，0.4.1）

起因：安装时发现 `livewire/livewire`（3.0.0-beta.1 ~ 3.8.2、4.0.0-beta.1 ~ 4.3.3）与 `phpoffice/phpspreadsheet`（4.0.0 ~ 5.9.0）的公告**覆盖 Packagist 上所有已发布版本**，没有可升级的修复版。因此改为逐条切断本包的真实暴露面。

| 项 | 结果 | 证据 |
|---|---|---|
| 移除 `IOFactory::load()` 自动探测 | 通过 | 公告 `PKSA-8cfg-tzhf-fr83`（文件名可控 → SSRF/RCE）依赖它；`grep` 确认源码只剩注释提及，读取改用 `Reader\Xlsx`，写出只用 `Writer\Xlsx` |
| 扩展名白名单 | 通过 | 宿主实测 `.xls` 被拒「仅支持 .xlsx 与 .csv 文件；.xls / .ods 请先另存为 .xlsx。」 |
| 文件头校验 | 通过 | 文本改名 `.xlsx` 报「不是有效的 xlsx 压缩包」；二进制改名 `.csv` 报「内容看起来是二进制文件」 |
| 压缩包结构检查 | 通过 | 宿主把条目上限调 1 后，`b.xlsx` 被拒「内部条目过多（2 个，上限 1）」；解压后累计体积上限默认 50 MB |
| 体积 / 行数上限 | 通过 | 默认 5 MB / 5000 行；`ImportHardeningTest` 两例覆盖，导入页提示已同步 |
| CSV 独立解析 | 通过 | `fgetcsv` + 分隔符自动识别 + 去 BOM，不经过 XML 解析器 |
| 导出路径 | 通过 | 只写 xlsx，不用 HTML writer、不加载外部图片，`SSRF`/`XSS` 类公告在写路径不成立 |
| 剩余风险告知 | 通过 | `INSTALL.md` 写明 Livewire 客户端 DOM XSS 需宿主 CSP 兜底，并在 `livewire ≥ 3.8.3` / `phpspreadsheet ≥ 5.9.1` 后强制移除放行开关 |
| 上游版本盯守 | 通过 | 定时任务「BOM 依赖安全公告周检」每周一 10:17 查 Packagist，命中阈值即报版本与升级清单 |

结论：本包路径上「可达」的公告已全部切断或降级为「需要宿主配合」；剩余风险无法在包内消除，已写入 INSTALL 并在发布说明中标注。测试基线提升到 **76 tests / 282 assertions**。

## 6. 结论

P1 六项（MPN 录入、ECN 生效升版、生效区间与版本锁定、阶段评审、差异清单导出、组件层权限）、P2 四项（ECN 降噪、翻译、INSTALL 说明、报价随行提示）与安全基线（导入路径硬化）已全部收口，E2E-01~14 在真实宿主 `laravel12` 全部转通过。

**发布门禁已清空**，剩余事项只有发布动作本身：`v0.4.0` 与 `v0.4.1` tag 已推送、私有 Git 仓库 VCS 安装已 dry-run 验证；仍需一次真实的第三方干净宿主安装签收（建议同时请一位非开发同事读一遍归档包文案），以及在上游发布修复版后升级依赖、移除 advisory 放行。
