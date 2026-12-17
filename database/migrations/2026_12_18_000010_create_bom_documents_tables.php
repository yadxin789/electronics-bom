<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 文档中心三表：文档（逻辑对象）→ 版本（物理文件）→ 关联（挂到物料/工程/行/ECN）。
 *
 * 设计要点：
 * - 一个文档 = 一份“资料”，版本无限增长，current_version_id 指向当前版本；
 * - 物理文件只存在于版本行，回滚 = 改指针，不复制文件；
 * - 关联是多态短名（material/project/item/ecn），一个文件可同时挂多处，解绑不删文件。
 */
return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('electronics-bom.database.connection'));
        $prefix = config('electronics-bom.database.table_prefix', 'bom_');

        $schema->create($prefix.'documents', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title', 200);
            $table->string('doc_type', 20)->default('other');
            $table->string('status', 20)->default('active');
            $table->string('confidentiality', 20)->default('internal');
            $table->unsignedBigInteger('current_version_id')->nullable();
            $table->unsignedInteger('version_count')->default(0);
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->text('description')->nullable();
            $table->string('tags', 200)->nullable();
            $table->unsignedBigInteger('legacy_attachment_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('doc_type', $prefix.'document_type_index');
            $table->index('status', $prefix.'document_status_index');
            $table->index('confidentiality', $prefix.'document_level_index');
            $table->unique('legacy_attachment_id', $prefix.'document_legacy_unique');
        });

        $schema->create($prefix.'document_versions', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->unsignedBigInteger('document_id');
            $table->string('version_no', 20)->default('A');
            $table->string('disk', 30)->default('ebom');
            $table->text('path');
            $table->string('original_name');
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('checksum', 64)->nullable();
            $table->text('note')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->boolean('is_current')->default(false);
            $table->timestamps();

            $table->unique(['document_id', 'version_no'], $prefix.'document_version_unique');
            $table->index('document_id', $prefix.'document_version_doc_index');
            $table->index('is_current', $prefix.'document_version_current_index');

            $table->foreign('document_id')->references('id')->on($prefix.'documents')->cascadeOnDelete();
        });

        $schema->create($prefix.'document_links', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->unsignedBigInteger('document_id');
            $table->string('linkable_type', 30);
            $table->unsignedBigInteger('linkable_id');
            $table->string('role', 20)->default('attachment');
            $table->string('note', 200)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['document_id', 'linkable_type', 'linkable_id'], $prefix.'document_link_unique');
            $table->index(['linkable_type', 'linkable_id'], $prefix.'document_link_target_index');

            $table->foreign('document_id')->references('id')->on($prefix.'documents')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        $schema = Schema::connection(config('electronics-bom.database.connection'));
        $prefix = config('electronics-bom.database.table_prefix', 'bom_');

        $schema->dropIfExists($prefix.'document_links');
        $schema->dropIfExists($prefix.'document_versions');
        $schema->dropIfExists($prefix.'documents');
    }
};