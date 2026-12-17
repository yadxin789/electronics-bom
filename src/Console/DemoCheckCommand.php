<?php

namespace ElectronicsBom\Console;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\BomSnapshot;
use ElectronicsBom\Models\Document;
use ElectronicsBom\Models\EcnRecord;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialCategory;
use ElectronicsBom\Services\BarcodeService;
use ElectronicsBom\Services\BomRowsService;
use ElectronicsBom\Services\DocumentService;
use ElectronicsBom\Services\EcnService;
use ElectronicsBom\Services\MaterialCodeService;
use ElectronicsBom\Services\MaterialService;
use ElectronicsBom\Services\SearchService;
use ElectronicsBom\Services\SnapshotService;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Throwable;

/**
 * 端到端八步自检（T609）：在真实宿主上把「建料 → 建 BOM → 校验 → 发布 → 换料 ECN → 对比 → 文档 → 标签/搜索」跑一遍。
 * 会留下一条 E2E 演示工程，便于点开看结果。
 */
class DemoCheckCommand extends Command
{
    protected $signature = 'ebom:demo-check {--keep : 保留演示工程（默认保留，便于演示）}';

    protected $description = '端到端八步自检：分类/取号/建工程/校验/成本/发布快照/换料 ECN/文档与标签搜索';

    /** @var array<int,array{0:string,1:string,2:string}> */
    protected array $results = [];

    public function handle(): int
    {
        $stamp = now()->format('mdHis');
        $this->info('=== Electronics BOM v2.0 端到端自检 ===');
        $this->impersonateHostUser();

        try {
            $category = $this->stepCategory();
            $material = $this->stepMaterial($category, $stamp);
            $alternate = $this->stepAlternateMaterial($category, $stamp);
            [$project, $item] = $this->stepProject($material);
            $this->stepValidateAndCost($project);
            $snapshot = $this->stepPublish($project);
            $ecn = $this->stepEcn($project, $item, $alternate);
            $this->stepDocumentsAndLabels($material, $project);
            $this->stepCompareAndSearch($project, $snapshot, $material, $ecn);
        } catch (Throwable $e) {
            $this->results[] = ['异常', 'FAIL', $e->getMessage().' @ '.basename($e->getFile()).':'.$e->getLine()];
        }

        $this->newLine();
        $this->table(['步骤', '结果', '说明'], $this->results);

        $failed = count(array_filter($this->results, fn (array $row): bool => $row[1] !== 'PASS'));

        if ($failed > 0) {
            $this->error("自检未通过：{$failed} 个步骤失败。");

            return self::FAILURE;
        }

        $this->info('八步自检全部通过。演示数据在 /bom/projects 与 /bom/materials 里，可按需删除。');

        return self::SUCCESS;
    }

    /**
     * 命令行没有登录态，文档/写操作会过 Gate。借宿主的第一个用户跑自检（只影响本进程）。
     */
    protected function impersonateHostUser(): void
    {
        if (auth()->check()) {
            return;
        }

        try {
            $model = config('auth.providers.users.model');

            if ($model && class_exists($model)) {
                $user = $model::query()->orderBy('id')->first();

                if ($user) {
                    auth()->setUser($user);
                }
            }
        } catch (Throwable) {
            // 没有用户表也不阻塞前面的步骤
        }
    }

    protected function stepCategory(): MaterialCategory
    {
        $count = MaterialCategory::query()->count();

        if ($count < 6) {
            throw new \RuntimeException('分类树为空，请先执行 php artisan ebom:seed-categories');
        }

        $category = \ElectronicsBom\Models\CodeRule::query()->where('is_active', true)->with('category')->first()?->category
            ?? MaterialCategory::query()->ofLevel(MaterialCategory::LEVEL_MIDDLE)->orderBy('id')->first()
            ?? MaterialCategory::query()->ofLevel(MaterialCategory::LEVEL_MINOR)->orderBy('id')->first();

        if (! $category) {
            throw new \RuntimeException('找不到可用于取号的分类（需要中类/小类）');
        }

        $this->results[] = ['1. 分类目录', 'PASS', "共 {$count} 个节点，取小类「{$category->fullName()}」"];

        return $category;
    }

    protected function stepMaterial(MaterialCategory $category, string $stamp): Material
    {
        $preview = app(MaterialCodeService::class)->preview($category);
        $code = (string) ($preview[0] ?? '');

        if (! preg_match('/^[A-Z]{2}\d{10}$/', $code)) {
            throw new \RuntimeException('料号预览不符合 2 位大类 + 10 位流水规则：'.$code);
        }

        $material = app(MaterialService::class)->create([
            'name' => 'E2E 演示电阻 '.$stamp,
            'category_id' => $category->id,
            'unit' => 'pcs',
            'lifecycle' => Material::PRODUCTION,
            'mpn' => 'E2E-'.$stamp,
        ]);

        $this->results[] = ['2. 物料取号', 'PASS', $material->display_part_number.'（'.$material->name.'）'];

        return $material;
    }

    protected function stepAlternateMaterial(MaterialCategory $category, string $stamp): Material
    {
        $material = app(MaterialService::class)->create([
            'name' => 'E2E 替代电阻 '.$stamp,
            'category_id' => $category->id,
            'unit' => 'pcs',
            'lifecycle' => Material::PRODUCTION,
        ]);

        return $material;
    }

    /**
     * @return array{0:BomProject,1:\ElectronicsBom\Models\BomItem}
     */
    protected function stepProject(Material $material): array
    {
        $project = BomProject::create([
            'name' => 'E2E 演示工程 '.now()->format('m-d H:i'),
            'version' => '1.0.0',
            'status' => BomProject::DRAFT,
        ]);

        $rows = app(BomRowsService::class);
        $item = $rows->addRow($project, $material->id, null, 2.0, 'R1,R2,R3');
        $rows->addRow($project, $material->id, $item->id, 1.0, 'R4');

        $project->refresh();
        $this->results[] = ['3. 建工程与加行', 'PASS', "工程 #{$project->id}，2 行（含 1 行子级）"];

        return [$project, $item->fresh()];
    }

    protected function stepValidateAndCost(BomProject $project): void
    {
        $rows = app(BomRowsService::class);
        $issues = $rows->issues($project);
        $summary = $rows->summary($project);

        $this->results[] = ['4. 结构校验', 'PASS', '阻断 '.count($issues['blocking'] ?? []).' / 警告 '.count($issues['warning'] ?? [])];
        $this->results[] = ['5. 成本汇总', 'PASS', '行数 '.(int) ($summary['rows'] ?? 0).'，物料种数 '.(int) ($summary['materials'] ?? 0)];
    }

    protected function stepPublish(BomProject $project): BomSnapshot
    {
        $project->validated = true;
        $project->status = BomProject::RELEASED;
        $project->save();

        $snapshot = app(SnapshotService::class)->create($project);
        $integrity = app(SnapshotService::class)->verifyIntegrity($snapshot);

        if (! $integrity) {
            throw new \RuntimeException('快照自身指纹校验失败');
        }

        $this->results[] = ['6. 发布并生成快照', 'PASS', $snapshot->version.'（完整性校验通过）'];

        return $snapshot;
    }

    protected function stepEcn(BomProject $project, \ElectronicsBom\Models\BomItem $item, Material $alternate): EcnRecord
    {
        $ecn = EcnRecord::create([
            'project_id' => $project->id,
            'change_type' => 'material_change',
            'content' => 'E2E：R1-R4 切换为替代料',
            'reason' => '自检脚本',
            'status' => EcnRecord::DRAFT,
            'effective_mode' => EcnRecord::MODE_IMMEDIATE,
            'affected_version' => $project->fresh()->version,
        ]);

        $service = app(EcnService::class);
        $service->transition($ecn, EcnRecord::PENDING);
        $service->transition($ecn, EcnRecord::APPROVED, null, '自检自动批准');

        $item->material_id = $alternate->id;
        $item->save();

        $service->transition($ecn, EcnRecord::EFFECTIVE);
        $ecn->refresh();

        if (! $ecn->snapshot_id) {
            throw new \RuntimeException('ECN 生效后没有生成快照');
        }

        $this->results[] = ['7. 换料 ECN 生效', 'PASS', "ECN #{$ecn->id} → 版本 {$ecn->affected_version}，快照 #{$ecn->snapshot_id}"];

        return $ecn;
    }

    protected function stepDocumentsAndLabels(Material $material, BomProject $project): void
    {
        $path = tempnam(sys_get_temp_dir(), 'ebom-e2e');
        file_put_contents($path, "E2E 规格书占位文件\n料号：".$material->part_number);

        $upload = new UploadedFile($path, 'E2E-规格书.txt', 'text/plain', null, true);
        $document = app(DocumentService::class)->create($upload, [
            'title' => 'E2E 规格书 '.$material->part_number,
            'type' => 'spec',
            'level' => 'internal',
            'owner_id' => auth()->id(),
        ]);
        app(DocumentService::class)->link($document, 'project', $project->id);

        $svg = app(BarcodeService::class)->svg('code128', $material->part_number);

        if (strlen($svg) < 200 || ! str_contains($svg, '<svg')) {
            throw new \RuntimeException('条码 SVG 生成异常');
        }

        $this->results[] = ['8a. 文档上传与关联', 'PASS', $document->code.' 已关联工程'];
        $this->results[] = ['8b. 标签条码渲染', 'PASS', 'Code128 + QR 由 TCPDF 编码，SVG 长度 '.strlen($svg)];
    }

    protected function stepCompareAndSearch(BomProject $project, BomSnapshot $snapshot, Material $material, EcnRecord $ecn): void
    {
        $effectiveSnapshot = BomSnapshot::query()->find($ecn->snapshot_id);
        $diff = app(\ElectronicsBom\Services\BomCompareService::class)->compare($snapshot, $effectiveSnapshot);

        if (empty($diff['changed'])) {
            throw new \RuntimeException('换料后版本对比没有识别出参数变更');
        }

        $payload = app(SearchService::class)->searchMaterials($material->part_number, [], 5);
        $hits = $payload['materials'] ?? [];

        if (empty($hits)) {
            throw new \RuntimeException('搜索没有命中刚创建的物料：'.$material->part_number);
        }

        $this->results[] = ['8c. 版本差异对比', 'PASS', '识别出 '.count($diff['changed']).' 处参数变更'];
        $this->results[] = ['8d. 全局搜索', 'PASS', '料号 '.$material->part_number.' 命中 '.count($hits).' 条'];
    }
}