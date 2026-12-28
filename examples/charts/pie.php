<?php

/**
 * Pie
 *
 * Slices are labelled with percentages that add up to 100.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Pie)
	->setTitle('Browser share')
	->setCategories(['Chrome', 'Safari', 'Edge', 'Firefox', 'Other'])
	->addSeries('Share', [64.2, 18.9, 5.1, 3.4, 8.4])
	->setShowValues(true);
