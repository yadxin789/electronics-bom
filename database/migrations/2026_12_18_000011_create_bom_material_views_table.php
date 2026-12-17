<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 物料浏览记录：用于搜索结果的“最近访问加权”（T403）。
 */
return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('electronics-bom.database.connection'));
        $prefix = config('electronics-bom.database.table_prefix', 'bom_');

        $schema->create($prefix.'material_views', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->unsignedBigInteger('material_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedInteger('views')->default(1);
            $table->timestamp('viewed_at')->nullable();
            $table->timestamps();

            $table->unique(['material_id', 'user_id'], $prefix.'material_view_unique');
            $table->index('viewed_at');
        });
    }

    public function down(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'material_views');
    }
};