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

        $schema->create($prefix.'part_number_aliases', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->unsignedBigInteger('material_id')->nullable();
            $table->string('alias', 64);
            $table->string('type', 20)->default('legacy');
            $table->string('note', 191)->nullable();
            $table->timestamps();

            $table->unique('alias', $prefix.'alias_unique');
            $table->index('material_id');
        });
    }

    public function down(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'part_number_aliases');
    }
};