<?php

namespace ElectronicsBom\Tests\Unit;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\QuoteTier;
use ElectronicsBom\Services\CostCalculator;
use ElectronicsBom\Services\QuantityCalculator;
use ElectronicsBom\Services\QuoteTierMatcher;
use PHPUnit\Framework\TestCase;

class CostBoundaryTest extends TestCase
{
    public function test_equal_moq_and_cross_tier_select_expected_price(): void
    {
        $matcher = new QuoteTierMatcher();
        $tiers = collect([
            new QuoteTier(['moq' => 100, 'unit_price' => 2.0000]),
            new QuoteTier(['moq' => 1000, 'unit_price' => 1.5000]),
        ]);

        $this->assertSame(2.0, (float) $matcher->match($tiers, 100)['tier']->unit_price);
        $this->assertFalse($matcher->match($tiers, 100)['below_moq']);
        $this->assertSame(1.5, (float) $matcher->match($tiers, 1000)['tier']->unit_price);
    }

    public function test_below_minimum_moq_uses_lowest_tier_with_warning(): void
    {
        $tiers = collect([
            new QuoteTier(['moq' => 100, 'unit_price' => 2.0000]),
            new QuoteTier(['moq' => 1000, 'unit_price' => 1.5000]),
        ]);

        $result = (new QuoteTierMatcher())->match($tiers, 10);

        $this->assertTrue($result['below_moq']);
        $this->assertSame(2.0, (float) $result['tier']->unit_price);
    }

    public function test_empty_tiers_and_excluded_items_are_handled_without_zero_costing(): void
    {
        $matcher = new QuoteTierMatcher();
        $this->assertNull($matcher->match(collect(), 100)['tier']);
        $this->assertFalse($matcher->match(collect(), 100)['below_moq']);

        $material = new Material(['part_number' => 'NO-PRICE']);
        $material->setRelation('quoteTiers', collect());
        $item = new BomItem(['quantity' => 2, 'flags' => []]);
        $item->setRelation('material', $material);

        $calculator = new CostCalculator($matcher, new QuantityCalculator());
        $missing = $calculator->forItem($item, 100);

        $this->assertTrue($missing['missing_price']);
        $this->assertNull($missing['line_cost_minor']);

        $excluded = new BomItem([
            'quantity' => 2,
            'flags' => [BomItem::FLAG_EXCLUDE_COST],
        ]);
        $result = $calculator->forItem($excluded, 100);

        $this->assertSame(0, $result['line_cost_minor']);
        $this->assertFalse($result['missing_price']);
    }
}
