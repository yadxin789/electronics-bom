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

        $schema->table($prefix.'materials', function (Blueprint $table) use ($prefix): void {
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->string('spec_text', 255)->nullable();
            $table->string('material_type', 20)->default('purchased');
            $table->string('image_path', 191)->nullable();
            $table->string('rohs', 12)->default('unknown');
            $table->string('reach', 12)->default('unknown');
            $table->string('halogen', 12)->default('unknown');
            $table->boolean('is_critical')->default(false);
            $table->decimal('weight', 12, 4)->nullable();
            $table->string('weight_unit', 10)->default('g');
            $table->decimal('moq', 14, 4)->nullable();
            $table->unsignedInteger('lead_time_days')->nullable();
            $table->unsignedBigInteger('default_supplier_id')->nullable();
            $table->unsignedBigInteger('default_supplier_part_id')->nullable();
            $table->unsignedBigInteger('barcode_primary_id')->nullable();
            $table->string('search_text', 500)->nullable();
            $table->boolean('code_locked')->default(false);
            $table->string('source_system', 40)->nullable();
            $table->unsignedBigInteger('merged_into_id')->nullable();

            $table->index('category_id', $prefix.'material_category_index');
            $table->index('brand_id', $prefix.'material_brand_index');
            $table->index('name', $prefix.'material_name_index');
            $table->index('default_supplier_id', $prefix.'material_supplier_index');
            $table->index('material_type', $prefix.'material_type_index');
        });
    }

    public function down(): void
    {
        $schema = Schema::connection(config('electronics-bom.database.connection'));
        $prefix = config('electronics-bom.database.table_prefix', 'bom_');

        $schema->table($prefix.'materials', function (Blueprint $table) use ($prefix): void {
            foreach ([
                $prefix.'material_category_index',
                $prefix.'material_brand_index',
                $prefix.'material_name_index',
                $prefix.'material_supplier_index',
                $prefix.'material_type_index',
            ] as $index) {
                $table->dropIndex($index);
            }
        });

        $schema->table($prefix.'materials', function (Blueprint $table): void {
            $table->dropColumn([
                'category_id',
                'brand_id',
                'spec_text',
                'material_type',
                'image_path',
                'rohs',
                'reach',
                'halogen',
                'is_critical',
                'weight',
                'weight_unit',
                'moq',
                'lead_time_days',
                'default_supplier_id',
                'default_supplier_part_id',
                'barcode_primary_id',
                'search_text',
                'code_locked',
                'source_system',
                'merged_into_id',
            ]);
        });
    }
};