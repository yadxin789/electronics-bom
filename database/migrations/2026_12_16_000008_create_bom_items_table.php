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

        $schema->create($prefix.'items', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('path')->nullable();
            $table->unsignedBigInteger('material_id')->nullable();
            $table->json('designators')->nullable();
            $table->decimal('quantity', 14, 4)->default(1);
            $table->string('unit', 20)->default('pcs');
            $table->decimal('attrition', 8, 4)->default(0);
            $table->decimal('setup_quantity', 14, 4)->default(0);
            $table->decimal('rounding_multiple', 14, 4)->default(1);
            $table->decimal('piece_count', 14, 4)->nullable();
            $table->json('flags')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['project_id', 'parent_id'], $prefix.'items_project_parent_index');
            $table->index('material_id');
        });
    }

    public function down(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'items');
    }
};
