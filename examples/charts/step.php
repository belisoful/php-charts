<?php

/**
 * Stepped lines
 *
 * A value that holds until it changes is drawn as steps, not as a slope it
 * never had.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Text\NumberFormat;

$chart = Chart::of(ChartType::Line)
	->setTitle('Interest rate')
	->setCategories(['2019', '2020', '2021', '2022', '2023', '2024', '2025', '2026'])
	->addSeries('Policy rate', [1.75, 0.25, 0.25, 4.25, 5.25, 4.5, 3.75, 3.5])
	->setStep(true)
	->setMarkers(false);
$chart->getYAxis()->setFormat(new NumberFormat(decimals: 2, suffix: '%'));

return $chart;
