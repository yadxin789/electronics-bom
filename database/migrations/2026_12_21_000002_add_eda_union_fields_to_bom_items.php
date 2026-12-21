<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 电子料表头改为"多套 EDA 并集"后新增的可空列。
 *
 * 这些列不是每家软件都有，导入时缺列就留空；它们同时也是导出/筛选字段。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bom_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('bom_items', 'datasheet')) {
                $table->string('datasheet', 500)->nullable();
            }

            if (! Schema::hasColumn('bom_items', 'device_type')) {
                $table->string('device_type', 100)->nullable();
            }

            if (! Schema::hasColumn('bom_items', 'library_ref')) {
                $table->string('library_ref', 120)->nullable();
            }

            if (! Schema::hasColumn('bom_items', 'sheet_name')) {
                $table->string('sheet_name', 120)->nullable();
            }

            if (! Schema::hasColumn('bom_items', 'side')) {
                $table->string('side', 10)->nullable();
            }

            if (! Schema::hasColumn('bom_items', 'alt_mpn')) {
                $table->string('alt_mpn', 160)->nullable();
            }

            if (! Schema::hasColumn('bom_items', 'supplier2')) {
                $table->string('supplier2', 160)->nullable();
            }

            if (! Schema::hasColumn('bom_items', 'spn2')) {
                $table->string('spn2', 160)->nullable();
            }

            if (! Schema::hasColumn('bom_items', 'source_tool')) {
                $table->string('source_tool', 30)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('bom_items', function (Blueprint $table): void {
            foreach (['datasheet', 'device_type', 'library_ref', 'sheet_name', 'side', 'alt_mpn', 'supplier2', 'spn2', 'source_tool'] as $column) {
                if (Schema::hasColumn('bom_items', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

