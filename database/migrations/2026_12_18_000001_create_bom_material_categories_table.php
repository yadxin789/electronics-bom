<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('electronics-bom.database.connection'));
        $prefix = config('electronics-bom.database.table_prefix', 'bom_');

        $schema->create($prefix.'material_categories', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('code', 8);
            $table->string('name', 60);
            $table->unsignedTinyInteger('level')->default(1);
            $table->string('path', 191)->default('');
            $table->boolean('is_leaf')->default(true);
            $table->string('default_template', 40)->nullable();
            $table->string('default_unit', 20)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique('path', $prefix.'category_path_unique');
            $table->index(['parent_id', 'code'], $prefix.'category_parent_code_index');
            $table->index(['parent_id', 'sort_order'], $prefix.'category_parent_sort');
            $table->index('path', $prefix.'category_path_index');
        });
    }

    public function down(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'material_categories');
    }
};