<?php

namespace ElectronicsBom\Console;

use ElectronicsBom\Dsl\TemplateValidator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use JsonException;

class ValidateTemplateCommand extends Command
{
    protected $signature = 'ebom:dsl:validate {file : .bomtemplate 文件路径}';

    protected $description = '脱离 UI 校验物料模板 DSL 文件';

    public function __construct(
        protected TemplateValidator $validator,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $path = (string) $this->argument('file');

        if (! File::exists($path)) {
            $this->error("文件不存在：{$path}");

            return self::FAILURE;
        }

        $errors = $this->validator->validateJson(File::get($path));

        if ($errors !== []) {
            foreach ($errors as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $this->info('校验通过：JSON 语法与 7 条 DSL 规则均符合。');

        return self::SUCCESS;
    }
}
