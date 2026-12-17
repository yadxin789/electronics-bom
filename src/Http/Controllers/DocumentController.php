<?php

namespace ElectronicsBom\Http\Controllers;

use ElectronicsBom\Models\Document;
use ElectronicsBom\Models\DocumentVersion;
use ElectronicsBom\Services\ArchivePackageService;
use ElectronicsBom\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * 文档下载 / 在线预览 / 批量归档。三条路由都不经过 Livewire，直接走 response。
 */
class DocumentController extends Controller
{
    public function __construct(
        protected DocumentService $documents,
        protected ArchivePackageService $archives
    ) {
    }

    /** 下载当前版本（或指定版本）。 */
    public function download(Request $request, Document $document)
    {
        $this->documents->assertCanAccess($document, $request->user());

        $version = $this->resolveVersion($request, $document);

        return response()->download(
            $this->documents->filePath($version),
            $this->documents->fileNameFor($document, $version)
        );
    }

    /** 浏览器内预览（PDF / 图片），其他类型回落到下载。 */
    public function preview(Request $request, Document $document)
    {
        $this->documents->assertCanAccess($document, $request->user());

        $version = $this->resolveVersion($request, $document);
        $path = $this->documents->filePath($version);

        if (! $version->isPreviewable()) {
            return response()->download($path, $this->documents->fileNameFor($document, $version));
        }

        return response()->file($path, [
            'Content-Type' => $version->mime ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.$this->documents->fileNameFor($document, $version).'"',
        ]);
    }

    /** 批量归档：ids=1,2,3 或 ids[]=1&ids[]=2。 */
    public function archive(Request $request)
    {
        $raw = $request->input('ids', []);
        $ids = is_array($raw) ? $raw : explode(',', (string) $raw);
        $ids = array_values(array_filter(array_map('intval', $ids)));

        if ($ids === []) {
            abort(400, '请选择要打包的文档。');
        }

        $documents = Document::query()->whereIn('id', $ids)->with('currentVersion')->get()
            ->filter(fn (Document $document) => $this->documents->canAccess($document, $request->user()));

        if ($documents->isEmpty()) {
            abort(403, '选中的文档都没有下载权限。');
        }

        $package = $this->archives->build($documents);

        return response()->download($package['path'], $package['name'])->deleteFileAfterSend(true);
    }

    protected function resolveVersion(Request $request, Document $document): DocumentVersion
    {
        $versionId = (int) $request->integer('version');

        if ($versionId > 0) {
            return $document->versions()->whereKey($versionId)->firstOrFail();
        }

        $version = $document->currentVersion;

        if (! $version) {
            abort(404, '该文档还没有任何版本文件。');
        }

        return $version;
    }
}