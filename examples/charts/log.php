<?php

/**
 * A logarithmic axis
 *
 * Each step up the axis is ten times the last. A log axis has no place for
 * zero, so that point is left out and the chart says so.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\ScaleType;
use Belisoful\Charts\Text\NumberFormat;

$chart = Chart::of(ChartType::Line)
	->setTitle('Users')
	->setCategories(['2021', '2022', '2023', '2024', '2025', '2026'])
	->addSeries('Accounts', [0, 120, 1500, 9000, 85000, 640000]);
$chart->getYAxis()->setScale(ScaleType::Log)->setFormat(new NumberFormat(compact: true));

// $chart->getWarnings() after drawing:
// "1 value(s) are zero or negative and have no place on a logarithmic axis; they were left out."

return $chart;
