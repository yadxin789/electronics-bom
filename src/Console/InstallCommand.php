<?php

namespace ElectronicsBom\Console;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'ebom:install {--force : 强制覆盖已发布资源，并在生产环境执行迁移}';

    protected $description = '安装 Electronics BOM：发布配置/模板/视图/资源并执行迁移';

    public function handle(): int
    {
        $force = (bool) $this->option('force');

        foreach (['ebom-config', 'ebom-templates', 'ebom-views', 'ebom-assets', 'ebom-translations'] as $tag) {
            $this->call('vendor:publish', [
                '--tag' => $tag,
                '--force' => $force,
            ]);
        }

        $this->call('migrate', array_filter([
            '--path' => dirname(__DIR__, 2).'/database/migrations',
            '--realpath' => true,
            '--force' => $force,
        ], fn ($value): bool => $value !== false && $value !== null));

        $this->info('Electronics BOM 安装完成。请检查 config/electronics-bom.php 并按 INSTALL.md 配置 Storage 与队列。');

        return self::SUCCESS;
    }
}
