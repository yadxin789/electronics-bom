<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\Document;
use ElectronicsBom\Models\DocumentVersion;
use ElectronicsBom\Services\ArchivePackageService;
use ElectronicsBom\Services\DocumentService;
use ElectronicsBom\Support\AuthorizesBomActions;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Throwable;

/**
 * 文件中心：12 列清单 + 筛选 + 批量下载/作废/删除 + 版本抽屉 + 回收站 + 批量上传。
 */
class DocumentCenter extends Component
{
    use AuthorizesBomActions;

    use WithFileUploads;

    use WithPagination;

    public string $keyword = '';

    public string $type = '';

    public string $level = '';

    public string $state = 'active'; // active | void | trashed

    public string $tab = 'list';     // list | recycle

    public array $selected = [];

    public ?int $previewId = null;

    public ?int $versionsId = null;

    public bool $showUpload = false;

    public array $uploadFiles = [];

    public string $uploadType = 'spec';

    public string $uploadLevel = 'internal';

    public string $uploadNote = '';

    public ?string $flash = null;

    public string $flashTone = 'ok';

    public function updatedKeyword(): void
    {
        $this->resetPage();
    }

    public function updatedType(): void
    {
        $this->resetPage();
    }

    public function updatedLevel(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab === 'recycle' ? 'recycle' : 'list';
        $this->state = $this->tab === 'recycle' ? 'trashed' : 'active';
        $this->selected = [];
        $this->previewId = null;
        $this->versionsId = null;
        $this->resetPage();
    }

    public function toggleUpload(): void
    {
        $this->showUpload = ! $this->showUpload;
    }

    /** 选中文件即批量入库（一个文件 = 一个文档的 v1）。 */
    public function updatedUploadFiles(): void
    {
        $this->authorizeBom();
        $this->uploadBatch();
    }

    public function uploadBatch(): void
    {
        $this->authorizeBom();

        if ($this->uploadFiles === []) {
            return;
        }

        $this->validate([
            'uploadFiles.*' => 'file|max:'.intdiv((int) config('electronics-bom.documents.max_bytes', 52428800), 1024),
        ]);

        $service = app(DocumentService::class);
        $ok = 0;
        $errors = [];

        foreach ($this->uploadFiles as $file) {
            try {
                $service->create($file, [
                    'doc_type' => $this->uploadType,
                    'confidentiality' => $this->uploadLevel,
                    'note' => $this->uploadNote ?: null,
                ]);
                $ok++;
            } catch (Throwable $e) {
                $errors[] = $file->getClientOriginalName().'：'.$e->getMessage();
            }
        }

        $this->reset('uploadFiles');
        $this->flashTone = $errors === [] ? 'ok' : 'warn';
        $this->flash = "已入库 {$ok} 个文件".($errors ? '；失败 '.count($errors).' 个：'.implode('；', $errors) : '');

        if ($ok > 0) {
            $this->showUpload = false;
        }
    }

    public function preview(int $id): void
    {
        $document = Document::query()->findOrFail($id);
        app(DocumentService::class)->assertCanAccess($document, Auth::user());

        $this->previewId = $this->previewId === $id ? null : $id;
        $this->versionsId = null;
    }

    public function openVersions(int $id): void
    {
        $this->versionsId = $this->versionsId === $id ? null : $id;
        $this->previewId = null;
    }

    public bool $showNewVersion = false;

    public $newVersionFile = null;

    public string $newVersionNote = '';

    public function addVersion(int $documentId): void
    {
        $this->authorizeBom();
        $this->validate(['newVersionFile' => 'required|file']);

        $document = Document::query()->findOrFail($documentId);

        try {
            $version = app(DocumentService::class)->addVersion($document, $this->newVersionFile, $this->newVersionNote ?: null);
            $this->flash = "已上传新版本 v{$version->version_no}";
            $this->flashTone = 'ok';
        } catch (Throwable $e) {
            $this->flash = '上传失败：'.$e->getMessage();
            $this->flashTone = 'warn';
        }

        $this->reset('newVersionFile', 'newVersionNote', 'showNewVersion');
    }

    public function toggleNewVersion(): void
    {
        $this->showNewVersion = ! $this->showNewVersion;
    }

    public function rollback(int $documentId, int $versionId): void
    {
        $this->authorizeBom();

        $document = Document::query()->findOrFail($documentId);
        $version = app(DocumentService::class)->rollback($document, $versionId);

        $this->flash = "已回滚到 v{$version->version_no}";
        $this->flashTone = 'ok';
    }

    public function toggleSelect(int $id): void
    {
        $this->selected = in_array($id, $this->selected, true)
            ? array_values(array_diff($this->selected, [$id]))
            : [...$this->selected, $id];
    }

    public function selectAllVisible(): void
    {
        $ids = $this->query()->limit(50)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->selected = $ids;
    }

    public function clearSelection(): void
    {
        $this->selected = [];
    }

    public function voidSelected(): void
    {
        $this->authorizeBom();

        if ($this->selected === []) {
            return;
        }

        Document::query()->whereIn('id', $this->selected)->update(['status' => Document::VOID]);
        $this->flash = '已作废 '.count($this->selected).' 个文档';
        $this->flashTone = 'warn';
        $this->selected = [];
    }

    public function restoreSelected(): void
    {
        $this->authorizeBom();

        foreach ($this->selected as $id) {
            Document::onlyTrashed()->whereKey($id)->first()?->restore();
        }

        $this->flash = '已恢复 '.count($this->selected).' 个文档';
        $this->flashTone = 'ok';
        $this->selected = [];
    }

    public function trashSelected(): void
    {
        $this->authorizeBom();

        if ($this->selected === []) {
            return;
        }

        Document::query()->whereIn('id', $this->selected)->get()->each->delete();
        $this->flash = '已移入回收站 '.count($this->selected).' 个文档（文件保留）';
        $this->flashTone = 'warn';
        $this->selected = [];
    }

    public function purgeOld(): void
    {
        $this->authorizeBom('bom.delete');

        $days = (int) config('electronics-bom.documents.retention_days', 30);
        $count = app(DocumentService::class)->purge($days);

        $this->flash = "已物理清理 {$count} 个超过 {$days} 天的文档";
        $this->flashTone = 'ok';
    }

    public function downloadSelected()
    {
        $this->authorizeBom('bom.view');

        $ids = $this->selected !== [] ? $this->selected : $this->query()->limit(50)->pluck('id')->all();

        if ($ids === []) {
            $this->flash = '没有可打包的文档';
            $this->flashTone = 'warn';

            return null;
        }

        $documents = Document::query()->whereIn('id', $ids)->with('currentVersion')->get()
            ->filter(fn (Document $document) => app(DocumentService::class)->canAccess($document, Auth::user()));

        $package = app(ArchivePackageService::class)->build($documents, 'BOM-documents-'.date('Ymd-His'));

        $this->flash = "已打包 {$package['count']} 个文件";
        $this->flashTone = 'ok';

        return response()->download($package['path'], $package['name'])->deleteFileAfterSend(true);
    }

    protected function query()
    {
        $query = $this->tab === 'recycle'
            ? Document::onlyTrashed()
            : Document::query();

        if ($this->tab !== 'recycle' && $this->state !== '') {
            $query->where('status', $this->state);
        }

        if (trim($this->keyword) !== '') {
            $keyword = '%'.trim($this->keyword).'%';
            $query->where(function ($inner) use ($keyword): void {
                $inner->where('code', 'like', $keyword)
                    ->orWhere('title', 'like', $keyword)
                    ->orWhere('tags', 'like', $keyword)
                    ->orWhereHas('versions', fn ($version) => $version->where('original_name', 'like', $keyword));
            });
        }

        if ($this->type !== '') {
            $query->where('doc_type', $this->type);
        }

        if ($this->level !== '') {
            $query->where('confidentiality', $this->level);
        }

        return $query->with(['currentVersion', 'links'])->latest('id');
    }

    public function render()
    {
        $preview = $this->previewId ? Document::query()->with(['currentVersion', 'versions', 'links'])->find($this->previewId) : null;
        $versionDoc = $this->versionsId ? Document::query()->with(['versions' => fn ($q) => $q->orderByDesc('id')])->find($this->versionsId) : null;

        return view('electronics-bom::livewire.documents.index', [
            'documents' => $this->query()->paginate(15),
            'preview' => $preview,
            'versionDoc' => $versionDoc,
            'service' => app(DocumentService::class),
            'types' => Document::TYPES,
            'levels' => Document::LEVELS,
            'trashCount' => Document::onlyTrashed()->count(),
            'activeCount' => Document::query()->where('status', Document::ACTIVE)->count(),
            'voidCount' => Document::query()->where('status', Document::VOID)->count(),
        ])->layout('electronics-bom::layouts.app', ['title' => '文件中心']);
    }
}