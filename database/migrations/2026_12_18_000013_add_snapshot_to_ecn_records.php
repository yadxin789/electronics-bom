<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ECN 生效时生成的版本快照指针（T504）。
 */
return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('electronics-bom.database.connection'));
        $prefix = config('electronics-bom.database.table_prefix', 'bom_');

        $schema->table($prefix.'ecn_records', function (Blueprint $table) use ($prefix): void {
            $table->unsignedBigInteger('snapshot_id')->nullable()->after('affected_version');
            $table->index('snapshot_id', $prefix.'ecn_snapshot_index');
        });
    }

    public function down(): void
    {
        $schema = Schema::connection(config('electronics-bom.database.connection'));
        $prefix = config('electronics-bom.database.table_prefix', 'bom_');

        $schema->table($prefix.'ecn_records', function (Blueprint $table) use ($prefix): void {
            $table->dropIndex($prefix.'ecn_snapshot_index');
            $table->dropColumn('snapshot_id');
        });
    }
};