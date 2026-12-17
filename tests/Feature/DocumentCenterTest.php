<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Livewire\DocumentCenter;
use ElectronicsBom\Livewire\DocumentPanel;
use ElectronicsBom\Models\Attachment;
use ElectronicsBom\Models\Document;
use ElectronicsBom\Models\DocumentLink;
use ElectronicsBom\Models\DocumentVersion;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Services\ArchivePackageService;
use ElectronicsBom\Services\DocumentService;
use ElectronicsBom\Tests\Support\TestUser;
use ElectronicsBom\Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use ZipArchive;

class DocumentCenterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('ebom');
        $this->actingAsBomUser();
    }

    protected function service(): DocumentService
    {
        return app(DocumentService::class);
    }

    protected function pdf(string $name = '规格书.pdf', string $content = 'PDF-CONTENT'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    protected function makeDocument(string $name = '规格书.pdf', array $meta = []): Document
    {
        return $this->service()->create($this->pdf($name), $meta);
    }

    public function test_create_stores_file_and_first_version(): void
    {
        $document = $this->makeDocument('LM2596 规格书.pdf', ['doc_type' => 'spec']);

        $this->assertMatchesRegularExpression('/^DOC-\d{4}-\d{4}$/', $document->code);
        $this->assertSame('LM2596 规格书', $document->title);
        $this->assertSame('spec', $document->doc_type);
        $this->assertSame(1, $document->version_count);
        $this->assertSame('A', $document->versionLabel());
        $this->assertNotNull($document->current_version_id);

        $version = $document->currentVersion;
        Storage::disk('ebom')->assertExists($version->path);
        $this->assertTrue($version->is_current);
        $this->assertSame(64, strlen((string) $version->checksum));
    }

    public function test_disallowed_extension_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);

        $this->service()->create(UploadedFile::fake()->createWithContent('virus.exe', 'MZ'));
    }

    public function test_add_version_moves_current_and_keeps_old_files(): void
    {
        $document = $this->makeDocument();
        $firstPath = $document->currentVersion->path;

        $second = $this->service()->addVersion($document, $this->pdf('规格书-B.pdf', 'V2'), '供应商改版');

        $document->refresh();
        $this->assertSame('B', $second->version_no);
        $this->assertSame($second->id, $document->current_version_id);
        $this->assertSame(2, $document->version_count);
        $this->assertSame(1, DocumentVersion::query()->where('document_id', $document->id)->where('is_current', true)->count());
        Storage::disk('ebom')->assertExists($firstPath);
        Storage::disk('ebom')->assertExists($second->path);
    }

    public function test_rollback_switches_current_version_pointer(): void
    {
        $document = $this->makeDocument();
        $first = $document->currentVersion;
        $this->service()->addVersion($document, $this->pdf('v2.pdf', 'V2'));

        $this->service()->rollback($document->refresh(), $first->id);

        $document->refresh();
        $this->assertSame($first->id, $document->current_version_id);
        $this->assertSame('A', $document->versionLabel());
        $this->assertTrue($first->fresh()->is_current);
    }

    public function test_next_version_no_continues_after_z(): void
    {
        $this->assertSame('A', $this->service()->letterSequence(0));
        $this->assertSame('Z', $this->service()->letterSequence(25));
        $this->assertSame('AA', $this->service()->letterSequence(26));
        $this->assertSame('AB', $this->service()->letterSequence(27));
    }

    public function test_link_and_unlink_keep_the_file(): void
    {
        $material = Material::create(['part_number' => 'EL0000000101', 'name' => '电阻', 'unit' => 'pcs']);
        $document = $this->makeDocument();
        $path = $document->currentVersion->path;

        $this->service()->link($document, 'material', $material->id);
        $this->service()->link($document, 'material', $material->id); // 幂等

        $this->assertSame(1, DocumentLink::query()->where('document_id', $document->id)->count());

        $this->service()->unlink($document, 'material', $material->id);

        $this->assertSame(0, DocumentLink::query()->where('document_id', $document->id)->count());
        $this->assertTrue(DocumentVersion::query()->where('document_id', $document->id)->exists());
        Storage::disk('ebom')->assertExists($path);
    }

    public function test_confidential_document_requires_permission(): void
    {
        $owner = new TestUser(['id' => 1]);
        $document = $this->makeDocument('机密图纸.pdf', ['doc_type' => 'drawing', 'confidentiality' => 'confidential']);

        $this->assertTrue($this->service()->canAccess($document, $owner));

        $stranger = new TestUser(['id' => 9]);
        $this->assertFalse($this->service()->canAccess($document, $stranger));

        $this->actingAs($stranger);
        $this->get(route('ebom.documents.download', ['document' => $document->id]))->assertForbidden();

        $this->actingAs($owner);
        $this->get(route('ebom.documents.download', ['document' => $document->id]))->assertOk();
    }

    public function test_internal_document_is_readable_by_any_user(): void
    {
        $document = $this->makeDocument();
        $stranger = new TestUser(['id' => 7]);

        $this->assertTrue($this->service()->canAccess($document, $stranger));
    }

    public function test_archive_package_groups_files_by_type(): void
    {
        $spec = $this->makeDocument('spec.pdf', ['doc_type' => 'spec']);
        $drawing = $this->makeDocument('draw.pdf', ['doc_type' => 'drawing']);

        $package = app(ArchivePackageService::class)->build([$spec, $drawing], 'pack');

        $this->assertSame(2, $package['count']);

        $zip = new ZipArchive();
        $zip->open($package['path']);
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $zip->close();

        $this->assertContains('清单.txt', $names);
        $this->assertTrue(collect($names)->contains(fn ($name) => str_starts_with($name, '规格书/')));
        $this->assertTrue(collect($names)->contains(fn ($name) => str_starts_with($name, '图纸/')));

        @unlink($package['path']);
    }

    public function test_purge_removes_trashed_documents_and_files(): void
    {
        $document = $this->makeDocument();
        $path = $document->currentVersion->path;
        $this->service()->trash($document);

        $this->assertSame(1, Document::onlyTrashed()->count());
        $this->assertSame(1, $this->service()->purge(0, true));

        $this->assertSame(0, Document::withTrashed()->count());
        $this->assertSame(0, DocumentVersion::query()->count());
        Storage::disk('ebom')->assertMissing($path);
    }

    public function test_migrate_command_converts_legacy_attachments_idempotently(): void
    {
        Storage::disk('ebom')->put('electronics-bom/specs/legacy.pdf', 'LEGACY');

        $material = Material::create(['part_number' => 'EL0000000102', 'name' => '电容', 'unit' => 'pcs']);
        Attachment::create([
            'attachable_type' => Material::class,
            'attachable_id' => $material->id,
            'category' => 'spec',
            'disk' => 'ebom',
            'path' => 'electronics-bom/specs/legacy.pdf',
            'original_name' => '老规格书.pdf',
            'size' => 6,
        ]);

        Artisan::call('ebom:migrate-documents');

        $this->assertSame(1, Document::query()->count());
        $document = Document::query()->first();
        $this->assertSame('老规格书', $document->title);
        $this->assertSame('A', $document->versionLabel());
        $this->assertSame(1, $document->links()->where('linkable_type', 'material')->count());

        Artisan::call('ebom:migrate-documents');

        $this->assertSame(1, Document::query()->count());
        $this->assertSame(1, DocumentVersion::query()->count());
    }

    public function test_document_center_component_renders_and_voids_selection(): void
    {
        $document = $this->makeDocument('可见文档.pdf');

        Livewire::test(DocumentCenter::class)
            ->assertSee('文件中心')
            ->assertSee('可见文档')
            ->call('toggleSelect', $document->id)
            ->call('voidSelected')
            ->assertSee('已作废');

        $this->assertSame(Document::VOID, $document->fresh()->status);
    }

    public function test_document_center_uploads_batch_and_lists_them(): void
    {
        Livewire::test(DocumentCenter::class)
            ->set('uploadType', 'spec')
            ->set('uploadFiles', [$this->pdf('a.pdf', 'A'), $this->pdf('b.pdf', 'B')])
            ->call('uploadBatch')
            ->assertSee('已入库 2 个文件');

        $this->assertSame(2, Document::query()->count());
    }

    public function test_document_panel_upload_links_to_material(): void
    {
        $material = Material::create(['part_number' => 'EL0000000103', 'name' => '电感', 'unit' => 'pcs']);

        Livewire::test(DocumentPanel::class, [
            'linkableType' => 'material',
            'linkableId' => $material->id,
            'heading' => '物料文件',
        ])->set('file', $this->pdf('电感规格.pdf'))
            ->assertSee('已上传');

        $this->assertSame(1, DocumentLink::query()->where('linkable_type', 'material')->where('linkable_id', $material->id)->count());
    }
}