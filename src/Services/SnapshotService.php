<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\Attachment;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\BomSnapshot;
use Illuminate\Support\Facades\File;
use LogicException;
use ZipArchive;

/**
 * 快照与归档（D11）：只读版本、校验和完整性、规格书/附件打包。
 */
class SnapshotService
{
    public function __construct(
        protected BomChecksumService $checksum,
        protected CostCalculator $cost,
    ) {
    }

    public function create(BomProject $project): BomSnapshot
    {
        $items = $project->items()->with('material.quoteTiers')->orderBy('sort_order')->get();
        $baseVersion = ((string) ($project->version ?: '1.0.0')).'-'.now()->format('YmdHis');
        $version = $baseVersion;
        $suffix = 1;

        while (BomSnapshot::query()->where('project_id', $project->id)->where('version', $version)->exists()) {
            $version = $baseVersion.'-'.$suffix;
            $suffix++;
        }

        $rows = $items->map(function (BomItem $item): array {
            $targetQty = (float) $item->quantity > 0 ? (float) $item->quantity : 1.0;

            return array_merge($item->toArray(), [
                'unit_price_minor' => $this->cost->forItem($item, $targetQty)['unit_price_minor'],
            ]);
        })->all();

        return BomSnapshot::create([
            'project_id' => $project->id,
            'version' => $version,
            'checksum' => $this->checksum->compute($project),
            'meta' => [
                'project' => $project->only(['id', 'name', 'version']),
                'items' => $rows,
                'items_checksum' => $this->itemsHash($rows),
                'ecns' => $project->ecns()->get()->toArray(),
            ],
            'is_readonly' => true,
        ]);
    }

    /**
     * 快照内容自身指纹（用于检测 meta 被篡改，与“当前 BOM 是否一致”是两个概念）。
     *
     * @param  array<int,array<string,mixed>>  $items
     */
    public function itemsHash(array $items): string
    {
        $normalized = array_map(function (array $row): array {
            ksort($row);

            return $row;
        }, $items);

        usort($normalized, fn (array $a, array $b): int => ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0)));

        return hash('sha256', json_encode($normalized, JSON_UNESCAPED_UNICODE));
    }

    /** 快照自身是否被改动过（老快照无指纹时视为可信）。 */
    public function verifyIntegrity(BomSnapshot $snapshot): bool
    {
        $stored = $snapshot->meta['items_checksum'] ?? null;

        if (! $stored) {
            return true;
        }

        return hash_equals((string) $stored, $this->itemsHash((array) ($snapshot->meta['items'] ?? [])));
    }

    public function verify(BomSnapshot $snapshot): bool
    {
        return hash_equals($snapshot->checksum, $this->checksum->compute($snapshot->project));
    }

    public function archive(BomSnapshot $snapshot): string
    {
        if (! $this->verify($snapshot)) {
            throw new LogicException('快照校验和不一致，禁止导出归档包。');
        }

        $directory = storage_path('app/'.config('electronics-bom.storage.path', 'electronics-bom/specs').'/snapshots');
        File::ensureDirectoryExists($directory);
        $path = $directory.DIRECTORY_SEPARATOR.$snapshot->id.'.zip';

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new LogicException('无法创建归档 zip 文件。');
        }

        $zip->addFromString('bom.json', json_encode($snapshot->meta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        $itemIds = $snapshot->project->items()->pluck('id');
        $attachments = Attachment::query()
            ->where('attachable_type', BomProject::class)->where('attachable_id', $snapshot->project_id)
            ->orWhere(function ($query) use ($itemIds): void {
                $query->where('attachable_type', BomItem::class)->whereIn('attachable_id', $itemIds);
            })->get();

        foreach ($attachments as $attachment) {
            $fullPath = storage_path('app/'.$attachment->disk.'/'.$attachment->path);
            if (File::exists($fullPath)) {
                $zip->addFile($fullPath, 'attachments/'.$attachment->id.'-'.$attachment->original_name);
            }
        }

        $zip->close();

        $snapshot->package_path = $path;
        $snapshot->saveMetadata();

        return $path;
    }
}
