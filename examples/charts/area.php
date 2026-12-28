<?php

/**
 * Stacked areas
 *
 * Areas stacked on one another, smoothed without overshooting the data.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Stacking;

return Chart::of(ChartType::Area)
	->setTitle('Traffic by source')
	->setCategories(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug'])
	->addSeries('Search', [30, 34, 31, 42, 48, 45, 52, 60])
	->addSeries('Social', [12, 15, 22, 18, 25, 31, 28, 35])
	->addSeries('Direct', [8, 9, 9, 11, 10, 13, 15, 14])
	->setStacking(Stacking::Stacked)
	->setSmooth(true);
