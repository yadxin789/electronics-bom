<?php

namespace ElectronicsBom\Dsl;

use ElectronicsBom\Models\BomTemplate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * 模板加载器（C02）：内置模板随包发布，用户模板存库，用户模板优先。
 */
class TemplateLoader
{
    public function __construct(
        protected TemplateValidator $validator,
    ) {
    }

    public function builtinPath(): string
    {
        return dirname(__DIR__, 2).'/resources/templates';
    }

    /**
     * 返回按 categoryKey 索引的模板集合（用户模板覆盖内置模板）。
     */
    public function all(): Collection
    {
        $templates = collect();

        foreach ($this->builtin() as $template) {
            $templates->put($template['categoryKey'], $template);
        }

        foreach ($this->userDefined() as $template) {
            $templates->put($template['categoryKey'], $template);
        }

        return $templates;
    }

    public function for(string $categoryKey): ?array
    {
        return $this->all()->get($categoryKey);
    }

    public function fieldsFor(string $categoryKey): array
    {
        return $this->for($categoryKey)['fields'] ?? [];
    }

    protected function builtin(): Collection
    {
        $path = $this->builtinPath();

        if (! is_dir($path)) {
            return collect();
        }

        $files = glob($path.DIRECTORY_SEPARATOR.'*.bomtemplate') ?: [];

        return collect($files)
            ->map(function (string $file): ?array {
                $content = file_get_contents($file);

                return $content === false ? null : $this->decode($content);
            })
            ->filter()
            ->keyBy(fn (array $template): string => $template['categoryKey'] ?? '');
    }

    protected function userDefined(): Collection
    {
        if (Model::getConnectionResolver() === null) {
            return collect();
        }

        return BomTemplate::query()->userDefined()->get()->map(function (BomTemplate $template): array {
            return [
                'categoryKey' => $template->category_key,
                'name' => $template->name,
                'version' => $template->version,
                'fields' => $template->fields ?? [],
            ];
        })->keyBy('categoryKey');
    }

    protected function decode(string $content): ?array
    {
        $data = json_decode($content, true);

        if (! is_array($data) || $this->validator->validate($data) !== []) {
            return null;
        }

        return $data;
    }
}
