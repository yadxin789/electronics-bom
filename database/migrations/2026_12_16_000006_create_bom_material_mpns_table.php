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

        $schema->create($prefix.'material_mpns', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->unsignedBigInteger('material_id');
            $table->unsignedBigInteger('manufacturer_id')->nullable();
            $table->string('mpn');
            $table->timestamps();

            $table->unique(['material_id', 'mpn'], $prefix.'material_mpn_unique');
            $table->index('mpn');
        });
    }

    public function down(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'material_mpns');
    }
};
