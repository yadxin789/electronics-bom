<?php

namespace ElectronicsBom\Console;

use ElectronicsBom\Models\Attachment;
use ElectronicsBom\Models\Document;
use ElectronicsBom\Models\DocumentVersion;
use Illuminate\Console\Command;

/**
 * 把 v0.4 的 bom_attachments 平移进文档中心：一条附件 = 一个文档 + 一个版本 + 一条关联。
 *
 * 幂等：靠 documents.legacy_attachment_id 唯一键，重复执行只更新不新增。
 */
class MigrateDocumentsCommand extends Command
{
    protected $signature = 'ebom:migrate-documents {--dry-run : 只统计不写入}';

    protected $description = '把历史附件（bom_attachments）迁移进文档中心（幂等）';

    public function handle(): int
    {
        $attachments = Attachment::query()->orderBy('id')->get();

        if ($attachments->isEmpty()) {
            $this->info('没有历史附件需要迁移。');

            return self::SUCCESS;
        }

        $created = 0;
        $updated = 0;

        foreach ($attachments as $attachment) {
            $existing = Document::withTrashed()->where('legacy_attachment_id', $attachment->id)->first();

            if ($this->option('dry-run')) {
                $existing ? $updated++ : $created++;

                continue;
            }

            $type = match ($attachment->category) {
                'spec' => 'spec',
                'drawing' => 'drawing',
                'cert' => 'cert',
                'test_report' => 'test_report',
                default => 'other',
            };

            $document = Document::updateOrCreate(
                ['legacy_attachment_id' => $attachment->id],
                [
                    'code' => $existing?->code ?: 'DOC-LEGACY-'.str_pad((string) $attachment->id, 5, '0', STR_PAD_LEFT),
                    'title' => $existing?->title ?: pathinfo($attachment->original_name, PATHINFO_FILENAME),
                    'doc_type' => $type,
                    'status' => Document::ACTIVE,
                    'confidentiality' => 'internal',
                    'owner_id' => $attachment->uploaded_by,
                ]
            );

            $document->wasRecentlyCreated ? $created++ : $updated++;

            $version = DocumentVersion::query()->firstOrCreate(
                ['document_id' => $document->id, 'version_no' => 'A'],
                [
                    'disk' => $attachment->disk,
                    'path' => $attachment->path,
                    'original_name' => $attachment->original_name,
                    'mime' => $attachment->mime,
                    'size' => (int) ($attachment->size ?? 0),
                    'note' => '由历史附件迁移',
                    'uploaded_by' => $attachment->uploaded_by,
                    'is_current' => true,
                ]
            );

            $document->forceFill([
                'current_version_id' => $version->id,
                'version_count' => $document->versions()->count(),
            ])->save();

            $targetType = $this->shortType($attachment->attachable_type);
            if ($targetType && $attachment->attachable_id) {
                $document->links()->firstOrCreate(
                    ['document_id' => $document->id, 'linkable_type' => $targetType, 'linkable_id' => $attachment->attachable_id],
                    ['role' => 'attachment']
                );
            }
        }

        $this->info(sprintf('%s：文档新增 %d，更新 %d（历史附件 %d 条）。', $this->option('dry-run') ? '预演' : '迁移完成', $created, $updated, $attachments->count()));

        return self::SUCCESS;
    }

    /** 把历史 morph 类名压成短类型。 */
    protected function shortType(?string $class): ?string
    {
        if (! $class) {
            return null;
        }

        return match (true) {
            str_ends_with($class, 'Material') => 'material',
            str_ends_with($class, 'BomProject') => 'project',
            str_ends_with($class, 'BomItem') => 'item',
            default => null,
        };
    }
}