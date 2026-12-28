<?php

/**
 * One row per observation
 *
 * "Long" data, with one row for each measurement: a series is made for every
 * name found in a column.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

$rows = [
	['month' => 'Jan', 'region' => 'North', 'units' => 40],
	['month' => 'Jan', 'region' => 'South', 'units' => 55],
	['month' => 'Feb', 'region' => 'North', 'units' => 62],
	['month' => 'Feb', 'region' => 'South', 'units' => 48],
	['month' => 'Mar', 'region' => 'North', 'units' => 71],
	['month' => 'Mar', 'region' => 'South', 'units' => 66],
];

return Chart::of(ChartType::Line)
	->setTitle('Units by region')
	->bindPivot($rows, category: 'month', series: 'region', value: 'units');
