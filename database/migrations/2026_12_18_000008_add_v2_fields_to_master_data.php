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

        $schema->table($prefix.'manufacturers', function (Blueprint $table) use ($prefix): void {
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->string('short_name', 40)->nullable();
            $table->string('country', 40)->nullable();
            $table->string('status', 16)->default('active');

            $table->index('brand_id', $prefix.'manufacturer_brand_index');
        });

        $schema->table($prefix.'suppliers', function (Blueprint $table) use ($prefix): void {
            $table->string('code', 32)->nullable();
            $table->string('short_name', 40)->nullable();
            $table->string('currency', 8)->default('CNY');
            $table->string('status', 16)->default('active');
            $table->string('note', 191)->nullable();

            $table->unique('code', $prefix.'supplier_code_unique');
        });

        $schema->table($prefix.'supplier_parts', function (Blueprint $table) use ($prefix): void {
            $table->decimal('moq', 14, 4)->nullable();
            $table->unsignedInteger('lead_time_days')->nullable();
            $table->decimal('pack_qty', 14, 4)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->string('note', 191)->nullable();

            $table->index(['material_id', 'is_primary'], $prefix.'sp_material_primary');
        });
    }

    public function down(): void
    {
        $schema = Schema::connection(config('electronics-bom.database.connection'));
        $prefix = config('electronics-bom.database.table_prefix', 'bom_');

        $schema->table($prefix.'manufacturers', function (Blueprint $table) use ($prefix): void {
            $table->dropIndex($prefix.'manufacturer_brand_index');
        });

        $schema->table($prefix.'suppliers', function (Blueprint $table) use ($prefix): void {
            $table->dropUnique($prefix.'supplier_code_unique');
        });

        $schema->table($prefix.'supplier_parts', function (Blueprint $table) use ($prefix): void {
            $table->dropIndex($prefix.'sp_material_primary');
        });

        $schema->table($prefix.'manufacturers', function (Blueprint $table): void {
            $table->dropColumn(['brand_id', 'short_name', 'country', 'status']);
        });

        $schema->table($prefix.'suppliers', function (Blueprint $table): void {
            $table->dropColumn(['code', 'short_name', 'currency', 'status', 'note']);
        });

        $schema->table($prefix.'supplier_parts', function (Blueprint $table): void {
            $table->dropColumn(['moq', 'lead_time_days', 'pack_qty', 'is_primary', 'note']);
        });
    }
};