<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Tests\TestCase;

class InstallUninstallTest extends TestCase
{
    protected static string $sandbox = '';

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        self::$sandbox = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ebom-install-'.bin2hex(random_bytes(4));

        foreach ([
            'config',
            'resources/templates',
            'resources/views',
            'public',
            'lang',
            'storage/app',
        ] as $directory) {
            $path = self::$sandbox.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $directory);

            if (! is_dir($path)) {
                mkdir($path, 0775, true);
            }
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$sandbox !== '' && is_dir(self::$sandbox)) {
            self::deleteDirectory(self::$sandbox);
        }

        parent::tearDownAfterClass();
    }

    protected static function deleteDirectory(string $directory): void
    {
        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $directory.DIRECTORY_SEPARATOR.$entry;

            if (is_dir($path)) {
                self::deleteDirectory($path);
                continue;
            }

            unlink($path);
        }

        rmdir($directory);
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app->setBasePath(self::$sandbox);
        $app->useConfigPath(self::$sandbox.DIRECTORY_SEPARATOR.'config');
        $app->usePublicPath(self::$sandbox.DIRECTORY_SEPARATOR.'public');
        $app->useLangPath(self::$sandbox.DIRECTORY_SEPARATOR.'lang');
        $app->useStoragePath(self::$sandbox.DIRECTORY_SEPARATOR.'storage');
    }

    protected function getBasePath(): string
    {
        return self::$sandbox;
    }

    public function test_install_and_uninstall_are_idempotent_without_published_file_residue(): void
    {
        $config = self::$sandbox.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'electronics-bom.php';
        $views = self::$sandbox.DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views'.DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR.'electronics-bom';

        $this->artisan('ebom:install')->assertExitCode(0);
        $this->assertFileExists($config);
        $this->assertDirectoryExists($views);

        file_put_contents($config, file_get_contents($config)."\n// install-marker\n");
        $this->artisan('ebom:install')->assertExitCode(0);
        $this->assertStringContainsString('install-marker', (string) file_get_contents($config));

        $this->artisan('ebom:uninstall', ['--force' => true])->assertExitCode(0);
        $this->assertFileDoesNotExist($config);
        $this->assertDirectoryDoesNotExist($views);

        $this->artisan('ebom:uninstall', ['--force' => true])->assertExitCode(0);
    }
}
