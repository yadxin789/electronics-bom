<?php

namespace ElectronicsBom\Console;

use ElectronicsBom\Services\SearchService;
use Illuminate\Console\Command;

class RebuildSearchIndexCommand extends Command
{
    protected $signature = 'ebom:search-rebuild';

    protected $description = '重建物料全文检索索引（SQLite FTS5；LIKE 驱动下仅做统计）';

    public function handle(SearchService $search): int
    {
        $driver = $search->driver();
        $count = $driver->rebuild();

        $this->info("搜索驱动 {$driver->name()}：索引已重建，共 {$count} 条物料。");

        return self::SUCCESS;
    }
}