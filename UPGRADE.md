# Electronics BOM 升级与回滚指南

> **当前状态**：P0 文档定稿阶段，包尚未发布。本文描述首个版本起的升级策略与流程。

---

## 1. 版本策略

- 包遵循**语义化版本** `MAJOR.MINOR.PATCH`。
- 依赖约束：Laravel `^12.0`、PHP `^8.2`；跨大版本升级需单独评估。
- `0.x` 阶段：次版本（如 `0.2.0 → 0.3.0`）可能包含破坏性变更，**升级前必须阅读本文的变更说明**。
- 版本记录见 [CHANGELOG.md](CHANGELOG.md)。

---

## 2. 常规升级步骤

```bash
# 1) 备份（数据库 + 规格书磁盘 + 已发布的配置文件）
#    尤其是包表数据：卸载/迁移回滚可能删除数据

# 2) 更新包
composer update electronics-bom/electronics-bom --with-dependencies

# 3) 阅读本文件与 CHANGELOG.md 中的破坏性变更说明

# 4) 执行包内迁移
php artisan migrate

# 5) 清理并重建缓存
php artisan optimize:clear
# 生产环境按需重建
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6) 冒烟验证
php artisan route:list --path=bom
php artisan ebom:dsl:validate resources/templates/mos_n.bomtemplate
```

升级后建议按 [DEV-CHECKLIST.md](DEV-CHECKLIST.md) 的 E2E 系列跑一遍关键闭环：导入真实 BOM → 建替代组 → 阶梯价切换 → ECN 生成 → 导出归档。

### 2.1 0.4.x → 2.0.0（一条命令）

```bash
composer update electronics-bom/electronics-bom --with-dependencies
php artisan vendor:publish --tag=ebom-views --force
php artisan vendor:publish --tag=ebom-assets --force

# 先预检（只报告，不写库）
php artisan ebom:upgrade-v2 --dry-run

# 正式升级：迁移 + 分类种子 + 行号/层级回填 + 历史附件迁移 + 搜索索引重建
php artisan ebom:upgrade-v2

# 端到端八步自检（会留一条 E2E 演示工程，可直接演示亦可删除）
php artisan ebom:demo-check
```

`ebom:upgrade-v2` 幂等，可重复执行；`--skip-documents` / `--skip-search` 可跳过大步骤。v2.0 新增表：
`material_categories`、`brands`、`material_barcodes`、`code_rules`、`part_number_aliases`、`search_logs`、`documents`、
`document_versions`、`document_links`、`material_views`、`settings`、`label_prints`，以及 `bom_items` / `ecn_records` 的增量列。

> 回滚：`php artisan migrate:rollback --step=N` 会删掉上述表的数据（含文档元数据，磁盘文件需自行清理），生产环境务必先备份。

---

## 3. 已发布资源的处理

- 宿主覆盖过的 `config/electronics-bom.php`、Blade 视图、CSS/JS **不会被升级覆盖**。
- 仅当变更说明明确要求时，才执行强制重新发布：

```bash
php artisan vendor:publish --tag=ebom-config --force
php artisan vendor:publish --tag=ebom-views --force
php artisan vendor:publish --tag=ebom-assets --force
php artisan vendor:publish --tag=ebom-templates --force
php artisan vendor:publish --tag=ebom-translations --force
```

> 强制发布会覆盖宿主自定义内容，请先备份并人工合并差异。

---

## 4. 破坏性变更

### 0.4.0 — 命名统一与开源对标补全（文档阶段）

本版本统一了命令与配置命名，并按 InvenTree / ERPNext 等开源方案补齐 BOM 管理功能。

| 变更 | 影响 |
|---|---|
| Artisan 命令统一为 `ebom:*` | 安装/卸载/DSL 校验命令、文档与脚本全部替换；旧别名不承诺保留 |
| 配置文件统一为 `config/electronics-bom.php` | 需重新发布配置并人工合并宿主自定义值；发布 tag 为 `ebom-*` |
| 环境变量统一为 `EBOM_*` | 更新宿主 `.env` 中许可相关变量 |
| Storage 磁盘/目录改为 `ebom` / `electronics-bom/specs` | 迁移或复制已有规格书，避免快照找不到附件 |
| 新增 MPN/制造商、SPN/供应商料号 | 需为已有物料与阶梯价补录标识，否则导出字段为空 |
| 新增条目标记与数量计算字段 | 存量条目默认：非可选、非耗材、损耗沿用原值、准备量 0、取整倍数 1 |
| 新增 BOM 校验和与 `validated` 标记 | 存量 BOM 首次迁移后需人工验证一次才能发布 |
| 新增生效区间与版本锁定 | 存量已发布工程默认 `effective_from=创建日`、`effective_to=空` |
| 新增通用附件与 ECN 影响评估字段 | 迁移不删除历史记录；新字段可为空，按需要补录 |

> 0.3.x 及更早文档使用旧命名，升级到 0.4.0 时必须按 [INSTALL.md](INSTALL.md) 重新发布配置并检查事件监听。

### 0.3.0 — 功能边界重定义（文档阶段）

本版本把 BOM 管理补齐为完整能力，同时明确不越界到 ERP/MES 职责。从 0.2.0 的文档基线升级时需注意：

| 变更 | 影响 |
|---|---|
| 包名定为 `electronics-bom/electronics-bom` | 安装/更新/回滚命令中的旧包名已全部替换 |
| 新增多级 BOM 结构 | 新增父子关系表与层级路径字段；迁移后需为已有平铺 BOM 指定默认层级（包内提供迁移命令） |
| 新增工程状态机 | 存量工程默认置为 `draft`，需人工评审后才能 `released` |
| ECN 增加审批状态与生效方式 | 存量 ECN 默认 `effective`，审批人可为空；不修改历史记录内容 |
| 物料/供应商轻量档案与同步接口 | 已有供应商字符串需映射到轻量供应商记录；重复项按名称合并并提示 |
| 集成契约定型 | 宿主需按新契约监听 BOM 发布 / ECN 生效 / 成本快照事件，并按需提供物料/供应商同步 |
| 边界红线收紧 | 企业级主数据治理、工作流引擎、库存/财务/MRP 明确不由包实现 |

> 0.3.0 阶段使用旧命令前缀；0.4.0 已统一为 `ebom:*`，配置改为 `config/electronics-bom.php`，详见下节。

### 0.2.0 — 形态变更基线（文档阶段）

本版本是设计基线，而非已发布版本；从桌面形态转入 Laravel 包形态时，以下约定与旧文档不同：

| 变更 | 影响 |
|---|---|
| 桌面工具 → Laravel 12 扩展包 | 不再交付 exe / 绿色包；必须安装在 Laravel 12 宿主应用中 |
| 本地 SQLite → 宿主数据库迁移 | 旧桌面工程数据不提供直迁工具，需通过 Excel 导入迁移 |
| 自建账号 → 复用宿主认证 | 不要为 BOM 模块单独建用户表或登录页 |
| 离线 7 天授权 → 服务端许可校验 | 按宿主实例 / 站点授权，不再有离线缓存逻辑 |
| 本地路径 → Storage disk | 规格书路径需重新配置，并按需生成签名 URL |
| 新增功能开关 | 升级后请复核 `config/electronics-bom.php` 的 `features.*` 默认值 |
| 无多租户 | 组织/部门隔离由宿主系统负责，包内不引入租户字段 |

> 0.1.x 为桌面需求文档阶段，没有对应的 Composer 包，无法直接升级；请按 [INSTALL.md](INSTALL.md) 全新安装。

---

## 5. 回滚

```bash
# 回退到上一版本
composer require electronics-bom/electronics-bom:<上一版本号>

# 仅在变更说明允许时回滚迁移（会丢数据，务必先备份）
php artisan migrate:rollback --step=1

php artisan optimize:clear
```

回滚注意事项：

- 若新版本迁移包含**破坏性结构变更或数据转换**，不要直接 `migrate:rollback`，应从备份恢复数据库。
- 回滚包版本后，已强制发布的视图/配置不会自动还原，需从备份恢复。
- 回滚后按第 2 节的冒烟验证步骤确认功能恢复。

---

## 6. 升级前检查清单

- [ ] 已备份宿主数据库与规格书磁盘
- [ ] 已备份宿主自定义的配置文件与视图
- [ ] 已阅读 CHANGELOG.md 与本文的破坏性变更
- [ ] 宿主 Laravel / PHP 版本满足 `^12.0` / `^8.2`
- [ ] 队列 worker 与 Storage disk 正常
- [ ] 已安排升级后的 E2E 冒烟验证
