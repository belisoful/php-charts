<?php

/**
 * Donut
 *
 * A pie with the middle taken out, where the total is written.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\LegendPosition;

return Chart::of(ChartType::Donut)
	->setTitle('Budget')
	->setCategories(['Rent', 'Food', 'Transport', 'Savings', 'Fun'])
	->addSeries('Spending', [1200, 600, 300, 500, 250])
	->setLegend(LegendPosition::Right);
