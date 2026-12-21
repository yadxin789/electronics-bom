# Electronics BOM — 电子产品 BOM 管理（Laravel 12 扩展包）

> **当前状态**：P0 文档定稿阶段，Composer 包尚未发布。本文描述的命令与配置项是首个版本的目标接口。
> **包名**：`electronics-bom/electronics-bom`

Electronics BOM 是面向电子产品的研发 BOM 管理扩展包，覆盖多级 BOM 结构、物料模板 DSL、替代料、阶梯报价与层级成本上卷、ECN 审批与生效、反查与版本对比、规格书归档。它**安装在 ERP / MES / PM 等 Laravel 12 企业管理应用内部**，不是独立应用：复用宿主的认证与权限，不自建用户体系，不做多租户。

---

## 功能

- **BOM 工程与状态机**：创建、复制、草稿/评审/发布/归档流转、只读快照归档（清单 + 规格书 + ECN）
- **多级 BOM 结构**：整机 → 模块/单板 → 元器件，层级路径、展开/折叠、循环引用检测
- **标识与料号**：制造商轻量档案 + MPN、供应商料号 SPN/SKU，阶梯价绑定「供应商 + SPN」
- **物料模板 DSL**：`.bomtemplate` 定义品类字段与校验规则，Livewire 表单按模板动态渲染
- **物料条目与位号**：料号、封装、多值位号、数量、单位、损耗系数、生命周期状态、电气参数；规格书 PDF 经 Storage 上传与 Web 预览
- **条目高级属性**：可选 / 耗材 / 继承 / 不计成本 / 询价隐藏 / 行备注；准备量、取整倍数、裁切件数参与需求量计算
- **替代料组**（核心）：主/备料标记、`full` / `limited` 等级、优先级、适用条件、评审记录；切换主物料自动生成 ECN
- **阶梯报价与成本**：多供应商阶梯价、按目标采购数量匹配、缺价不计 0、**子件成本逐级上卷到整机**、成本明细导出
- **ECN 审批与生效**：状态 `draft/pending/approved/rejected/effective`，生效方式（立即/日期/批次），影响评估与旧料处置意见，只可追加不可删除
- **BOM 校验与健康检查**：条目字段参与校验和，变更后需重新验证；快照完整性校验；缺价/禁用料/位号冲突等问题清单可导出
- **物料/供应商轻量档案**：跨工程复用、查重、生命周期提示；企业主数据由宿主同步
- **查询与对比**：多维筛选、按物料反查（工程/父项/位号）、任选两快照做差异对比
- **生效区间与版本锁定**：`effective_from/effective_to`，宿主锁定旧版本引用，新版本不改写历史单据
- **通用附件**：图纸、认证、测试报告挂到物料或工程，随快照归档
- **六类子表**：电子料 / 塑胶料 / 五金料 / 部件料 / 辅料 / 包装料，各自独立表头，同一工程内并列成完整产品 BOM
- **多 EDA 并集表头**：电子料表头为 Altium / KiCad / OrCAD-Allegro / PADS / 立创EDA / Xpedition 字段并集，导入任一家的 BOM 自动识别来源并逐列对位，对不上的列留空，认不出的列原样保留
- **导入导出**：多 EDA BOM / 标准模板导入，询价 Excel / 六表 Excel / SMT 贴片清单 / 层级展开 BOM / 归档 PDF 导出
- **可装卸**：Composer 安装/卸载 + `config/electronics-bom.php` 配置级功能开关（非运行时热插拔）

---

## BOM 表结构（v2.1 起）

实际生产的电子产品 BOM 由六张独立表头的子表组成，用同一工程（产品编号）关联，编辑器内以六个页签切换：

| 子表 | category | 主要字段 |
|---|---|---|
| 电子料 | `electronic` | 位号、名称/值、封装、规格、数据手册、器件类型、库参考、原理图页、数量、贴装方式、装配面、制造商、MPN、供应商料号…（24 列并集） |
| 塑胶料 | `plastic` | 描述、图号、版本、材料、颜色、表面处理、模具号、穴数、单重、外形尺寸、公差 |
| 五金料 | `hardware` | 描述、图号、版本、材质、料厚、表面处理、加工工艺、尺寸、公差、单重 |
| 部件料 | `assembly` | 型号、规格、组成、供应商 |
| 辅料 | `auxiliary` | 辅料类型、规格、品牌、用量 |
| 包装料 | `packaging` | 包装类型、尺寸、材质、印刷内容 |

字段字典在 `config/bom-categories.php`；列名别名与识别特征分两套：PCB 软件在 `config/bom-eda-profiles.php`，结构设计软件在 `config/bom-cad-profiles.php`。新增一款软件只需加一个 profile，`import_family` 决定该子表用哪套档案。

**电子料表头的并集原则**：封装（Footprint）与规格（Description）始终是两列，不合并；所有列允许为空；导入时按表头特征自动判定来源工具（`auto` 亦可在界面手动指定），未映射列写入该行 `attrs.extras` 不丢数据。

**导入自动归类**：软件导出的 BOM 没有本厂分类，导入时按名称 / 规格 / 封装 / MPN 的关键词猜一个小类：电子料 `TPS54331 降压转换器` → 电源 IC、`SS34 肖特基` → 肖特基；塑胶件 `上壳 黑色磨砂` → 面壳、`下壳…散热窗` → 底壳、`导光柱` → 导光板；五金 `机牙螺丝` → 螺丝、`铝挤散热器` → 散热器；部件、辅料、包装同样有规则（锡膏、扎带、彩盒、说明书、外箱…）。六类共 106 条规则在 `config/bom-material-rules.php`，自上而下匹配、命中即用，猜不到才落大类默认小类。要调归类顺序或加关键词改这个文件即可，无需改代码。中英文描述都认（`Upper housing`、`Bottom cover`、`Light guide`）。

**认不出的行可手工指定**：预览列映射后，向导会把每一行连同自动判断结果显示成表格，判不出的行标红「未识别」，右侧下拉可直接选该子表下的任一小类（如塑胶件选「面壳 / 底壳 / 导光板」），选择随导入生效、优先于关键词规则；「清除手工指定」可一键回到全自动。

**塑胶 / 五金同理**：表头是 SolidWorks、PTC Creo、Siemens NX、Autodesk Inventor、CATIA、AutoCAD、FreeCAD 的字段并集，零件号、名称、描述、图号、版本、材料、颜色、表面处理、料厚、模具号、穴数、单重、尺寸、公差、工艺都能整列导入。

---

## 功能边界

BOM 管理本身做完备，企业级主数据与业务执行留在宿主系统。

| 领域 | 包内（P0） | 宿主负责 |
|---|---|---|
| 用户与权限 | Gate / Policy | 用户、角色、组织、登录、授权 |
| 物料主数据 | 轻量物料档案 | 编码规则、主数据治理、同步 |
| 供应商 | 询价记录与阶梯价 | 供应商主数据、准入、对账 |
| BOM 结构 | 多级结构、位号、用量 | 项目/产品主数据 |
| 版本与变更 | 状态机、快照、ECN 与审批状态 | 审批流引擎（结果回推） |
| 成本 | 阶梯价、损耗、层级上卷 | 财务结转、汇率主数据 |
| 库存 / 采购 / 工单 / MRP | 不实现 | 全部 |
| 多租户 / 多组织 | 不实现 | 组织隔离与数据范围 |

**集成契约**：入站接收物料/供应商同步、项目标识、审批结果回推、许可状态；出站发布 BOM 发布 / ECN 生效 / 成本快照事件与归档索引。事件载荷只带 ID 与版本号，同步接口必须幂等。详见 `ElectronicsBOM-REQUIREMENTS.md` 第五章。

---

## 环境要求

| 项 | 要求 |
|---|---|
| PHP | `^8.2` |
| Laravel | `^12.0` |
| 数据库 | 宿主已配置数据库连接与迁移权限 |
| 队列 | 宿主已配置队列驱动（大数据量导出使用） |
| 文件 | 宿主已配置 Storage disk（存放规格书 PDF，建议私有磁盘 + 签名 URL） |
| 认证 | 宿主已有用户、角色与权限体系 |

---

## 快速开始

> 当前包尚未发布到 Packagist/私有仓库；以下命令为发布后的安装方式。

```bash
composer require electronics-bom/electronics-bom:^0.4
php artisan ebom:install
```

安装后访问宿主应用的 `/bom`（前缀可配置）。完整集成步骤见 [INSTALL.md](INSTALL.md)。

---

## 配置

安装命令会发布 `config/electronics-bom.php`。关键配置项：

```php
return [
    'route' => [
        'prefix' => env('EBOM_ROUTE_PREFIX', 'bom'), // BOM 模块路由前缀，避免与宿主路由冲突
    ],

    'database' => [
        'connection' => null,       // null 表示使用宿主默认连接
        'table_prefix' => 'bom_',   // 包内表名前缀，可改
    ],

    'storage' => [
        'disk' => 'ebom',           // 规格书 PDF 存放磁盘
        'path' => 'electronics-bom/specs', // 磁盘内目录
    ],

    'queue' => [
        'connection' => null,       // null 表示使用宿主默认队列驱动
    ],

    'license' => [
        'endpoint' => env('EBOM_LICENSE_ENDPOINT'),
        'key' => env('EBOM_LICENSE_KEY'),
    ],

    'features' => [
        'alternates' => true,
        'ecn' => true,
        'specs' => true,
        'quotes' => true,
        'material_library' => true,
        'excel_export' => true,
    ],
];
```

### 功能开关

| 开关 | 关闭后的行为 |
|---|---|
| `alternates` | 不注册替代料组路由、菜单与 Livewire 组件 |
| `ecn` | 不写 ECN、不展示变更记录面板 |
| `specs` | 不上传/预览规格书、不打包规格书 |
| `quotes` | 不显示阶梯报价与成本核算 |
| `material_library` | 不开放物料库复用与同步 |
| `excel_export` | 不开放 Excel/PDF 导出 |

> 关闭功能通过配置实现，变更后需执行 `php artisan config:clear`（生产环境再 `config:cache`）。这**不是**运行时热插拔。

---

## 路由与权限

- 路由统一挂在可配置前缀下（默认 `/bom`），中间件复用宿主的 `auth`。
- 包只定义 Gate / Policy（如 `bom.view` / `bom.edit` / `bom.delete` / `bom.snapshot` / `bom.export`）；**用户、角色与授权全部由宿主系统管理**。
- 按契约发布 BOM 发布 / ECN 生效 / 成本快照事件，宿主可监听并对接自有流程；入站接收物料/供应商同步与审批结果回推。
- 包不做多租户；数据归属与组织隔离由宿主 ERP/MES/PM 负责。

### 页面地图（v2.0）

| 路径 | 页面 |
|---|---|
| `/bom` | 工作台（KPI / 六大类分布 / 最近工程与文档） |
| `/bom/projects`、`/bom/projects/{id}` | BOM 工程列表、三区编辑器 |
| `/bom/projects/{id}/timeline` | 版本时间轴（快照 + ECN 合并倒序） |
| `/bom/materials`、`/bom/materials/{id}` | 物料列表（可筛选）、物料详情（六页签） |
| `/bom/categories`、`/bom/coding` | 分类管理、料号编码规则 |
| `/bom/documents` | 文档中心（多版本 / 回收站 / 打包下载） |
| `/bom/ecn`、`/bom/ecn/{id}` | 变更中心、变更单详情（审批 / 影响评估 / 生效方式） |
| `/bom/compare?from=&to=` | 版本差异对比（三色 + 导出差异清单） |
| `/bom/labels?materials=1,2` | 标签打印（70×50 / 50×30 / 40×30，Code128 + QR） |
| `/bom/exports` | 导出中心（9 种模板 × 可选列 × xlsx/csv） |
| `/bom/settings` | 系统设置（存储上限 / 搜索驱动 / 标签默认值 / 功能开关） |

审批回推：`POST /bom/ecn/{id}/decision`（body `status` / `note` / `approver_id`）。宿主登录用户需 `bom.ecn.approve`；服务端调用可改用 HMAC 签名——请求体原文用 `EBOM_ECN_WEBHOOK_SECRET` 做 SHA-256 HMAC，放入 `X-EBOM-Signature` 头。`GET /bom/ecn/{id}/status` 返回当前状态与可流转目标。

### 能力清单（Gate）

默认只要求登录；宿主可在自己的 `AuthServiceProvider` 里按角色重定义同名 Gate（包不会覆盖已存在的定义）。

| 能力 | 覆盖操作 | 默认 |
|---|---|---|
| `bom.view` / `bom.create` / `bom.edit` / `bom.delete` | 工程与条目读写删 | 登录即可 |
| `bom.snapshot` / `bom.export` | 生成快照 / 导出（含导出中心） | 登录即可 |
| `bom.material.create` / `bom.material.edit` / `bom.material.delete` | 物料主数据维护 | 登录即可 |
| `bom.document.upload` / `bom.document.delete` | 文档上传 / 作废 | 登录即可 |
| `bom.document.confidential` / `bom.document.secret` | 查看机密 / 绝密文档 | **拒绝**（负责人、上传人例外） |
| `bom.ecn.approve` | 批准 / 驳回 / 生效、审批回推 | 登录即可 |
| `bom.label.print` | 标签打印 | 登录即可 |
| `bom.settings.manage` | 保存系统设置 | 登录即可 |

### 设置项（`/bom/settings`，落库覆盖 config）

`documents.max_mb`、`documents.retention_days`、`search.driver`（auto/fts/like）、`labels.default_template`、`labels.copies`、`labels.auto_print`、`features.*`（六项开关）。保存后 Provider 在 boot 时覆盖运行时配置，下一次请求生效。

---

## Artisan 命令

| 命令 | 用途 |
|---|---|
| `php artisan ebom:install` | 发布配置/模板/视图资源并执行迁移（幂等） |
| `php artisan ebom:uninstall` | 回滚迁移、清理已发布资源与配置 |
| `php artisan ebom:dsl:validate {file}` | 脱离 UI 校验 `.bomtemplate` 文件 |
| `php artisan ebom:upgrade-v2 [--dry-run]` | 0.4.x → 2.0 升级：迁移、分类种子、行号回填、附件迁移、索引重建（幂等） |
| `php artisan ebom:demo-check` | 端到端八步自检（分类/取号/建 BOM/校验/成本/发布快照/换料 ECN/文档与标签搜索） |
| `php artisan ebom:seed-categories` | 写入 6 大类 / 38 中类 / 115 小类分类目录（幂等） |
| `php artisan ebom:demo-data [--project=] [--name=] [--reset]` | 建/复用六表示范工程并写入 44 行虚拟演示数据（电子 18 / 塑胶 6 / 五金 5 / 部件 4 / 辅料 5 / 包装 6） |
| `php artisan ebom:search-rebuild` / `ebom:search-benchmark` | 重建全文索引 / 2 万物料压测 P50·P95 |
| `php artisan ebom:migrate-documents` / `ebom:documents-purge` | 历史附件迁移 / 回收站物理清理 |

---

## 模板 DSL 速览

模板与数据分离：新增器件品类只新增一份 DSL，不改代码。内置模板随包发布，用户自定义模板存数据库且优先级更高。

```json
{
  "$schema": "https://example.com/ebom/dsl/template/v1.schema.json",
  "name": "N沟道功率MOSFET",
  "categoryKey": "mos_n",
  "version": "1.0.0",
  "fields": [
    {
      "fieldId": "vds",
      "label": "Vds耐压",
      "type": "number",
      "unit": "V",
      "required": true,
      "min": 0,
      "max": 2000,
      "warnLow": 20,
      "warnHigh": 1500,
      "hint": "建议工作电压 ≤ Vds/1.5"
    }
  ],
  "meta": { "defaultSupplier": "", "sortOrder": 10 }
}
```

完整规范见 [ElectronicsBOM-REQUIREMENTS.md](ElectronicsBOM-REQUIREMENTS.md) 第九章（内嵌 `Electronics BOM-TEMPLATE-DSL.md`）。

---

## 文档索引

| 文档 | 内容 |
|---|---|
| [ElectronicsBOM-REQUIREMENTS.md](ElectronicsBOM-REQUIREMENTS.md) | 需求规格与 DSL 规范（P0 唯一需求口径） |
| [DEV-CHECKLIST.md](DEV-CHECKLIST.md) | 验收清单（P0 唯一验收口径） |
| [INSTALL.md](INSTALL.md) | 宿主集成、安装与卸载 |
| [UPGRADE.md](UPGRADE.md) | 升级、迁移与回滚 |
| [CHANGELOG.md](CHANGELOG.md) | 版本变更记录 |

---

## 明确不做

仓库进销存、生产工单、财务对账、MRP、EDA 实时双向同步、多租户/多组织权限、自建用户体系、运行时热插拔；企业级物料/供应商主数据治理、内置工作流引擎、跨工程子模块复用、替代料自动选型、物料变体继承、IPN 自动生成、条码标签、分销商 API 导入。完整红线见 `DEV-CHECKLIST.md` §7。

## 授权

商业许可，按宿主实例 / 站点授权（用户账号由宿主系统管理）。具体条款与许可文件见 [LICENSE.md](LICENSE.md)。

---

## 实施进度

代码实施按 [IMPLEMENTATION-TASKS.md](IMPLEMENTATION-TASKS.md) 的 126 个最小任务顺序执行（A 骨架 → B 迁移模型 → C DSL → D 业务服务 → E UI → F 集成 → G 测试 → H 发布）。当前状态：A 阶段进行中；Composer 依赖安装与 PHPUnit 需在具备 Composer 的环境执行。
