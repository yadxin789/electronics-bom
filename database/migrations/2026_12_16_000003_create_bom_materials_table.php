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

        $schema->create($prefix.'materials', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->string('part_number');
            $table->string('name');
            $table->string('package')->nullable();
            $table->string('category_key')->nullable();
            $table->string('unit', 20)->default('pcs');
            $table->string('lifecycle', 20)->default('production');
            $table->json('parameters')->nullable();
            $table->string('external_id')->nullable()->unique();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['part_number', 'package']);
            $table->index('category_key');
            $table->index('lifecycle');
        });
    }

    public function down(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'materials');
    }
};
