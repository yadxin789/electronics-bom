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

    /**
     * 每次测试前把包视图重新发布到 testbench 宿主，避免用到旧的已发布副本。
     */
    protected function setUp(): void
    {
        parent::setUp();

        \ElectronicsBom\Observers\BomObserver::resetBuffer();

        \Illuminate\Support\Facades\Artisan::call('vendor:publish', ['--tag' => 'ebom-views', '--force' => true]);
        \Illuminate\Support\Facades\Artisan::call('view:clear');
    }

    /**
     * 清掉 Eloquent 的静态连接解析器，避免泄漏到后面不引导应用的纯单元测试。
     */
    protected function tearDown(): void
    {
        parent::tearDown();

        \Illuminate\Database\Eloquent\Model::unsetConnectionResolver();
    }

    /**
     * 组件层写操作要求已登录用户，测试统一用最小用户登录。
     */
    protected function actingAsBomUser(): \ElectronicsBom\Tests\Support\TestUser
    {
        $user = new \ElectronicsBom\Tests\Support\TestUser(['id' => 1]);
        $this->actingAs($user);

        return $user;
    }
}
