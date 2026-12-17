<?php

namespace ElectronicsBom\Console;

use ElectronicsBom\Services\DocumentService;
use Illuminate\Console\Command;

class PurgeDocumentsCommand extends Command
{
    protected $signature = 'ebom:documents-purge {--days= : 覆盖配置里的保留天数} {--all : 清理回收站全部文档（含未到期的）}';

    protected $description = '物理清理回收站里的文档（默认只清超过保留期的）';

    public function handle(DocumentService $documents): int
    {
        $days = (int) ($this->option('days') ?: config('electronics-bom.documents.retention_days', 30));
        $count = $documents->purge($days, (bool) $this->option('all'));

        $this->info("已清理 {$count} 个文档（规则：".($this->option('all') ? '全部回收站' : "超过 {$days} 天").'）。');

        return self::SUCCESS;
    }
}