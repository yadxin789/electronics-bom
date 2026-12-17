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

        $schema->create($prefix.'material_barcodes', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->unsignedBigInteger('material_id');
            $table->string('type', 20)->default('code128');
            $table->string('value', 128);
            $table->string('source', 20)->default('manufacturer');
            $table->boolean('is_primary')->default(false);
            $table->unsignedInteger('print_count')->default(0);
            $table->timestamp('last_printed_at')->nullable();
            $table->timestamps();

            $table->unique('value', $prefix.'barcode_value_unique');
            $table->index(['material_id', 'is_primary'], $prefix.'barcode_material_primary');
        });
    }

    public function down(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'material_barcodes');
    }
};