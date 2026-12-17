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

        $schema->create($prefix.'projects', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->string('name');
            $table->string('version')->default('1.0.0');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->unsignedBigInteger('host_project_id')->nullable();
            $table->string('status', 20)->default('draft');
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->string('checksum', 64)->nullable();
            $table->boolean('validated')->default(false);
            $table->timestamps();

            $table->index(['status', 'effective_from']);
            $table->index('host_project_id');
        });
    }

    public function down(): void
    {
        $schema = Schema::connection(config('electronics-bom.database.connection'));
        $schema->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'projects');
    }
};
