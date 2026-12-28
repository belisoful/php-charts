<?php

/**
 * Lines break at gaps
 *
 * A line drawn straight across a missing value invents a measurement nobody
 * took.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Line)
	->setSize(380, 266)
	->setTitle('Sensor readings')
	->setCategories(['1', '2', '3', '4', '5', '6', '7', '8'])
	->addSeries('Reading', [4, 6, 5, null, null, 9, 8, 10]);
