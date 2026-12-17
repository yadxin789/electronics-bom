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

        $schema->create($prefix.'snapshots', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->string('version');
            $table->string('checksum', 64);
            $table->text('package_path')->nullable();
            $table->json('meta')->nullable();
            $table->boolean('is_readonly')->default(true);
            $table->timestamps();

            $table->unique(['project_id', 'version'], $prefix.'snapshot_project_version_unique');
        });
    }

    public function down(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'snapshots');
    }
};
