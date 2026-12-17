<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->create(config('electronics-bom.database.table_prefix', 'bom_').'manufacturers', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('brand')->nullable();
                $table->string('website')->nullable();
                $table->string('external_id')->nullable()->unique();
                $table->timestamps();
            });
    }

    public function down(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'manufacturers');
    }
};
