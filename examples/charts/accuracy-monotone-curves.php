<?php

/**
 * Smooth lines stay within the data
 *
 * An ordinary spline overshoots: it dips below and rises above values that
 * were never measured. Monotone smoothing does not.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Line)
	->setSize(380, 266)
	->setTitle('Stock on hand')
	->setCategories(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])
	->addSeries('Items', [0, 0, 0, 90, 100, 100, 100])
	->setSmooth(true);
