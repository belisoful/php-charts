<?php

/**
 * Bubbles
 *
 * A third value sets the size of each point, by area.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

$chart = Chart::of(ChartType::Bubble)
	->setTitle('Markets')
	->setSubtitle('Bubble size is population')
	->addSeries('Countries', [[12, 62, 8], [24, 68, 31], [35, 74, 120], [48, 79, 45], [61, 82, 67], [75, 84, 9]]);
$chart->getXAxis()->setTitle('Income per person (thousands)');
$chart->getYAxis()->setTitle('Life expectancy');

return $chart;
