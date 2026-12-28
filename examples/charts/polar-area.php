<?php

/**
 * Polar area
 *
 * Equal angles, with the value in the area of each wedge.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::PolarArea)
	->setTitle('Wind by direction')
	->setCategories(['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'])
	->addSeries('Hours', [4, 2, 9, 6, 16, 12, 25, 8]);
