<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M6：标签打印台账 + 系统设置键值表。
 */
return new class extends Migration
{
    protected function table(string $name): string
    {
        return config('electronics-bom.database.table_prefix', 'bom_').$name;
    }

    public function up(): void
    {
        Schema::create($this->table('label_prints'), function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('material_id')->index();
            $table->string('template', 20)->default('70x50');
            $table->unsignedInteger('copies')->default(1);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create($this->table('settings'), function (Blueprint $table): void {
            $table->id();
            $table->string('key', 80)->unique();
            $table->text('value')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists($this->table('label_prints'));
        Schema::dropIfExists($this->table('settings'));
    }
};