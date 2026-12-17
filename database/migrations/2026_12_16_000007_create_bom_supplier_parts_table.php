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

        $schema->create($prefix.'supplier_parts', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->unsignedBigInteger('material_id');
            $table->unsignedBigInteger('supplier_id');
            $table->string('spn');
            $table->timestamps();

            $table->unique(['supplier_id', 'spn'], $prefix.'supplier_spn_unique');
            $table->index(['material_id', 'supplier_id']);
        });
    }

    public function down(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'supplier_parts');
    }
};
