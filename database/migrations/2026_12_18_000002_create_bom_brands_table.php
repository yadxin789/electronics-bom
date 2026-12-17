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

        $schema->create($prefix.'brands', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->string('code', 16)->nullable();
            $table->string('name', 80);
            $table->string('name_en', 80)->nullable();
            $table->string('website')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('status', 16)->default('active');
            $table->string('external_id')->nullable();
            $table->timestamps();

            $table->unique('name', $prefix.'brand_name_unique');
            $table->unique('code', $prefix.'brand_code_unique');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'brands');
    }
};