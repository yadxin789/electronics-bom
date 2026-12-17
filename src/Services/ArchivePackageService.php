<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\Document;
use RuntimeException;
use ZipArchive;

/**
 * 归档包：把选中文档的“当前版本”打成一个 ZIP，按文档类型分目录。
 *
 * 同步流式打包（200 个文件量级足够快），打包文件放临时目录，下载后即删。
 */
class ArchivePackageService
{
    public function __construct(protected DocumentService $documents)
    {
    }

    /**
     * @param  iterable<Document>  $documents
     * @return array{path:string,name:string,count:int}
     */
    public function build(iterable $documents, string $name = ''): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('服务器未启用 zip 扩展，无法打包下载。');
        }

        $name = $name ?: 'BOM-documents-'.date('Ymd-His');
        $path = tempnam(sys_get_temp_dir(), 'ebom-zip-');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $count = 0;
        $used = [];

        foreach ($documents as $document) {
            $version = $document->currentVersion;

            if (! $version) {
                continue;
            }

            try {
                $file = $this->documents->filePath($version);
            } catch (\Throwable) {
                continue;
            }

            $folder = $document->typeLabel();
            $ext = pathinfo($version->original_name, PATHINFO_EXTENSION);
            $base = $document->code.'_v'.$version->version_no.'_'.pathinfo($version->original_name, PATHINFO_FILENAME);
            $entry = $folder.'/'.$base.($ext !== '' ? '.'.$ext : '');

            $i = 2;
            while (isset($used[$entry])) {
                $entry = $folder.'/'.$base.'_'.$i++.($ext !== '' ? '.'.$ext : '');
            }
            $used[$entry] = true;

            $zip->addFile($file, $entry);
            $count++;
        }

        $zip->addFromString('清单.txt', $this->manifest($documents));
        $zip->close();

        return ['path' => $path, 'name' => $name.'.zip', 'count' => $count];
    }

    protected function manifest(iterable $documents): string
    {
        $lines = ['BOM 文档归档清单', '导出时间：'.now()->format('Y-m-d H:i:s'), ''];

        foreach ($documents as $document) {
            $version = $document->currentVersion;
            $lines[] = implode("\t", [
                $document->code,
                $document->title,
                $document->typeLabel(),
                $version?->version_no ?? '-',
                $version?->original_name ?? '-',
                $document->levelLabel(),
            ]);
        }

        return implode("\r\n", $lines);
    }
}