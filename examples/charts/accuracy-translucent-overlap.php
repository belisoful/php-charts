<?php

/**
 * Overlapping marks show through
 *
 * Opaque marks hide what is underneath them. Marks that can overlap are drawn
 * translucent, so a crowd looks like a crowd.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

// Two hundred points, most of them near the middle.
$points = array_map(fn (int $i): array => [($i * 37 % 101 + $i * 53 % 97) / 2, ($i * 71 % 89 + $i * 29 % 83) / 2], range(1, 200));

return Chart::of(ChartType::Scatter)
	->setSize(380, 266)
	->setTitle('Two hundred points')
	->addSeries('Points', $points);
