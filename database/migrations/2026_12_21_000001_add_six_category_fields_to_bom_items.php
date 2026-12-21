<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 产品 BOM 六表改造：一行归属六类之一（电子/塑胶/五金/部件/辅料/包装）。
 *
 * 电子料表头对齐 Altium Designer：value(Comment) 与 footprint(封装)、spec(规格/Description)
 * 都是独立列，不再把封装与规格合并展示。其余四类差异字段统一放 attrs JSON，
 * 表头由 config/bom-categories.php 定义，避免为每类都加一堆专属列。
 */
return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('electronics-bom.database.connection'));
        $prefix = config('electronics-bom.database.table_prefix', 'bom_');

        $schema->table($prefix.'items', function (Blueprint $table) use ($prefix): void {
            $table->string('category', 20)->default('electronic');
            $table->string('value', 191)->nullable();
            $table->string('footprint', 191)->nullable();
            $table->string('spec', 255)->nullable();
            $table->string('mount_type', 16)->nullable();
            $table->json('attrs')->nullable();

            $table->index(['project_id', 'category', 'sort_order'], $prefix.'items_project_category_index');
        });

        $this->backfillCategory($prefix);
    }

    /**
     * 老数据按物料大类回填：EL→电子、PL→塑胶、HW→五金、AS→部件、AX→辅料、PK→包装。
     */
    protected function backfillCategory(string $prefix): void
    {
        $connection = config('electronics-bom.database.connection');
        $db = DB::connection($connection);

        $map = [
            'EL' => 'electronic',
            'PL' => 'plastic',
            'HW' => 'hardware',
            'AS' => 'assembly',
            'AX' => 'auxiliary',
            'PK' => 'packaging',
        ];

        $db->table($prefix.'items')
            ->whereNull('attrs')
            ->update(['attrs' => json_encode([], JSON_UNESCAPED_UNICODE)]);

        $db->table($prefix.'items')
            ->select('id', 'material_id')
            ->whereNotNull('material_id')
            ->orderBy('id')
            ->chunk(500, function ($items) use ($db, $prefix, $map): void {
                $materialIds = $items->pluck('material_id')->unique()->all();

                $roots = $db->table($prefix.'materials as m')
                    ->join($prefix.'material_categories as c', 'c.id', '=', 'm.category_id')
                    ->whereIn('m.id', $materialIds)
                    ->pluck('c.path', 'm.id');

                foreach ($items as $item) {
                    $path = (string) ($roots[$item->material_id] ?? '');
                    $root = strtoupper(explode('/', $path)[0] ?? '');
                    $category = $map[$root] ?? null;

                    if ($category === null) {
                        continue;
                    }

                    $db->table($prefix.'items')
                        ->where('id', $item->id)
                        ->update(['category' => $category]);
                }
            });
    }

    public function down(): void
    {
        $schema = Schema::connection(config('electronics-bom.database.connection'));
        $prefix = config('electronics-bom.database.table_prefix', 'bom_');

        $schema->table($prefix.'items', function (Blueprint $table) use ($prefix): void {
            $table->dropIndex($prefix.'items_project_category_index');
        });

        $schema->table($prefix.'items', function (Blueprint $table): void {
            $table->dropColumn(['category', 'value', 'footprint', 'spec', 'mount_type', 'attrs']);
        });
    }
};
