<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\Document;
use ElectronicsBom\Models\DocumentLink;
use ElectronicsBom\Models\DocumentVersion;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * 文档中心服务：上传、版本、回滚、关联、归档包、回收站、密级鉴权。
 *
 * 约定：
 * - 文件只在版本行落盘，文档行只是“逻辑资料”；
 * - 回滚 = 移动 current 指针，不复制、不删除任何物理文件；
 * - 任何写操作都要求已登录 + `bom.edit`（由调用方或本类断言）。
 */
class DocumentService
{
    public function disk(): string
    {
        return (string) config('electronics-bom.documents.disk', config('electronics-bom.storage.disk', 'ebom'));
    }

    public function maxBytes(): int
    {
        return (int) config('electronics-bom.documents.max_bytes', 52428800);
    }

    /** @return array<int,string> */
    public function allowedExtensions(): array
    {
        return (array) config('electronics-bom.documents.extensions', [
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'txt',
            'dwg', 'dxf', 'step', 'stp', 'iges', 'igs', 'zip', 'rar', '7z',
            'png', 'jpg', 'jpeg', 'gif', 'webp', 'tif', 'tiff',
        ]);
    }

    /**
     * 新建文档（同时落 v1）。
     *
     * @param  array{doc_type?:string,title?:string,confidentiality?:string,description?:string,tags?:string}  $meta
     */
    public function create(UploadedFile $file, array $meta = []): Document
    {
        $this->assertUploadable($file);

        return DB::transaction(function () use ($file, $meta): Document {
            $document = Document::create([
                'code' => $this->nextCode(),
                'title' => $meta['title'] ?? $this->titleFromFile($file),
                'doc_type' => $meta['doc_type'] ?? 'other',
                'status' => Document::ACTIVE,
                'confidentiality' => $meta['confidentiality'] ?? 'internal',
                'owner_id' => Auth::id(),
                'description' => $meta['description'] ?? null,
                'tags' => $meta['tags'] ?? null,
                'version_count' => 0,
            ]);

            $this->addVersion($document, $file, $meta['note'] ?? '初始版本', $meta['version_no'] ?? null);

            return $document->refresh();
        });
    }

    /**
     * 追加版本（默认版本号自动递增 A→B→…）。
     */
    public function addVersion(Document $document, UploadedFile $file, ?string $note = null, ?string $versionNo = null): DocumentVersion
    {
        $this->assertUploadable($file);

        $versionNo = $versionNo ?: $this->nextVersionNo($document);

        if ($document->versions()->where('version_no', $versionNo)->exists()) {
            throw new RuntimeException("版本号 {$versionNo} 已存在，请换一个。");
        }

        $path = $file->store(
            trim((string) config('electronics-bom.documents.path', 'electronics-bom/documents'), '/').'/'.date('Y/m'),
            $this->disk()
        );

        return DB::transaction(function () use ($document, $file, $path, $versionNo, $note): DocumentVersion {
            $checksum = null;
            $full = Storage::disk($this->disk())->path($path);
            if (is_file($full)) {
                $checksum = hash_file('sha256', $full) ?: null;
            }

            DocumentVersion::query()
                ->where('document_id', $document->id)
                ->update(['is_current' => false]);

            $version = DocumentVersion::create([
                'document_id' => $document->id,
                'version_no' => $versionNo,
                'disk' => $this->disk(),
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType(),
                'size' => (int) $file->getSize(),
                'checksum' => $checksum,
                'note' => $note,
                'uploaded_by' => Auth::id(),
                'is_current' => true,
            ]);

            $document->forceFill([
                'current_version_id' => $version->id,
                'version_count' => $document->versions()->count(),
            ])->save();

            return $version;
        });
    }

    /**
     * 回滚到指定历史版本（只改指针）。
     */
    public function rollback(Document $document, int $versionId): DocumentVersion
    {
        $version = $document->versions()->whereKey($versionId)->firstOrFail();

        DB::transaction(function () use ($document, $version): void {
            DocumentVersion::query()->where('document_id', $document->id)->update(['is_current' => false]);
            $version->forceFill(['is_current' => true])->save();
            $document->forceFill(['current_version_id' => $version->id])->save();
        });

        return $version;
    }

    /** 下一个版本号：A…Z，之后 AA、AB… */
    public function nextVersionNo(Document $document): string
    {
        $count = $document->versions()->count();

        return $this->letterSequence($count);
    }

    public function letterSequence(int $index): string
    {
        $result = '';
        $index = max(0, $index);

        do {
            $result = chr(65 + ($index % 26)).$result;
            $index = intdiv($index, 26) - 1;
        } while ($index >= 0);

        return $result;
    }

    public function nextCode(): string
    {
        $prefix = 'DOC-'.date('ym').'-';
        $last = Document::withTrashed()->where('code', 'like', $prefix.'%')->orderByDesc('id')->value('code');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function titleFromFile(UploadedFile $file): string
    {
        return Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 190, '');
    }

    public function assertUploadable(UploadedFile $file): void
    {
        if (Gate::denies('bom.edit')) {
            abort(403, '没有上传文档的权限（bom.edit）。');
        }

        $ext = strtolower($file->getClientOriginalExtension());

        if (! in_array($ext, $this->allowedExtensions(), true)) {
            throw new RuntimeException("不支持的文件类型：.{$ext}");
        }

        if ((int) $file->getSize() > $this->maxBytes()) {
            throw new RuntimeException('文件超过 '.round($this->maxBytes() / 1048576).' MB 限制。');
        }
    }

    /** 关联到业务对象（重复关联幂等）。 */
    public function link(Document $document, string $type, int $targetId, string $role = 'attachment', ?string $note = null): DocumentLink
    {
        if (! array_key_exists($type, DocumentLink::TARGETS)) {
            throw new RuntimeException("不支持的关联类型：{$type}");
        }

        return DocumentLink::query()->firstOrCreate(
            ['document_id' => $document->id, 'linkable_type' => $type, 'linkable_id' => $targetId],
            ['role' => $role, 'note' => $note, 'created_by' => Auth::id()]
        );
    }

    /** 解绑：只删关联，不动文件与版本。 */
    public function unlink(Document $document, string $type, int $targetId): void
    {
        DocumentLink::query()
            ->where('document_id', $document->id)
            ->where('linkable_type', $type)
            ->where('linkable_id', $targetId)
            ->delete();
    }

    /**
     * 密级鉴权：公开/内部任意登录用户；机密/绝密需要对应 Gate，文档负责人与上传人例外。
     */
    public function canAccess(Document $document, ?Authenticatable $user): bool
    {
        if (! $user) {
            return false;
        }

        if (! $document->isRestricted()) {
            return true;
        }

        if ((int) $document->owner_id === (int) $user->getAuthIdentifier()) {
            return true;
        }

        if ($document->versions()->where('uploaded_by', $user->getAuthIdentifier())->exists()) {
            return true;
        }

        $secretIds = (array) config('electronics-bom.documents.secret_user_ids', []);
        if (in_array((int) $user->getAuthIdentifier(), array_map('intval', $secretIds), true)) {
            return true;
        }

        $ability = $document->confidentiality === 'secret' ? 'bom.document.secret' : 'bom.document.confidential';

        return Gate::allows($ability);
    }

    public function assertCanAccess(Document $document, ?Authenticatable $user = null): void
    {
        if (! $this->canAccess($document, $user ?? Auth::user())) {
            abort(403, '该文档为'.$document->levelLabel().'，没有查看权限。');
        }
    }

    /** 下载用的文件绝对路径（同时校验文件是否存在）。 */
    public function filePath(DocumentVersion $version): string
    {
        $disk = Storage::disk($version->disk ?: $this->disk());

        if (! $disk->exists($version->path)) {
            throw new RuntimeException('文件已丢失：'.$version->path);
        }

        return $disk->path($version->path);
    }

    public function fileNameFor(Document $document, DocumentVersion $version): string
    {
        $ext = pathinfo($version->original_name, PATHINFO_EXTENSION);
        $base = Str::slug($document->code.'-'.$version->version_no) ?: $document->code;

        return $ext !== '' ? $base.'.'.$ext : $base;
    }

    /** 软删除（进回收站）。 */
    public function trash(Document $document): void
    {
        $document->delete();
    }

    public function restore(int $documentId): void
    {
        Document::withTrashed()->whereKey($documentId)->firstOrFail()->restore();
    }

    /** 回收站物理清理；返回清理条数。 */
    public function purge(int $days = 30, bool $forceAll = false): int
    {
        $query = Document::onlyTrashed();

        if (! $forceAll) {
            $query->where('deleted_at', '<=', now()->subDays($days));
        }

        $count = 0;

        foreach ($query->get() as $document) {
            foreach ($document->versions as $version) {
                try {
                    Storage::disk($version->disk ?: $this->disk())->delete($version->path);
                } catch (\Throwable) {
                    // 文件已不存在时忽略，元数据仍需清掉
                }
            }

            $document->links()->delete();
            $document->versions()->delete();
            $document->forceDelete();
            $count++;
        }

        return $count;
    }

    /** 文档被哪些对象引用（用于文件中心“关联”列）。 */
    public function linkSummary(Document $document): string
    {
        $links = $document->links()->get();

        if ($links->isEmpty()) {
            return '未关联';
        }

        return $links->take(3)->map(fn (DocumentLink $link) => $link->targetLabel())->implode('；')
            .($links->count() > 3 ? ' 等 '.$links->count().' 处' : '');
    }
}