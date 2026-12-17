<?php

namespace ElectronicsBom\Console;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v1（0.4.x）→ v2.0 升级：迁移 + 分类种子 + 行号回填 + 历史附件迁移 + 搜索索引重建。
 * 幂等，可重复执行；`--dry-run` 只报告将做什么。
 */
class UpgradeV2Command extends Command
{
    protected $signature = 'ebom:upgrade-v2
        {--dry-run : 只检查与报告，不写库}
        {--skip-documents : 跳过历史附件迁移}
        {--skip-search : 跳过搜索索引重建}';

    protected $description = '把 0.4.x 宿主升级到 v2.0（幂等）：迁移、分类种子、行号回填、附件迁移、索引重建';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $this->info($dryRun ? '=== 升级预检（不写库）===' : '=== 开始升级到 v2.0 ===');

        if (! $dryRun) {
            $this->line('· 执行数据库迁移');
            Artisan::call('migrate', ['--force' => true]);
            $this->line('  '.trim(Artisan::output()));

            $this->line('· 写入内置分类目录（幂等）');
            Artisan::call('ebom:seed-categories');
            $this->line('  '.trim(Artisan::output()));
        }

        // 行号/层级回填：老数据没有 line_no/level
        $projects = BomProject::query()->orderBy('id')->get();
        $backfilled = 0;

        foreach ($projects as $project) {
            $items = BomItem::query()->where('project_id', $project->id)
                ->orderBy('sort_order')->orderBy('id')->get();

            foreach ($items as $index => $item) {
                $lineNo = $index + 1;

                if ($item->line_no === null || (int) $item->line_no !== $lineNo) {
                    $backfilled++;

                    if (! $dryRun) {
                        $item->line_no = $lineNo;
                        $item->saveQuietly();
                    }
                }

                if ($item->level === null && ! $dryRun) {
                    $item->level = $this->depthOf($project, $item);
                    $item->saveQuietly();
                }
            }
        }

        $this->line(sprintf('· 行号/层级回填：%d 行%s', $backfilled, $dryRun ? '（预检，不写库）' : ''));

        if (! $this->option('skip-documents') && $this->tableExists('attachments')) {
            if ($dryRun) {
                $this->line('· 历史附件迁移：预检跳过（需要实际写库）');
            } else {
                $this->line('· 迁移历史附件到文档中心（幂等）');
                Artisan::call('ebom:migrate-documents');
                $this->line('  '.trim(Artisan::output()));
            }
        }

        if (! $this->option('skip-search') && ! $dryRun) {
            $this->line('· 重建搜索索引');
            Artisan::call('ebom:search-rebuild');
            $this->line('  '.trim(Artisan::output()));
        }

        $this->newLine();
        $this->table(['项目', '数量'], [
            ['工程', BomProject::count()],
            ['BOM 行', BomItem::count()],
            ['物料', $this->countOf('materials')],
            ['文档', $this->countOf('documents')],
            ['变更单', $this->countOf('ecn_records')],
            ['快照', $this->countOf('snapshots')],
        ]);

        $this->info($dryRun ? '预检完成。去掉 --dry-run 后执行实际升级。' : '升级完成。建议接着访问 /bom/health 做一次健康检查，并跑一遍冒烟。');

        return self::SUCCESS;
    }

    protected function depthOf(BomProject $project, BomItem $item): int
    {
        $depth = 1;
        $parentId = $item->parent_id;
        $guard = 0;

        while ($parentId && $guard < 32) {
            $parent = BomItem::query()->where('project_id', $project->id)->find($parentId);

            if (! $parent) {
                break;
            }

            $depth++;
            $parentId = $parent->parent_id;
            $guard++;
        }

        return $depth;
    }

    protected function tableExists(string $logicalName): bool
    {
        return Schema::hasTable(config('electronics-bom.database.table_prefix', 'bom_').$logicalName);
    }

    protected function countOf(string $logicalName): int
    {
        return $this->tableExists($logicalName)
            ? (int) DB::table(config('electronics-bom.database.table_prefix', 'bom_').$logicalName)->count()
            : 0;
    }
}