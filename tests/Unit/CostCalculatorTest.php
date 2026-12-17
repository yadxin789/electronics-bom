<?php

namespace ElectronicsBom\Tests\Unit;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\QuoteTier;
use ElectronicsBom\Services\CostCalculator;
use ElectronicsBom\Services\QuantityCalculator;
use ElectronicsBom\Services\QuoteTierMatcher;
use PHPUnit\Framework\TestCase;

class CostCalculatorTest extends TestCase
{
    public function test_moq_boundary_uses_matching_tier(): void
    {
        $matcher = new QuoteTierMatcher();
        $tiers = collect([
            new QuoteTier(['moq' => 100, 'unit_price' => 2.0000]),
            new QuoteTier(['moq' => 1000, 'unit_price' => 1.5000]),
        ]);

        $this->assertSame(2.0, (float) $matcher->match($tiers, 100)['tier']->unit_price);
        $this->assertSame(1.5, (float) $matcher->match($tiers, 1000)['tier']->unit_price);
        $this->assertTrue($matcher->match($tiers, 10)['below_moq']);
    }

    public function test_missing_price_is_not_counted_as_zero(): void
    {
        $material = new Material(['part_number' => 'TEST-001']);
        $material->setRelation('quoteTiers', collect());

        $item = new BomItem(['quantity' => 2, 'flags' => []]);
        $item->setRelation('material', $material);

        $calculator = new CostCalculator(new QuoteTierMatcher(), new QuantityCalculator());
        $result = $calculator->forItem($item, 100);

        $this->assertTrue($result['missing_price']);
        $this->assertNull($result['line_cost_minor']);
    }

    public function test_quantity_formula_uses_integer_domain(): void
    {
        $calculator = new QuantityCalculator();

        $this->assertSame(3, $calculator->calculate(2, 1, 0.1));
        $this->assertSame(100, $calculator->calculate(99, 1, 0, 1, 50));
        $this->assertSame(20, $calculator->calculate(11, 1, 0, 0, 1, 10));
    }
}
