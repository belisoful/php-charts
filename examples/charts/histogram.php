<?php

/**
 * Histogram
 *
 * Given raw samples, the chart chooses the bins and counts what falls in each.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

// Three hundred made-up measurements, bunched around the middle.
$samples = array_map(fn (int $i): float => ($i * 37 % 101 + $i * 53 % 97 + $i * 71 % 89) / 3, range(1, 300));

$chart = Chart::of(ChartType::Histogram)
	->setTitle('Distribution of scores')
	->addSeries('Scores', $samples);
$chart->getYAxis()->setTitle('How many');

return $chart;
