<?php

namespace ElectronicsBom\Tests\Unit;

use ElectronicsBom\Dsl\TemplateValidator;
use PHPUnit\Framework\TestCase;

class TemplateValidatorTest extends TestCase
{
    public function test_valid_template_passes(): void
    {
        $validator = new TemplateValidator();

        $errors = $validator->validate([
            '$schema' => TemplateValidator::SCHEMA,
            'name' => '测试模板',
            'categoryKey' => 'test_part',
            'version' => '1.0.0',
            'fields' => [
                ['fieldId' => 'vds', 'label' => '耐压', 'type' => 'number', 'required' => true, 'min' => 0, 'max' => 100],
            ],
            'meta' => [],
        ]);

        $this->assertSame([], $errors);
    }

    public function test_select_without_enum_values_is_rejected(): void
    {
        $validator = new TemplateValidator();

        $errors = $validator->validate([
            '$schema' => TemplateValidator::SCHEMA,
            'name' => '测试模板',
            'categoryKey' => 'test_part',
            'version' => '1.0.0',
            'fields' => [
                ['fieldId' => 'grade', 'label' => '等级', 'type' => 'select', 'required' => true],
            ],
            'meta' => [],
        ]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('enumValues', implode(' ', $errors));
    }

    public function test_duplicate_field_id_is_rejected(): void
    {
        $validator = new TemplateValidator();

        $errors = $validator->validate([
            '$schema' => TemplateValidator::SCHEMA,
            'name' => '测试模板',
            'categoryKey' => 'test_part',
            'version' => '1.0.0',
            'fields' => [
                ['fieldId' => 'vds', 'type' => 'number', 'required' => true],
                ['fieldId' => 'vds', 'type' => 'number', 'required' => true],
            ],
            'meta' => [],
        ]);

        $this->assertStringContainsString('重复', implode(' ', $errors));
    }

    public function test_invalid_version_is_rejected(): void
    {
        $validator = new TemplateValidator();

        $errors = $validator->validate([
            '$schema' => TemplateValidator::SCHEMA,
            'name' => '测试模板',
            'categoryKey' => 'test_part',
            'version' => 'v1',
            'fields' => [],
            'meta' => [],
        ]);

        $this->assertStringContainsString('语义化版本', implode(' ', $errors));
    }

    public function test_invalid_json_returns_line_and_column_without_fatal(): void
    {
        $errors = (new TemplateValidator())->validateJson("{\n  @\n}");

        $this->assertCount(1, $errors);
        $this->assertMatchesRegularExpression('/^第 \d+ 行第 \d+ 列附近：JSON 语法错误/', $errors[0]);
    }
}
