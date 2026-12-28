<?php

/**
 * Stacked bars
 *
 * Each bar is the sum of its series. A negative value stacks downward from
 * zero.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Stacking;

return Chart::of(ChartType::Bar)
	->setTitle('Orders by channel')
	->setCategories(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'])
	->addSeries('Web', [12, 15, 9, 22, 18, 25])
	->addSeries('Stores', [14, 13, 11, 24, 21, 30])
	->addSeries('Returns', [-4, -3, -6, -4, -2, -3])
	->setStacking(Stacking::Stacked);
