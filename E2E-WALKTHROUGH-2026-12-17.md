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
| E2E-06 | 部分通过 | 附件 `IRF3205-datasheet.pdf` 上传成功并落 `storage/app/ebom/electronics-bom/specs/…`（394 B）；快照已生成（`snapshot id=1`）。**未验**：归档 PDF/ZIP 可读性（需人工评审） |
| E2E-07 | 部分通过 | 未登录访问 `/bom` 返回 302 → `/login`；**未验**：按角色分配权限后的拒绝（组件层未调用 Policy） |
| E2E-08 | 通过 | `excel_export=false` + `config:clear` → `/bom/export` 404、菜单项消失；改回 true 后恢复 |
| E2E-09 | 通过 | `ebom:uninstall` 删除全部 15 张表、`ebom:install` 重建（数据清空）、重复 install 幂等 |
| E2E-10 | 通过 | 把 U1 条目挂到 PCB1 下（两级），结构树折叠/展开正确（子级缩进 16px）；PCB1 反向挂到 U1 被拒绝「父项设置会形成环」；成本上卷金额由 `tests/Unit/RollupTest.php` 覆盖，界面未逐一核对数字 |
| E2E-11 | 部分通过 | 验证 → 发布（`status=released`）→ 自动快照（宿主收到 `BomReleased{projectId:2,snapshotId:1,version:"1.0.0"}`）→ 已发布状态下改数量被拒「已发布版本的 BOM 为只读」；**P1 补齐后**：ECN「发起申请 → 批准 → 标记生效」把版本 `1.0.0` 升到 `1.0.1`；**未验**：评审环节、差异清单导出 |
| E2E-12 | 通过 | 反查 U2 得到两条引用，层级路径分别 `PCB1/U2`、`U2`，位号 `U1`、`U2,U3`；宿主 `AppServiceProvider` 监听 `BomReleased` 与 `EcnEffective` 均落日志（`ecn_id:102, version:"1.0.1"`） |
| E2E-13 | 通过 | SPN 可录入并绑定供应商；**P1 补齐后**新增 MPN 面板：新建制造商「英飞凌」→ 为 U2 录 `IRF3205PBF` → 询价/层级导出 MPN 列带出该值（SMT 贴片清单按设计只含位号/料号/封装/数量）；用量 1→3 后 `checksum` 由 `a58f37f8…` 变 `4c561799…`、`validated` 变 0 |
| E2E-14 | 部分通过 | 健康检查列出缺价/缺规格书/未验证三类问题并导出 `bom-health.csv`（6036 B）；**未验**：生效区间（`effective_from/to`）与旧版本锁定（无 UI） |

## 4. 遗留缺陷（2026-12-17 晚已修第 1、2 条）

1. ~~**MPN / 制造商录入缺失**~~（已修：新增 `MpnPanel` 面板，支持新建制造商、按 `(物料, MPN)` 去重保存/移除，导出带出 MPN）
2. ~~**ECN 生效动作缺失**~~（已修：`EcnTimeline` 补「发起申请 → 批准 → 标记生效」，版本 patch +1 并派发 `EcnEffective`）
3. **生效区间与版本锁定缺失**：`effective_from/to` 无 UI，无法验证「旧版本引用不受影响」。
4. **阶段评审缺失**：只有 draft/released 两态，没有 review 环节，E2E-11 的「评审」无法执行。
5. **差异清单导出缺失**：`BomCompare` 能对比，但发布版本差异没有导出入口。
6. **权限未在组件层强制**：`Policy` 已定义，`ItemEditor/AlternatePanel/QuotePanel` 等未 `authorize()`，登录用户即可改，E2E-07 过不了。
7. **ECN 自动记录噪声**：每条导入都写 `BomItem_created`，时间线仍会被刷屏（现已截断到 20 条）。
8. **`lang/zh_CN/` 为空目录**：ServiceProvider 仍 `loadTranslationsFrom` 并发布 `ebom-translations` 标签，属空壳。
9. **Composer 安装被安全公告阻断**：`phpspreadsheet ^5.0` 命中 advisory，宿主需 `composer config policy.advisories.block false` 才能装，INSTALL.md 需写明。
10. **替代切换后供应商报价不随行**（新发现）：替代料 U2 的 SPN 与阶梯价记在原主料 U1 上，切换后条目指向 U2，导出 `SPN` 列为空、单价回落到通用档；需在切换时提示「请补录替代料 SPN/报价」。

## 5. 结论

P1 首轮（MPN/制造商录入、ECN 生效升版）已补齐并在真实宿主验证：E2E-12、E2E-13 转为通过，E2E-11 只剩「阶段评审 + 差异清单导出」两项缺口。**发布门禁仍不建议放行**，剩余 P1 为生效区间/版本锁定、阶段评审、差异清单导出、组件层 `authorize()`；P2 为翻译空壳、ECN 噪声、安装策略文档、替代切换报价随行提示。
