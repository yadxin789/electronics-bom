# v2.0 性能与安全自查（T610）

> 自查对象：`electronics-bom/electronics-bom` v2.0.0 包代码 + 宿主 `E:\BOM管理\laravel12`（Laravel 12 / PHP 8.3 / SQLite）。
> 结论：**未发现高危项**；有 3 项需要宿主配合的残留风险，列在第 6 节。

## 1. 越权与权限

| 检查点 | 实现 | 验证 |
|---|---|---|
| 页面级 | 全部路由挂宿主 `auth` 中间件；组件写操作前调用 `authorizeBom()` 过 Gate | 未登录访问 302 到登录页；权限门拒绝时数据不落库 |
| 工程只读 | `BomRowsService::saveBatch/updateCell/deleteRows` 对 `isReadOnly()` 工程抛异常；`BomSnapshot::save/delete` 同样拦截 | `ProjectLifecycleTest`、`EcnWorkflowTest`（生效后改旧快照被拒） |
| 文档密级 | `DocumentService::canAccess()` 按密级 Gate 判定，负责人/上传人例外；下载与预览同一条判定 | `DocumentCenterTest`（机密文件无权限 403） |
| 设置 | `Settings::save()` 要求 `bom.settings.manage`，且 `SettingService` 只接受白名单键 | `LabelExportSettingsTest::test_settings_save_requires_manage_gate`、`test_settings_reject_invalid_values_and_unknown_keys` |
| 标签打印 | `LabelPrinter::print()` 要求 `bom.label.print` | `LabelExportSettingsTest::test_label_print_is_blocked_without_gate` |
| 审批回推 | `POST /bom/ecn/{id}/decision` 二选一放行：登录用户 + `bom.ecn.approve`，或 HMAC 签名 | `EcnWorkflowTest`（无签名 403 / 非法流转 422 / 正确签名 200） |
| IDOR | 所有模型路由用隐式绑定；文档下载先查 `canAccess`，快照归档按快照 ID 且先校验校验和 | 手工走查 + `SnapshotTest` |

## 2. 上传与文件

- 文档上传：扩展名白名单 + 单文件上限（默认 50 MB，可在设置页调，上限 512 MB）+ 存储盘 `private`，不落 public 目录。
- 导入：只认 `.xlsx` / `.csv`，`.xls` / `.ods` 明确拒绝；xlsx 走 `Reader\Xlsx` + `setReadDataOnly`，不走 `IOFactory` 自动探测（规避 SSRF/RCE 面）；校验文件头、压缩包条目数、解压后累计体积、行数上限。
- 路径穿越：文件名不参与磁盘路径（随机名 + 年月目录），下载名走响应头；归档 zip 落在包自己的 `storage/app/.../snapshots`。
- 已知：宿主若把 `ebom` 盘配成 public，密级只防界面不防直链——INSTALL 已注明必须 private。

## 3. 注入与输出

- 数据访问全部走 Eloquent / 查询构造器绑定，搜索关键词只进 `where like ?` 与 FTS `MATCH ?`，无字符串拼接 SQL。
- Blade 默认转义；仅条码 SVG 与少数图标用 `{!! !!}`，其中 SVG 由 TCPDF 在本进程生成（输入只用于编码，不反射 HTML）。
- 导出的 CSV/Excel 单元格统一按字符串写入，避免 `=cmd` 公式注入。
- 富文本：本包不存 HTML 正文（文档只存文件 + 元数据），无 XSS 落点。

## 4. 数据完整性

- 快照双层校验：`checksum` 校验“与当前 BOM 是否一致”，`meta.items_checksum` 校验“快照自身是否被改过”。
- 对比与差异导出前先 `verifyIntegrity()`，失败直接拒绝并给出原因。
- ECN 状态机终态不可逆，非法流转抛 `LogicException`，服务层直接调用也拦（`EcnWorkflowTest`）。

## 5. 性能

| 场景 | 结果 | 目标 |
|---|---|---|
| 2 万物料关键字搜索（SQLite FTS5） | P50 12.6–55.3 ms，P95 ≤ 56.2 ms | ≤ 300 ms |
| 50 行 BOM 编辑器保存/重排 | 单请求 < 200 ms（本地 SQLite） | 可接受 |
| 导出中心单模板预览 | 50 行预览 < 300 ms | 可接受 |
| 快照生成（50 行） | < 200 ms | 可接受 |

## 6. 残留风险（需宿主决策）

1. **审批回推限流**：`/decision` 排除了 CSRF（服务端回推必须），目前无频率限制。建议宿主在网关/Nginx 对 `/bom/ecn/*/decision` 加 IP 白名单或限流，并配置 `EBOM_ECN_WEBHOOK_SECRET`。
2. **设置页可关闭功能**：关闭后路由与菜单消失但数据保留；若宿主允许低权限用户进入设置页，需自行收紧 `bom.settings.manage`。
3. **依赖公告**：2026-12-21（v2.0.1）已升级 livewire 至 3.8.15、phpspreadsheet 至 5.13.0、guzzle 至 7.19.1，原两条链路公告已消除；仅剩 `tecnickcom/tcpdf ^6.11` 的 medium SSRF 公告（`PKSA-2q83-1815-s24b`），PDF 路径已剥离远程资源，7.x 迁移后再移除放行，见 `INSTALL.md`。
4. SQLite 单写者：并发写场景建议换 MySQL 8；FTS5 在 MySQL 上走 FULLTEXT 驱动。

> **处置结论（2026-12-17）**：第 1、2 项经确认**暂不实施**，由宿主侧自行承担（演示环境单机、访问面可控）。第 3 项已于 2026-12-21（v2.0.1）随依赖升级解决，剩余 tcpdf 公告已登记放行并写明移除条件。第 4 项在正式上生产前再评估。三项均不阻断 v2.0.0 发布。

## 7. 复测命令

```bash
php -l src/**/*.php            # 语法
php vendor/bin/phpunit         # 146 tests / 588 assertions
php artisan ebom:demo-check    # 端到端八步
php artisan ebom:search-benchmark --count=20000
```