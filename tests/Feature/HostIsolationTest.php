<?php

namespace ElectronicsBom\Tests\Feature;

use PHPUnit\Framework\TestCase;

class HostIsolationTest extends TestCase
{
    public function test_no_legacy_command_prefix_in_source(): void
    {
        $root = dirname(__DIR__, 2);
        $hits = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root.'/src')) as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            if (str_contains((string) file_get_contents($file->getPathname()), 'power'.'bom:')) {
                $hits[] = $file->getPathname();
            }
        }

        $this->assertSame([], $hits);
    }

    public function test_both_service_providers_are_registered_in_composer(): void
    {
        $composer = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/composer.json'), true);
        $providers = $composer['extra']['laravel']['providers'] ?? [];

        $this->assertContains('ElectronicsBom\\ElectronicsBomServiceProvider', $providers);
        $this->assertContains('ElectronicsBom\\Providers\\AuthServiceProvider', $providers);
    }
}
