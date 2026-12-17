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

        $schema->create($prefix.'ecn_records', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->string('change_type', 40);
            $table->text('content');
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('status', 20)->default('draft');
            $table->unsignedBigInteger('approver_id')->nullable();
            $table->text('approval_note')->nullable();
            $table->string('effective_mode', 20)->default('immediate');
            $table->date('effective_date')->nullable();
            $table->string('effective_batch')->nullable();
            $table->text('impact_assessment')->nullable();
            $table->text('disposal_plan')->nullable();
            $table->unsignedBigInteger('disposal_owner')->nullable();
            $table->date('disposal_due_date')->nullable();
            $table->string('affected_version')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status'], $prefix.'ecn_project_status_index');
            $table->index('effective_date');
        });
    }

    public function down(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'ecn_records');
    }
};
