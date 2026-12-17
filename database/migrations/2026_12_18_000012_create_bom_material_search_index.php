<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SQLite FTS5 全文索引（T402）。非 SQLite 或未编译 FTS5 时自动跳过，
 * 搜索服务会回落到 LIKE 驱动。
 *
 * 使用 trigram 分词器：支持中文与任意子串匹配（≥3 字符时走索引）。
 */
return new class extends Migration
{
    protected function table(): string
    {
        return config('electronics-bom.database.table_prefix', 'bom_').'material_search';
    }

    public function up(): void
    {
        $connection = DB::connection(config('electronics-bom.database.connection'));

        if ($connection->getDriverName() !== 'sqlite') {
            return;
        }

        try {
            $connection->statement(
                'CREATE VIRTUAL TABLE IF NOT EXISTS "'.$this->table().'" USING fts5('
                .'material_id UNINDEXED, part_number, name, spec, brand, mpn, barcode, tokenize=\'trigram\')'
            );
        } catch (\Throwable) {
            // 未编译 FTS5：不建表，搜索回落 LIKE
        }
    }

    public function down(): void
    {
        $connection = DB::connection(config('electronics-bom.database.connection'));

        if ($connection->getDriverName() !== 'sqlite') {
            return;
        }

        try {
            $connection->statement('DROP TABLE IF EXISTS "'.$this->table().'"');
        } catch (\Throwable) {
            // ignore
        }
    }
};