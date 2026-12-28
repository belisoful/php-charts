<?php

/**
 * Heatmap
 *
 * Each series is a row. A missing value is an empty cell, not a zero.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Heatmap)
	->setTitle('Visitors by hour')
	->setCategories(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])
	->addSeries('Morning', [12, 14, 16, 13, 18, 6, 4])
	->addSeries('Noon', [25, 29, 32, 27, 34, 16, 11])
	->addSeries('Evening', [13, 16, null, 15, 21, 29, 17])
	->setColorRamp('blues')
	->setShowValues(true);
