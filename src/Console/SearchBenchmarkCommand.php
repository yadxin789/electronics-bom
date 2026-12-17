<?php

namespace ElectronicsBom\Console;

use ElectronicsBom\Models\Material;
use ElectronicsBom\Services\SearchService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 搜索压测：在事务里灌入 N 条合成物料，跑多组关键词，输出 P50/P95/P99，最后回滚。
 * 不污染业务数据。
 */
class SearchBenchmarkCommand extends Command
{
    protected $signature = 'ebom:search-benchmark {--count=20000 : 合成物料条数} {--rounds=15 : 每个关键词重复次数}';

    protected $description = '搜索压测（事务内灌数据，结束自动回滚）';

    public function handle(SearchService $search): int
    {
        $count = max(100, (int) $this->option('count'));
        $rounds = max(3, (int) $this->option('rounds'));

        $driver = $search->driver();
        $this->info("驱动：{$driver->name()}，合成 {$count} 条物料…");

        DB::beginTransaction();

        try {
            $this->seed($count);

            if ($driver->name() === 'fts') {
                $indexed = $driver->rebuild();
                $this->line("索引重建：{$indexed} 条");
            }

            $queries = ['0603', '电阻', 'LM2596', 'EL-01-02-', '100nF', 'Samsung'];
            $rows = [];

            foreach ($queries as $keyword) {
                $times = [];

                for ($i = 0; $i < $rounds; $i++) {
                    $started = microtime(true);
                    $search->searchMaterials($keyword, [], 20);
                    $times[] = (microtime(true) - $started) * 1000;
                }

                sort($times);
                $rows[] = [
                    $keyword,
                    number_format($this->percentile($times, 50), 1),
                    number_format($this->percentile($times, 95), 1),
                    number_format($this->percentile($times, 99), 1),
                    number_format(max($times), 1),
                ];
            }

            $this->table(['关键词', 'P50(ms)', 'P95(ms)', 'P99(ms)', 'Max(ms)'], $rows);
        } finally {
            DB::rollBack();
        }

        $this->info('压测完成，合成数据已回滚。');

        return self::SUCCESS;
    }

    protected function seed(int $count): void
    {
        $now = now();
        $categories = ['电阻', '电容', '电感', '二极管', '连接器', 'PCB', '螺丝', '包装箱'];
        $brands = ['Yageo', 'Samsung', 'Murata', 'TDK', 'TE', 'Wurth', 'Samsung'];
        $packages = ['0603', '0805', '1206', 'SOT-23', 'SOP-8', 'QFN-32', 'M3', '—'];
        $rows = [];

        for ($i = 1; $i <= $count; $i++) {
            $major = str_pad((string) (($i % 6) + 1), 2, '0', STR_PAD_LEFT);
            $middle = str_pad((string) (($i % 38) + 1), 2, '0', STR_PAD_LEFT);
            $minor = str_pad((string) (($i % 115) + 1), 2, '0', STR_PAD_LEFT);

            $rows[] = [
                'part_number' => 'EL'.$major.$middle.$minor.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'name' => $categories[$i % count($categories)].' '.$packages[$i % count($packages)],
                'spec_text' => '100nF 50V X7R '.$packages[$i % count($packages)].' '.$brands[$i % count($brands)],
                'package' => $packages[$i % count($packages)],
                'brand_name' => $brands[$i % count($brands)],
                'search_text' => $categories[$i % count($categories)].' '.$packages[$i % count($packages)].' 100nF '.$brands[$i % count($brands)],
                'unit' => 'pcs',
                'lifecycle' => Material::PRODUCTION,
                'material_type' => 'purchased',
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($rows) >= 500) {
                $this->flush($rows);
                $rows = [];
            }
        }

        if ($rows !== []) {
            $this->flush($rows);
        }
    }

    /** @param array<int,array<string,mixed>> $rows */
    protected function flush(array $rows): void
    {
        $prepared = array_map(function (array $row): array {
            unset($row['brand_name']);

            return $row;
        }, $rows);

        DB::table(config('electronics-bom.database.table_prefix', 'bom_').'materials')->insert($prepared);
    }

    /** @param array<int,float> $values */
    protected function percentile(array $values, int $percent): float
    {
        if ($values === []) {
            return 0.0;
        }

        $index = (int) floor((count($values) - 1) * $percent / 100);

        return (float) $values[$index];
    }
}