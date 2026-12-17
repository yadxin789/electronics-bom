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

        $schema->table($prefix.'items', function (Blueprint $table) use ($prefix): void {
            $table->unsignedInteger('line_no')->default(0);
            $table->unsignedTinyInteger('level')->default(1);
            $table->string('assembly_method', 16)->nullable();
            $table->boolean('is_critical')->default(false);
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->unsignedBigInteger('supplier_part_id')->nullable();
            $table->decimal('unit_price', 14, 4)->nullable();
            $table->string('price_source', 16)->nullable();

            $table->index(['project_id', 'line_no'], $prefix.'items_project_line_index');
            $table->index('supplier_id', $prefix.'items_supplier_index');
        });
    }

    public function down(): void
    {
        $schema = Schema::connection(config('electronics-bom.database.connection'));
        $prefix = config('electronics-bom.database.table_prefix', 'bom_');

        $schema->table($prefix.'items', function (Blueprint $table) use ($prefix): void {
            $table->dropIndex($prefix.'items_project_line_index');
            $table->dropIndex($prefix.'items_supplier_index');
        });

        $schema->table($prefix.'items', function (Blueprint $table): void {
            $table->dropColumn([
                'line_no',
                'level',
                'assembly_method',
                'is_critical',
                'supplier_id',
                'supplier_part_id',
                'unit_price',
                'price_source',
            ]);
        });
    }
};