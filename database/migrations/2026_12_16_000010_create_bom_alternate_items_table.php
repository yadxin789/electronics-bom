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

        $schema->create($prefix.'alternate_items', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->unsignedBigInteger('group_id');
            $table->unsignedBigInteger('material_id');
            $table->string('level', 10)->default('full');
            $table->text('limitation_note')->nullable();
            $table->unsignedInteger('priority')->default(0);
            $table->decimal('min_qty', 14, 4)->nullable();
            $table->decimal('max_qty', 14, 4)->nullable();
            $table->text('condition_note')->nullable();
            $table->unsignedBigInteger('reviewer_id')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_opinion')->nullable();
            $table->timestamps();

            $table->index(['group_id', 'priority'], $prefix.'alternate_group_priority_index');
        });
    }

    public function down(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'alternate_items');
    }
};
