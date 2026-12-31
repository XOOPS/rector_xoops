<?php

declare(strict_types=1);

function show(int $count, float $sum, $a, $b)
{
    return number_format($sum, 2) . round($count) . round($a / $b, 1) . number_format((float) $a) . floor(count($a)) . round(...$b);
}

?>
