<?php

/**
 * A time axis
 *
 * Points are placed by how far apart they really are, so the eleven days
 * nobody measured show as a gap in the spacing.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\ScaleType;

$chart = Chart::of(ChartType::Line)
	->setTitle('Temperature')
	->addSeries('Outside', [
		['2026-01-01', 4.5], ['2026-01-02', 6.1], ['2026-01-03', 5.2], ['2026-01-05', 2.0],
		['2026-01-16', -3.5], ['2026-01-17', -1.0], ['2026-01-19', 3.4], [new DateTimeImmutable('2026-01-23'), 7.8],
	]);
$chart->getXAxis()->setScale(ScaleType::Time);
$chart->getYAxis()->setTitle('°C');

return $chart;
