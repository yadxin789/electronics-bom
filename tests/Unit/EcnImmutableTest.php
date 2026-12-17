<?php

namespace ElectronicsBom\Tests\Unit;

use ElectronicsBom\Models\EcnRecord;
use LogicException;
use PHPUnit\Framework\TestCase;

class EcnImmutableTest extends TestCase
{
    public function test_delete_is_rejected(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('ECN 记录不可删除，只能追加。');

        (new EcnRecord(['id' => 1]))->delete();
    }

    public function test_force_delete_is_rejected(): void
    {
        $this->expectException(LogicException::class);

        (new EcnRecord(['id' => 1]))->forceDelete();
    }
}
