<?php

/**
 * Gauge
 *
 * One value against its range, with a band for the part of the range that
 * matters.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Annotation;
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

$chart = Chart::of(ChartType::Gauge)
	->setTitle('Disk used')
	->addSeries('Percent', [72])
	->addAnnotation(Annotation::band('y', 85, 100, 'Nearly full', '#D55E00'));
$chart->getYAxis()->setRange(0, 100);

return $chart;
