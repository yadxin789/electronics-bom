<?php

namespace ElectronicsBom\Tests\Unit;

use ElectronicsBom\Events\BomReleased;
use ElectronicsBom\Events\CostSnapshot;
use ElectronicsBom\Events\EcnEffective;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class IntegrationContractTest extends TestCase
{
    public function test_event_payloads_only_contain_ids_and_version(): void
    {
        foreach ([BomReleased::class, EcnEffective::class, CostSnapshot::class] as $class) {
            $properties = (new ReflectionClass($class))->getConstructor()->getParameters();
            $names = array_map(fn ($parameter): string => $parameter->getName(), $properties);

            $this->assertContains('version', $names);
            foreach ($names as $name) {
                $this->assertMatchesRegularExpression('/^(projectId|snapshotId|ecnId|version)$/', $name);
            }
        }
    }
}
