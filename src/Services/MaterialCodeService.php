<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\CodeRule;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialCategory;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 料号编码：大类(2 字母) + 中类(2 数字) + 小类(2 数字) + 流水(默认 6 位)。
 * 流水按"中类"独立递增，生成后即锁定，作废不回收。
 */
class MaterialCodeService
{
    public const SERIAL_LENGTH = 6;

    public function preview(MaterialCategory $category, int $count = 1): array
    {
        $owner = $this->assertCategory($category);
        $rule = $this->ruleFor($owner);
        $serial = (int) $rule->next_serial;

        $codes = [];

        for ($i = 0; $i < $count; $i++) {
            $codes[] = $this->compose($category, $serial + $i, (int) $rule->serial_length);
        }

        return $codes;
    }

    /**
     * 生成并占用一个料号（事务 + 行锁 + 冲突重试）。
     */
    public function allocate(MaterialCategory $category): string
    {
        $owner = $this->assertCategory($category);

        return DB::transaction(function () use ($category, $owner): string {
            $rule = CodeRule::query()->where('category_id', $owner->getKey())->lockForUpdate()->first();

            if (! $rule) {
                $rule = CodeRule::create([
                    'category_id' => $owner->getKey(),
                    'prefix' => '',
                    'serial_length' => self::SERIAL_LENGTH,
                    'separator' => '-',
                    'next_serial' => 1,
                ]);
                $rule->refresh();
            }

            $serial = max(1, (int) $rule->next_serial);

            for ($attempt = 0; $attempt < 100; $attempt++) {
                $code = $this->compose($category, $serial + $attempt, (int) $rule->serial_length);

                if (! Material::query()->where('part_number', $code)->exists()) {
                    $rule->next_serial = $serial + $attempt + 1;
                    $rule->save();

                    return $code;
                }
            }

            throw new RuntimeException('该分类料号段已用尽，请检查编码规则');
        });
    }

    /**
     * 批量预留连续号段。
     *
     * @return array<int, string>
     */
    public function reserve(MaterialCategory $category, int $count = 10): array
    {
        $count = max(1, min(1000, $count));
        $owner = $this->assertCategory($category);

        return DB::transaction(function () use ($category, $owner, $count): array {
            $rule = CodeRule::query()->where('category_id', $owner->getKey())->lockForUpdate()->first();

            if (! $rule) {
                $rule = CodeRule::create([
                    'category_id' => $owner->getKey(),
                    'prefix' => '',
                    'serial_length' => self::SERIAL_LENGTH,
                    'separator' => '-',
                    'next_serial' => 1,
                ]);
                $rule->refresh();
            }

            $serial = max(1, (int) $rule->next_serial);
            $codes = [];

            for ($i = 0; $i < $count; $i++) {
                $codes[] = $this->compose($category, $serial + $i, (int) $rule->serial_length);
            }

            $rule->next_serial = $serial + $count;
            $rule->save();

            return $codes;
        });
    }

    /**
     * @return array{ok: bool, errors: array<int, string>}
     */
    public function validate(string $code): array
    {
        $errors = [];
        $code = strtoupper(trim($code));

        if ($code === '') {
            $errors[] = '料号不能为空';
        } elseif (! preg_match('/^[A-Z]{2}\d{10}$/', $code)) {
            $errors[] = '料号应为 2 位字母 + 8 位数字（共 12 位），例如 EL0102000317';
        } else {
            $prefix = substr($code, 0, 2);
            $known = array_map(fn (array $row): string => $row[0], \ElectronicsBom\Support\CategoryCatalog::all());

            if (! in_array($prefix, $known, true)) {
                $errors[] = '未知物料大类前缀：'.$prefix;
            }

            if (Material::query()->where('part_number', $code)->exists()) {
                $errors[] = '料号已存在：'.$this->format($code);
            }
        }

        return ['ok' => $errors === [], 'errors' => $errors];
    }

    public function format(string $code): string
    {
        $code = strtoupper($code);

        if (preg_match('/^[A-Z]{2}\d{10}$/', $code)) {
            return substr($code, 0, 2).'-'.substr($code, 2, 2).'-'.substr($code, 4, 2).'-'.substr($code, 6);
        }

        return $code;
    }

    public function compose(MaterialCategory $category, int $serial, int $serialLength = self::SERIAL_LENGTH): string
    {
        [$major, $middle, $minor] = $category->codeSegments();

        if (! preg_match('/^[A-Z]{2}$/', $major)) {
            throw new RuntimeException('大类编码必须是 2 位大写字母');
        }

        $serialLength = max(4, min(9, $serialLength));
        $max = (int) str_repeat('9', $serialLength);

        if ($serial < 1 || $serial > $max) {
            throw new RuntimeException('流水号超出规则位数');
        }

        return $major.$middle.$minor.str_pad((string) $serial, $serialLength, '0', STR_PAD_LEFT);
    }

    protected function assertCategory(MaterialCategory $category): MaterialCategory
    {
        if (! $category->exists) {
            throw new RuntimeException('请先选择物料分类');
        }

        if (! $category->isValidForMaterial()) {
            throw new RuntimeException('料号必须挂在中类或小类上，请选择更具体的分类');
        }

        return $category->sequenceOwner();
    }

    protected function ruleFor(MaterialCategory $owner): CodeRule
    {
        $rule = CodeRule::query()->where('category_id', $owner->getKey())->first();

        if ($rule) {
            return $rule;
        }

        return CodeRule::create([
            'category_id' => $owner->getKey(),
            'prefix' => '',
            'serial_length' => self::SERIAL_LENGTH,
            'separator' => '-',
            'next_serial' => 1,
        ]);
    }
}