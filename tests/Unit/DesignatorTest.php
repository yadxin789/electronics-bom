<?php

namespace ElectronicsBom\Tests\Unit;

use ElectronicsBom\Services\DesignatorService;
use PHPUnit\Framework\TestCase;

class DesignatorTest extends TestCase
{
    public function test_multiple_values_are_normalized_and_deduplicated(): void
    {
        $service = new DesignatorService();

        $this->assertSame(
            ['R1', 'R2', 'C3'],
            $service->normalize(' r1, R2  c3, R1 ')
        );
        $this->assertSame(['U1', 'U2'], $service->normalize(['u1', 'U2', 'U1']));
    }

    public function test_invalid_format_is_rejected(): void
    {
        $service = new DesignatorService();
        $result = $service->validate(['R1', 'BAD-2']);

        $this->assertFalse($result['valid']);
        $this->assertContains('位号 BAD-2 格式无效。', $result['errors']);
    }

    public function test_valid_multi_value_designators_pass_without_database_scope(): void
    {
        $result = (new DesignatorService())->validate(['R1', 'R2', 'C10']);

        $this->assertTrue($result['valid']);
        $this->assertSame(['R1', 'R2', 'C10'], $result['normalized']);
        $this->assertSame([], $result['errors']);
    }
}
