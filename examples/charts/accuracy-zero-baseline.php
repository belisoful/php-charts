<?php

/**
 * Bars start at zero
 *
 * A bar that does not start at zero exaggerates every difference. Here an axis
 * from 95 to 105 was asked for; the bars are measured from zero all the same,
 * and the chart reports that it overrode the range.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

$chart = Chart::of(ChartType::Bar)
	->setSize(380, 266)
	->setTitle('Output per shift')
	->setCategories(['Early', 'Day', 'Late', 'Night'])
	->addSeries('Units', [98, 101, 97, 103]);
$chart->getYAxis()->setRange(95, 105);

return $chart;
