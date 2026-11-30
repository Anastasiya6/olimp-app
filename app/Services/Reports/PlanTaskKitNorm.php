<?php

namespace App\Services\Reports;

class PlanTaskKitNorm
{
    public static function calculate(array $item, int $kitQuantity): array
    {
        $norm = $item['print_value'];
        $kitNorm = $norm * $kitQuantity;
        $coefficient = $item['sort'] == 0 ? $item['multiplier'] : 1;
        $calculation = str_replace('.', ',', "{$norm}*{$kitQuantity}={$kitNorm}");
        $total = round($kitNorm * $coefficient, 3);
        $coefficientCalculation = str_replace('.', ',', "*{$coefficient} = {$total}");

        return [$calculation, $coefficientCalculation];
    }
}
