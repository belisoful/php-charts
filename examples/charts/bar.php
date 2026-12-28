<?php

/**
 * Bars
 *
 * Two series side by side, with each value written on its bar.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Bar)
	->setTitle('Revenue by month')
	->setSubtitle('Thousands of dollars')
	->setCategories(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'])
	->addSeries('2025', [12, 15, 9, 22, 18, 25])
	->addSeries('2026', [14, 13, 16, 24, 21, 30])
	->setShowValues(true);
