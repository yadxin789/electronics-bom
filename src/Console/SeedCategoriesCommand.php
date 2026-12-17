<?php

namespace ElectronicsBom\Console;

use ElectronicsBom\Models\MaterialCategory;
use ElectronicsBom\Support\CategoryCatalog;
use Illuminate\Console\Command;

class SeedCategoriesCommand extends Command
{
    protected $signature = 'ebom:seed-categories {--prune : 删除目录中不存在的分类（危险）}';

    protected $description = '写入内置物料分类目录（6 大类 / 中类 / 小类，幂等）';

    public function handle(): int
    {
        $created = 0;
        $updated = 0;

        foreach (CategoryCatalog::all() as $majorIndex => [$majorCode, $majorName, $middles]) {
            $major = MaterialCategory::query()->updateOrCreate(
                ['parent_id' => null, 'code' => $majorCode],
                ['name' => $majorName, 'sort_order' => $majorIndex + 1]
            );
            $major->wasRecentlyCreated ? $created++ : $updated++;

            foreach ($middles as $middleIndex => [$middleCode, $middleName, $minors]) {
                $middle = MaterialCategory::query()->updateOrCreate(
                    ['parent_id' => $major->getKey(), 'code' => $middleCode],
                    [
                        'name' => $middleName,
                        'sort_order' => $middleIndex + 1,
                        'is_leaf' => $minors === [],
                    ]
                );
                $middle->wasRecentlyCreated ? $created++ : $updated++;

                foreach ($minors as $minorIndex => [$minorCode, $minorName]) {
                    $minor = MaterialCategory::query()->updateOrCreate(
                        ['parent_id' => $middle->getKey(), 'code' => $minorCode],
                        [
                            'name' => $minorName,
                            'sort_order' => $minorIndex + 1,
                            'is_leaf' => true,
                        ]
                    );
                    $minor->wasRecentlyCreated ? $created++ : $updated++;
                }
            }
        }

        $this->info(sprintf('分类目录写入完成：新增 %d，更新 %d。', $created, $updated));

        return self::SUCCESS;
    }
}