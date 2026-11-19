<?php

namespace Tests\Unit;

use App\Models\AgriculturalInput;
use App\Models\HarvestRecord;
use PHPUnit\Framework\TestCase;

class ProductionCalculationsUnitTest extends TestCase
{
    public function test_input_total_cost_uses_exact_decimal_multiplication(): void
    {
        $this->assertSame('21280.00', AgriculturalInput::calculateTotalCost('14', '1520.00'));
        $this->assertSame('333.30', AgriculturalInput::calculateTotalCost('3.333', '100.00'));
        $this->assertSame('13.38', AgriculturalInput::calculateTotalCost('1.335', '10.02'));
        $this->assertSame('0.00', AgriculturalInput::calculateTotalCost('10', '0'));
        $this->assertSame('2625.75', AgriculturalInput::calculateTotalCost('1.500', '1750.50'));
    }

    public function test_harvest_unit_conversion_to_kilograms_and_metric_tons(): void
    {
        $this->assertSame('112500.000', HarvestRecord::convertToKilograms('112.5', HarvestRecord::UNIT_TONS));
        $this->assertSame('64500.000', HarvestRecord::convertToKilograms('64500', HarvestRecord::UNIT_KG));
        $this->assertSame('112.500', HarvestRecord::kilogramsToMetricTons('112500.000'));
        $this->assertSame('64.500', HarvestRecord::kilogramsToMetricTons('64500.000'));
    }
}
