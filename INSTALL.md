# Electronics BOM 安装与宿主集成指南

> **当前状态**：P0 文档定稿阶段，包尚未发布。以下为首个版本的目标集成流程。
> 包名：`electronics-bom/electronics-bom`；适用宿主：Laravel 12 的 ERP / MES / PM 等企业管理应用。

---

## 1. 前置条件

- [ ] PHP `^8.2`，Laravel `^12.0`，`composer` 可用
- [ ] 宿主数据库连接正常，且具备执行 migration 的权限
- [ ] 宿主已配置队列驱动（`database` / `redis` 等；仅本地同步驱动不适合大批量导出）
- [ ] 宿主已配置文件系统磁盘，用于存放规格书 PDF（建议私有磁盘 + 签名 URL）
- [ ] 宿主已有用户/角色/权限体系；本包**不创建用户表、不提供登录页**
- [ ] 已备份宿主数据库（卸载会回滚包内迁移）

---

## 2. 安装

> 本包**未上架 Packagist**，通过私有 Git 仓库（VCS）安装。需要安装方对 `github.com/yadxin789/electronics-bom` 有读取权限。
> 已发布版本：`v0.4.0`（`main` 分支最新提交同版本内容）。

**第 1 步：声明仓库**

```bash
composer config repositories.electronics-bom vcs https://github.com/yadxin789/electronics-bom.git
```

私有仓库也可用 SSH：`git@github.com:yadxin789/electronics-bom.git`（本机已配 deploy key 时更省事，免去 token）。

**第 2 步：安装指定版本**

```bash
composer require electronics-bom/electronics-bom:^0.4
```

只写 `^0.4` 时 Composer 只认 `v0.4.x` 这类 tag；想跟随 `main` 最新提交用 `dev-main`（不推荐用于生产，版本不可追溯）。

**第 3 步（CI / 部署机）：无交互认证**

服务器上没有浏览器登录能力时，用只读 token 走环境变量，不要写进 `composer.json`：

```bash
export COMPOSER_AUTH='{"github-oauth":{"github.com":"ghp_xxxxxxxx"}}'
composer install --no-dev --prefer-dist
```

GitHub 的细粒度 token 只需该仓库 `Contents: Read` 权限。凭据也可写在部署机 `~/.composer/auth.json`，注意文件权限 600 且不要入库。

> **安全公告拦截（必读，否则装不上）**：Composer 2.7+ 默认按 advisory 阻断安装。实测 2026-12-17（Composer 2.11.3）：
>
> | 包 | 命中范围（含已发布的最新版） | 影响本包的位置 | 现状 |
> |---|---|---|---|
> | `livewire/livewire ^3.0` | 3.0.0-beta.1 ~ 3.8.2、4.0.0-beta.1 ~ 4.3.3（Packagist 当前最新为 3.7.1，几乎全命中） | 全部界面交互 | 上游未发布修复版，只能放行 + 宿主侧加 CSP |
> | `phpoffice/phpspreadsheet ^5.0` | 4.0.0 ~ 5.9.0（当前最新 5.3.0） | 导出写 xlsx、导入读 xlsx | 上游未发布修复版；本包已按「只读 xlsx / 只写 xlsx」收窄暴露面，见下 |
>
> 不放开策略时 `composer require` 会报 `Your requirements could not be resolved ... affected by security advisories`。宿主确认可接受后二选一：
>
> ```bash
> # 方式一：整体关闭公告拦截（最省事，风险面最大）
> composer config policy.advisories.block false
>
> # 方式二：只放过这两条链路的公告，其他依赖仍然拦截
> composer config policy.advisories.ignore-id PKSA-8cfg-tzhf-fr83   # 其余 ID 按提示逐个添加
> ```
>
> **本包对这两条链路做了什么**（`0.4.1` 起）：
>
> - 导入是唯一接收外部文件的入口，已改为「只认 `.xlsx` / `.csv` + 校验文件头 + 不走 `IOFactory::load()` 自动探测」。公告里最严重的一条（`PKSA-8cfg-tzhf-fr83`，`IOFactory::load` 文件名可控导致 SSRF/RCE）不再可达；ODS / XLS / Gnumeric / SpreadsheetML 读取器也全部不再被打开。
> - 导入额外限制体积、解压后体积、zip 条目数与数据行数（见下表），覆盖 `DoS` 类公告的触发条件。
> - 导出只写 xlsx，不调用 HTML writer、不读外部图片，`XSS`/`SSRF` 类公告在本包路径上不成立。
>
> 剩余风险：`livewire` 的 DOM XSS 公告在客户端触发，包内无法修补。公网部署请在宿主加 `Content-Security-Policy`（禁止 inline script，或至少限制 `script-src`）并只对内部账号开放；上游发布 3.8.3+ / 4.3.4+ 后应立刻升级并移除本包的放行开关。
>
> **导入限制可调**（`config/electronics-bom.php`，均有 env 覆盖）：
>
> | 配置 | 默认 | 说明 |
> |---|---|---|
> | `import.max_bytes` | 5 MB | 单文件体积上限（`EBOM_IMPORT_MAX_BYTES`） |
> | `import.max_rows` | 5000 | 数据行上限，超出整份拒绝（`EBOM_IMPORT_MAX_ROWS`） |
> | `import.max_uncompressed_bytes` | 50 MB | xlsx 解压后累计体积上限（`EBOM_IMPORT_MAX_UNZIPPED`） |
> | `import.max_zip_entries` | 2000 | xlsx 内部条目数上限（`EBOM_IMPORT_MAX_ENTRIES`） |

**本地开发时的替代写法**（不联网、改包即时生效）：

```json
{
  "repositories": [
    { "type": "path", "url": "../BOM管理", "options": { "symlink": true } }
  ]
}
```

`composer require electronics-bom/electronics-bom:@dev` 即可，包目录里的改动立刻反映到宿主。

Laravel 会自动发现包的 ServiceProvider。若宿主关闭了包自动发现，请按包内提示在 `config/app.php` 中手工注册 ServiceProvider，然后继续。

执行安装命令：

```bash
php artisan ebom:install
```

`ebom:install` 会完成：

| 动作 | 说明 |
|---|---|
| 发布配置 | `config/electronics-bom.php` |
| 执行迁移 | 创建包内表，使用可配置的连接与表前缀 |
| 发布模板 | ≥5 套内置 `.bomtemplate` 到 `resources/templates`（或配置目录） |
| 发布资源 | Blade 视图、CSS/JS 到宿主资源目录 |

如需手工控制，可分别执行：

```bash
php artisan vendor:publish --tag=ebom-config
php artisan vendor:publish --tag=ebom-templates
php artisan vendor:publish --tag=ebom-views
php artisan vendor:publish --tag=ebom-assets
php artisan vendor:publish --tag=ebom-translations
php artisan migrate
```

> 安装命令是幂等的：重复执行不会重复发布或重复建表。

---

## 3. 配置

编辑 `config/electronics-bom.php`：

```php
'route' => ['prefix' => env('EBOM_ROUTE_PREFIX', 'bom')],
'database' => ['connection' => null, 'table_prefix' => 'bom_'],
'storage' => ['disk' => 'ebom', 'path' => 'electronics-bom/specs'],
'queue' => ['connection' => null],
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
```

环境变量示例（`.env`）：

```dotenv
EBOM_LICENSE_ENDPOINT=https://license.example.com
EBOM_LICENSE_KEY=your-site-key
```

- `route.prefix`：与宿主已有路由冲突时修改，例如改为 `rd-bom`。
- `database.table_prefix`：避免与宿主表名冲突；修改后需重新执行迁移（新安装场景）。
- `features.*`：关闭后对应菜单、路由与 Livewire 组件均不注册，数据不写入。

配置变更后：

```bash
php artisan config:clear
# 生产环境
php artisan config:cache
```

---

## 4. 文件存储（规格书 PDF）

规格书统一走 Laravel Storage，不写死本地路径：

```php
// config/filesystems.php
'disks' => [
    'ebom' => [
        'driver' => 'local',
        'root' => storage_path('app/ebom'),
        'visibility' => 'private',
    ],
],
```

然后在 `config/electronics-bom.php` 中设置 `'storage' => ['disk' => 'ebom', 'path' => 'electronics-bom/specs']`。

- Web 预览使用**签名 URL**，不要把规格书目录直接暴露到 `public`。
- 快照导出时按 BOM 用量打包该 BOM 用到的全部 PDF。
- 卸载前请确认是否需要保留这些文件（见第 8 节）。

---

## 5. 队列（大数据量导出）

```dotenv
QUEUE_CONNECTION=database
```

启动宿主的队列消费者（按宿主已有部署方式运行，例如 Supervisor）：

```bash
php artisan queue:work
```

未配置队列时，小数据量导出仍可使用；大批量导出会进入队列，需保证 worker 在线。

---

## 6. 权限对接

1. 在宿主系统中创建角色并分配权限，例如 `bom.view` / `bom.create` / `bom.edit` / `bom.delete` / `bom.snapshot` / `bom.export`。
2. 包只定义 Gate / Policy，权限的授予与回收完全在宿主完成。
3. 未授权用户访问 BOM 路由时，由宿主的 `auth` 中间件接管（跳转宿主登录页或返回 403）。
4. **组件层已强制校验**：`ProjectEditor`、`ItemEditor`、`AlternatePanel`、`QuotePanel`、`MpnPanel`、`AttachmentPanel`、`ImportWizard`、`VersionPanel`、`EcnTimeline` 的写操作前统一 `Gate::denies('bom.edit')` → 403（`snapshot` 走 `bom.snapshot`）。宿主只需在自己的 ServiceProvider 里 `Gate::define('bom.edit', ...)` 就能按角色拒绝，包内默认定义**不会覆盖**宿主已定义的 Gate。
5. 本包数据没有租户维度；组织/部门级隔离由宿主系统的权限与数据范围决定。

**ECN 自动留痕粒度**（`config/electronics-bom.php` 的 `ecn_auto_log`）：

| 取值 | 行为 | 适用 |
|---|---|---|
| `summary`（默认） | 同一请求内同类自动记录合并为一条（内容标注「本页合并 N 次」）；仅验证状态/校验和/生效区间变化不记录 | 日常使用，避免导入 50 条刷屏 |
| `full` | 每次模型变更各写一条 | 审厂要求最细留痕 |
| `off` | 只保留人工发起的 ECN | 静默试用 |

**数据同步与事件契约**（详见 `ElectronicsBOM-REQUIREMENTS.md` 第五章）：

- 入站：物料主数据、制造商/MPN、供应商/SPN、项目标识按外部 ID 幂等同步；宿主审批流结果回推 ECN 状态
- 出站：监听 BOM 发布 / ECN 生效 / 成本快照事件，载荷只含 ID 与版本号
- 不做：企业级物料/供应商主数据治理、库存、财务、MRP、工单、多租户，均由宿主承担

---

## 7. 验证安装

```bash
php artisan route:list --path=bom
php artisan ebom:dsl:validate resources/templates/mos_n.bomtemplate
```

浏览器验证（对应 `DEV-CHECKLIST.md` 的 INT / PKG / E2E 系列）：

- [ ] 访问 `/bom`，未登录时跳转宿主登录页
- [ ] 登录后可见工程列表，导入一份真实 BOM 并可算出成本
- [ ] 关闭 `features.alternates` 并刷新配置缓存后，替代料菜单消失、路由 404
- [ ] 宿主应用其他模块访问正常（包未污染宿主路由与资源）

---

## 8. 卸载

```bash
php artisan ebom:uninstall
composer remove electronics-bom/electronics-bom
```

> **注意**：`ebom:uninstall` 默认回滚包内迁移，会**删除全部包表数据**（BOM 工程、条目、物料、供应商、MPN、报价、ECN、快照元数据、附件记录），属于不可逆操作。执行前请备份数据库；如需保留，请先导出归档 ZIP 或询价 Excel，再执行卸载。
> 规格书 PDF 等文件默认保留，需手工清理时请确认没有快照引用。

卸载后应确认：

- 宿主应用首页与原有路由正常
- `route:list` 中无残留 BOM 路由
- 已发布的包视图/配置/资源已移除
- `composer remove` 后无遗留类、命令或计划任务报错

---

## 9. 常见问题

| 现象 | 排查 |
|---|---|
| 访问 `/bom` 404 | 检查 `route.prefix`；执行 `php artisan route:clear` |
| 配置改了不生效 | 执行 `config:clear`；生产环境重建 `config:cache` |
| 权限被拒 | 在宿主角色管理中分配 `bom.*` 权限 |
| 导出一直排队 | 检查队列 worker 是否在线、队列连接是否正确 |
| 迁移报表名冲突 | 调整 `database.table_prefix` 后重新安装 |
| 规格书预览打不开 | 检查 Storage disk、目录权限与签名 URL 的有效期 |
