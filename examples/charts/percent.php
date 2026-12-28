<?php

/**
 * Stacked to 100 %, lying down
 *
 * Every bar is the same length, so only the proportions are compared. The
 * percentages on each bar add up to exactly 100.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Stacking;

return Chart::of(ChartType::Bar)
	->setTitle('Would you recommend us?')
	->setCategories(['North', 'South', 'East', 'West'])
	->addSeries('Yes', [42, 35, 29, 51])
	->addSeries('Not sure', [10, 12, 9, 7])
	->addSeries('No', [14, 23, 16, 8])
	->setStacking(Stacking::Percent)
	->setHorizontal(true)
	->setShowValues(true);
