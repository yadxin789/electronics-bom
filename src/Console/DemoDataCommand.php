<?php

namespace ElectronicsBom\Console;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Services\DemoBomSeeder;
use ElectronicsBom\Support\BomCategorySchema;
use ElectronicsBom\Support\DemoBomCatalog;
use Illuminate\Console\Command;

class DemoDataCommand extends Command
{
    protected $signature = 'ebom:demo-data
        {--project= : 写入已有工程 ID（默认新建/复用六表示范工程）}
        {--name= : 新建工程名，默认「'.DemoBomCatalog::PROJECT_NAME.'」}
        {--reset : 先清空该工程的 BOM 行再写入}';

    protected $description = '生成六类 BOM 整机演示数据（电子/塑胶/五金/部件/辅料/包装），可重复执行';

    public function handle(DemoBomSeeder $seeder): int
    {
        $project = $this->resolveProject();

        if ($project === null) {
            return self::FAILURE;
        }

        $stats = $seeder->seed($project, (bool) $this->option('reset'));

        $this->info(sprintf(
            '演示数据写入「%s」：新增 %d 行，跳过 %d 行，新建物料 %d 个。',
            $project->name,
            $stats['created'],
            $stats['skipped'],
            $stats['materials']
        ));

        foreach ($stats['categories'] as $category => $count) {
            $this->line(sprintf('  %-12s %d 行', BomCategorySchema::label($category), $count));
        }

        $this->line('  工程详情：'.url('/bom/projects/'.$project->getKey()));

        return self::SUCCESS;
    }

    protected function resolveProject(): ?BomProject
    {
        $id = $this->option('project');

        if ($id !== null && $id !== '') {
            $project = BomProject::query()->find((int) $id);

            if (! $project) {
                $this->error('找不到工程 ID：'.$id);

                return null;
            }

            return $project;
        }

        $name = (string) ($this->option('name') ?: DemoBomCatalog::PROJECT_NAME);

        return BomProject::query()->firstOrCreate(
            ['name' => $name],
            ['version' => '1.0.0', 'status' => BomProject::DRAFT]
        );
    }
}
