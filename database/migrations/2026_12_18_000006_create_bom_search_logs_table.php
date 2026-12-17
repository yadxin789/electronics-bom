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

        $schema->create($prefix.'search_logs', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('keyword', 191);
            $table->string('scope', 40)->nullable();
            $table->unsignedInteger('hits')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'created_at'], $prefix.'search_user_time');
            $table->index('keyword', $prefix.'search_keyword_index');
        });
    }

    public function down(): void
    {
        Schema::connection(config('electronics-bom.database.connection'))
            ->dropIfExists(config('electronics-bom.database.table_prefix', 'bom_').'search_logs');
    }
};