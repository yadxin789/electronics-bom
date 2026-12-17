<?php

namespace ElectronicsBom\Tests\Unit;

use ElectronicsBom\Dsl\TemplateLoader;
use ElectronicsBom\Dsl\TemplateValidator;
use PHPUnit\Framework\TestCase;

class TemplateOverrideTest extends TestCase
{
    public function test_builtin_templates_are_available(): void
    {
        $loader = new TemplateLoader(new TemplateValidator());

        $this->assertNotNull($loader->for('mos_n'));
        $this->assertNotEmpty($loader->fieldsFor('mos_n'));
    }

    public function test_unknown_category_returns_null(): void
    {
        $loader = new TemplateLoader(new TemplateValidator());

        $this->assertNull($loader->for('__not_exists__'));
    }
}
