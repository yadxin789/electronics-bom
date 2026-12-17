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

        $schema->create($prefix.'quote_tiers', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->unsignedBigInteger('material_id');
            $table->unsignedBigInteger('supplier_part_id')->nullable();
            $table->decimal('moq', 14, 4)->default(1);
            $table->decimal('unit_price', 16, 4)->default(0);
            $table->char('currency', 3)->default('CNY');
            $table->boolean('tax_included')->default(true);
            $table->unsignedInteger('lead_time_days')->nullable();
            $table->timestamps();

            $table->unique(['material_id', 'supplier_part_id', 'moq'], $prefix.'quote_tier_unique');
            $table->index('material_id');
        });
    }

    public function down(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'quote_tiers');
    }
};
