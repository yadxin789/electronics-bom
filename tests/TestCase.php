<?php

namespace ElectronicsBom\Tests;

use ElectronicsBom\ElectronicsBomServiceProvider;
use ElectronicsBom\Providers\AuthServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    /**
     * @param \Illuminate\Foundation\Application $app
     *
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            ElectronicsBomServiceProvider::class,
            AuthServiceProvider::class,
        ];
    }

    /**
     * @param \Illuminate\Foundation\Application $app
     */
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'ebom_testing');
        $app['config']->set('database.connections.ebom_testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        $app['config']->set('electronics-bom.database.connection', null);
        $app['config']->set('electronics-bom.database.table_prefix', 'bom_');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('e', 32)));
        $app['config']->set('filesystems.disks.ebom', [
            'driver' => 'local',
            'root' => storage_path('app/electronics-bom/specs'),
        ]);
    }
}
