<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\Attachment;
use Illuminate\Support\Facades\Auth;
use ElectronicsBom\Support\AuthorizesBomActions;
use Livewire\Component;
use Livewire\WithFileUploads;

class AttachmentPanel extends Component
{
    use AuthorizesBomActions;

    use WithFileUploads;

    public string $attachableType = '';

    public int $attachableId;

    public string $category = Attachment::SPEC;

    public $file;

    public function mount(string $attachableType, int $attachableId): void
    {
        $this->attachableType = $attachableType;
        $this->attachableId = $attachableId;
    }

    /**
     * 选中文件即上传，避免二次点击时 file input 已被 morph 丢失引用。
     */
    public function updatedFile(): void
    {
        $this->authorizeBom();
        if ($this->file) {
            $this->upload();
        }
    }

    public function upload(): void
    {
        $this->authorizeBom();
        if (! $this->file) {
            return;
        }

        $this->validate(['file' => 'file|max:20480']);

        $path = $this->file->store(
            config('electronics-bom.storage.path', 'electronics-bom/specs'),
            config('electronics-bom.storage.disk', 'ebom')
        );

        Attachment::create([
            'attachable_type' => $this->attachableType,
            'attachable_id' => $this->attachableId,
            'category' => $this->category,
            'disk' => config('electronics-bom.storage.disk', 'ebom'),
            'path' => $path,
            'original_name' => $this->file->getClientOriginalName(),
            'mime' => $this->file->getMimeType(),
            'size' => $this->file->getSize(),
            'uploaded_by' => Auth::id(),
        ]);

        $this->reset('file');
        session()->flash('ebom.message', '附件已上传');
    }

    public function render()
    {
        return view('electronics-bom::livewire.parts.attachment-panel', [
            'attachments' => Attachment::query()
                ->where('attachable_type', $this->attachableType)
                ->where('attachable_id', $this->attachableId)
                ->latest()->get(),
        ]);
    }
}
