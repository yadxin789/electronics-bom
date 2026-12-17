<?php

namespace ElectronicsBom\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class UninstallCommand extends Command
{
    protected $signature = 'ebom:uninstall {--force : 不询问，直接回滚迁移并清理已发布资源}';

    protected $description = '卸载 Electronics BOM：回滚迁移并清理已发布资源（默认保留规格书文件）';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('将回滚 Electronics BOM 的数据库迁移并删除已发布的包资源，是否继续？', false)) {
            $this->warn('已取消卸载。');

            return self::SUCCESS;
        }

        $this->call('migrate:rollback', [
            '--path' => dirname(__DIR__, 2).'/database/migrations',
            '--realpath' => true,
            '--force' => true,
        ]);

        File::delete($this->laravel->configPath('electronics-bom.php'));
        File::deleteDirectory($this->laravel->resourcePath('templates/electronics-bom'));
        File::deleteDirectory($this->laravel->resourcePath('views/vendor/electronics-bom'));
        File::deleteDirectory($this->laravel->publicPath('vendor/electronics-bom'));
        File::deleteDirectory($this->laravel->langPath('vendor/electronics-bom'));

        $this->info('Electronics BOM 已卸载。规格书与附件文件保留在 Storage 磁盘中，请按需要手工清理。');

        return self::SUCCESS;
    }
}
