<?php

/**
 * Percentages add up to 100
 *
 * Three equal thirds, each rounded on its own, come to 99 %. The remainder is
 * given to the slices that were rounded down the most.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Pie)
	->setSize(380, 266)
	->setTitle('Three equal shares')
	->setCategories(['One', 'Two', 'Three'])
	->addSeries('Share', [1, 1, 1])
	->setShowValues(true);
