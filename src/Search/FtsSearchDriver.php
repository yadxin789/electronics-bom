<?php

namespace ElectronicsBom\Search;

use ElectronicsBom\Contracts\SearchDriver;
use ElectronicsBom\Models\Material;
use Illuminate\Support\Facades\DB;

/**
 * SQLite FTS5 驱动（trigram 分词，支持中文与子串）。
 *
 * 关键词短于 3 字符时 trigram 无法命中，返回空数组由 SearchService 回落 LIKE。
 */
class FtsSearchDriver implements SearchDriver
{
    protected ?bool $available = null;

    protected function connection()
    {
        return DB::connection(config('electronics-bom.database.connection'));
    }

    public function table(): string
    {
        return config('electronics-bom.database.table_prefix', 'bom_').'material_search';
    }

    public function name(): string
    {
        return 'fts';
    }

    public function available(): bool
    {
        if ($this->available !== null) {
            return $this->available;
        }

        try {
            if ($this->connection()->getDriverName() !== 'sqlite') {
                return $this->available = false;
            }

            $exists = $this->connection()->selectOne(
                "SELECT name FROM sqlite_master WHERE type = 'table' AND name = ?",
                [$this->table()]
            );

            return $this->available = (bool) $exists;
        } catch (\Throwable) {
            return $this->available = false;
        }
    }

    public function minLength(): int
    {
        return (int) config('electronics-bom.search.min_fts_length', 3);
    }

    public function candidateScores(string $keyword, int $limit = 200): array
    {
        if (! $this->available() || mb_strlen($keyword) < $this->minLength()) {
            return [];
        }

        $phrase = '"'.str_replace('"', '""', $keyword).'"';

        try {
            $rows = $this->connection()->select(
                'SELECT material_id, bm25("'.$this->table().'") AS rank FROM "'.$this->table().'" WHERE "'.$this->table().'" MATCH ? ORDER BY rank LIMIT ?',
                [$phrase, $limit]
            );
        } catch (\Throwable) {
            return [];
        }

        $scores = [];

        foreach ($rows as $row) {
            $rank = (float) $row->rank;

            // bm25 越小越相关（负数），转成正向分值
            $scores[(int) $row->material_id] = 1000.0 - ($rank * 10);
        }

        return $scores;
    }

    public function rebuild(): int
    {
        if (! $this->available()) {
            return 0;
        }

        $this->connection()->statement('DELETE FROM "'.$this->table().'"');
        $count = 0;

        Material::query()
            ->with(['brand', 'mpns', 'barcodes'])
            ->chunkById(500, function ($materials) use (&$count): void {
                foreach ($materials as $material) {
                    $this->insert($material);
                    $count++;
                }
            });

        return $count;
    }

    public function sync(?int $materialId = null): void
    {
        if (! $this->available()) {
            return;
        }

        if ($materialId === null) {
            $this->rebuild();

            return;
        }

        $this->connection()->delete('DELETE FROM "'.$this->table().'" WHERE material_id = ?', [$materialId]);

        $material = Material::query()->with(['brand', 'mpns', 'barcodes'])->find($materialId);

        if ($material) {
            $this->insert($material);
        }
    }

    protected function insert(Material $material): void
    {
        $this->connection()->insert(
            'INSERT INTO "'.$this->table().'" (material_id, part_number, name, spec, brand, mpn, barcode) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                (int) $material->id,
                (string) $material->part_number,
                (string) $material->name,
                (string) $material->spec_text,
                (string) ($material->brand?->name ?? ''),
                $material->mpns->pluck('mpn')->filter()->implode(' '),
                $material->barcodes->pluck('value')->filter()->implode(' '),
            ]
        );
    }
}