<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialBarcode;
use ElectronicsBom\Services\MaterialService;
use Livewire\Component;
use RuntimeException;

class MaterialDetail extends Component
{
    public Material $material;

    public string $tab = 'overview';

    public string $newBarcode = '';

    public string $newBarcodeType = 'code128';

    public string $newBarcodeSource = 'manufacturer';

    public function mount(Material $material): void
    {
        $this->material = $material->load([
            'category.parent.parent',
            'brand',
            'barcodes',
            'aliases',
            'mpns.manufacturer',
            'supplierParts.supplier',
            'defaultSupplier',
        ]);

        try {
            app(\ElectronicsBom\Services\SearchService::class)->recordView((int) $material->id);
        } catch (\Throwable) {
            // 查看记录失败不影响页面
        }
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
    }

    public function addBarcode(): void
    {
        $this->validate([
            'newBarcode' => 'required|string|max:128',
            'newBarcodeType' => 'required|string',
            'newBarcodeSource' => 'required|string',
        ]);

        try {
            app(MaterialService::class)->addBarcode($this->material, [
                'value' => $this->newBarcode,
                'type' => $this->newBarcodeType,
                'source' => $this->newBarcodeSource,
                'is_primary' => $this->material->barcodes->isEmpty(),
            ]);
        } catch (RuntimeException $e) {
            $this->addError('newBarcode', $e->getMessage());

            return;
        }

        $this->newBarcode = '';
        $this->material->refresh()->load('barcodes');
        $this->dispatch('ebom-toast', message: '条码已添加');
    }

    public function setPrimary(int $barcodeId): void
    {
        $barcode = MaterialBarcode::query()
            ->where('material_id', $this->material->getKey())
            ->findOrFail($barcodeId);

        $barcode->is_primary = true;
        $barcode->save();

        $this->material->refresh()->load('barcodes');
    }

    public function deleteBarcode(int $barcodeId): void
    {
        MaterialBarcode::query()
            ->where('material_id', $this->material->getKey())
            ->whereKey($barcodeId)
            ->delete();

        $this->material->refresh()->load('barcodes');
    }

    public function render()
    {
        $whereUsed = BomItem::query()
            ->where('material_id', $this->material->getKey())
            ->with(['project'])
            ->limit(50)
            ->get();

        return view('electronics-bom::livewire.materials.show', [
            'whereUsed' => $whereUsed,
            'attachments' => $this->material->attachments()->latest()->get(),
        ])->layout('electronics-bom::layouts.app', ['title' => $this->material->name]);
    }
}