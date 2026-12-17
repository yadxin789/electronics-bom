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

        $schema->create($prefix.'code_rules', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('prefix', 4)->default('');
            $table->unsignedTinyInteger('serial_length')->default(6);
            $table->string('separator', 2)->default('-');
            $table->unsignedBigInteger('next_serial')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique('category_id', $prefix.'code_rule_category_unique');
        });
    }

    public function down(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'code_rules');
    }
};