<?php

/**
 * Box plot
 *
 * Given raw samples, the chart works out the quartiles and the whiskers, and
 * draws outliers as points.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Series;

return Chart::of(ChartType::BoxPlot)
	->setTitle('Build time by runner')
	->setCategories(['Linux', 'macOS', 'Windows'])
	->addSeries(Series::boxFromSamples('Minutes', [
		[4, 5, 5, 6, 6, 6, 7, 7, 8, 19],
		[6, 7, 8, 8, 9, 9, 10, 11, 12, 12],
		[9, 10, 12, 13, 13, 14, 15, 17, 18, 31],
	]));
