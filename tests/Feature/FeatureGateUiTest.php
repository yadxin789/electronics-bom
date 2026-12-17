<?php

namespace ElectronicsBom\Tests\Feature;

use ElectronicsBom\Support\FeatureGate;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class FeatureGateUiTest extends TestCase
{
    protected ?Container $previousContainer = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        $container = new Container();
        $container->instance('config', new Repository([
            'electronics-bom' => [
                'features' => [
                    'alternates' => false,
                    'ecn' => true,
                ],
            ],
        ]));
        Container::setInstance($container);
    }

    protected function tearDown(): void
    {
        if ($this->previousContainer !== null) {
            Container::setInstance($this->previousContainer);
        }

        parent::tearDown();
    }

    public function test_disabled_feature_is_not_enabled(): void
    {
        $gate = new FeatureGate();

        $this->assertFalse($gate->enabled('alternates'));
        $this->assertTrue($gate->enabled('ecn'));
    }

    public function test_assert_enabled_throws_for_disabled_feature(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new FeatureGate())->assertEnabled('alternates');
    }
}
