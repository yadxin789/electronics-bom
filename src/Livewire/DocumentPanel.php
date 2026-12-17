<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\Document;
use ElectronicsBom\Models\DocumentLink;
use ElectronicsBom\Services\DocumentService;
use ElectronicsBom\Support\AuthorizesBomActions;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

/**
 * 可嵌入的文档面板：挂在物料详情、BOM 行抽屉、工程详情里，用来上传/挂载/解绑文档。
 */
class DocumentPanel extends Component
{
    use AuthorizesBomActions;

    use WithFileUploads;

    public string $linkableType = 'material';

    public int $linkableId = 0;

    public string $heading = '相关文件';

    public string $docType = 'spec';

    public $file = null;

    public string $attachKeyword = '';

    public bool $showAttach = false;

    public ?string $flash = null;

    public function mount(string $linkableType, int $linkableId, string $heading = '相关文件', string $docType = 'spec'): void
    {
        $this->linkableType = $linkableType;
        $this->linkableId = $linkableId;
        $this->heading = $heading;
        $this->docType = $docType;
    }

    public function updatedFile(): void
    {
        $this->authorizeBom();

        if (! $this->file) {
            return;
        }

        try {
            $document = app(DocumentService::class)->create($this->file, [
                'doc_type' => $this->docType,
                'confidentiality' => 'internal',
            ]);
            app(DocumentService::class)->link($document, $this->linkableType, $this->linkableId);
            $this->flash = '已上传《'.$document->title.'》v'.$document->versionLabel();
        } catch (Throwable $e) {
            $this->flash = '上传失败：'.$e->getMessage();
        }

        $this->reset('file');
    }

    public function toggleAttach(): void
    {
        $this->showAttach = ! $this->showAttach;
    }

    public function attach(int $documentId): void
    {
        $this->authorizeBom();

        $document = Document::query()->findOrFail($documentId);
        app(DocumentService::class)->link($document, $this->linkableType, $this->linkableId);
        $this->flash = '已挂载《'.$document->title.'》';
        $this->attachKeyword = '';
        $this->showAttach = false;
    }

    public function detach(int $linkId): void
    {
        $this->authorizeBom();

        $link = DocumentLink::query()
            ->whereKey($linkId)
            ->where('linkable_type', $this->linkableType)
            ->where('linkable_id', $this->linkableId)
            ->first();

        $link?->delete();
        $this->flash = '已解除关联（文件仍保留在文件中心）';
    }

    public function render()
    {
        $service = app(DocumentService::class);

        $links = DocumentLink::query()
            ->where('linkable_type', $this->linkableType)
            ->where('linkable_id', $this->linkableId)
            ->with(['document.currentVersion'])
            ->latest('id')
            ->get()
            ->filter(fn (DocumentLink $link) => $link->document && $service->canAccess($link->document, Auth::user()));

        $candidates = collect();

        if ($this->showAttach) {
            $keyword = trim($this->attachKeyword);
            $candidates = Document::query()
                ->active()
                ->when($keyword !== '', function ($query) use ($keyword): void {
                    $query->where(fn ($inner) => $inner
                        ->where('code', 'like', '%'.$keyword.'%')
                        ->orWhere('title', 'like', '%'.$keyword.'%'));
                })
                ->with('currentVersion')
                ->latest('id')
                ->limit(8)
                ->get()
                ->reject(fn (Document $document) => $links->contains(fn (DocumentLink $link) => $link->document_id === $document->id));
        }

        return view('electronics-bom::livewire.parts.document-panel', [
            'links' => $links,
            'candidates' => $candidates,
            'types' => Document::TYPES,
            'service' => $service,
        ]);
    }
}