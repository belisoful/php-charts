<?php

/**
 * Waterfall
 *
 * Each bar starts where the last one ended, and a total closes the run.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Waterfall)
	->setTitle('From revenue to profit')
	->setCategories(['Revenue', 'Services', 'Returns', 'Costs', 'Tax'])
	->addSeries('Change', [100, 60, -15, -70, -20])
	->setWaterfallTotal('Profit')
	->setShowValues(true);
