<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\Material;
use Illuminate\Support\Collection;

/**
 * 物料查重（BOM-49）：料号、封装+参数、MPN 三个维度提示“可能已存在”。
 */
class MaterialDuplicateService
{
    /**
     * @param array<string, mixed> $candidate
     */
    public function find(array $candidate): Collection
    {
        return Material::query()->with('mpns')->get()
            ->filter(function (Material $material) use ($candidate): bool {
                $reasons = $this->reasons($material, $candidate);
                $material->duplicate_reasons = $reasons;

                return $reasons !== [];
            })
            ->values();
    }

    /**
     * @param array<string, mixed> $candidate
     *
     * @return array<int, string>
     */
    public function reasons(Material $material, array $candidate): array
    {
        $reasons = [];

        $partNumber = trim((string) ($candidate['part_number'] ?? ''));
        if ($partNumber !== '' && $material->part_number === $partNumber) {
            $reasons[] = '料号相同';
        }

        $package = trim((string) ($candidate['package'] ?? ''));
        $categoryKey = trim((string) ($candidate['category_key'] ?? ''));
        if ($package !== '' && $categoryKey !== ''
            && $material->package === $package
            && $material->category_key === $categoryKey
            && $this->parameters($material->parameters) === $this->parameters($candidate['parameters'] ?? null)
        ) {
            $reasons[] = '封装、品类与参数相同';
        }

        $mpns = $this->mpns($candidate['mpns'] ?? []);
        if ($mpns !== [] && array_intersect($mpns, $this->mpns($material->mpns->pluck('mpn')->all())) !== []) {
            $reasons[] = 'MPN 相同';
        }

        return $reasons;
    }

    /**
     * @param mixed $parameters
     */
    protected function parameters(mixed $parameters): string
    {
        if (! is_array($parameters)) {
            return (string) $parameters;
        }

        ksort($parameters);

        return json_encode($parameters, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }

    /**
     * @param array<int, mixed> $mpns
     *
     * @return array<int, string>
     */
    protected function mpns(array $mpns): array
    {
        $normalized = array_map(fn ($mpn): string => strtoupper(trim((string) $mpn)), $mpns);

        return array_values(array_filter(array_unique($normalized)));
    }
}
