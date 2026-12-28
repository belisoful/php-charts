<?php

/**
 * Scatter
 *
 * Points placed by two values. Each series gets its own marker shape as well
 * as its own colour.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

$chart = Chart::of(ChartType::Scatter)
	->setTitle('Height and weight')
	->addSeries('Group A', [[152, 48], [158, 55], [161, 52], [165, 61], [168, 58], [171, 66], [174, 70], [178, 69], [181, 77], [185, 82]])
	->addSeries('Group B', [[150, 58], [155, 63], [160, 70], [163, 66], [167, 74], [170, 79], [173, 76], [177, 85], [180, 88], [184, 93]]);
$chart->getXAxis()->setTitle('Height (cm)');
$chart->getYAxis()->setTitle('Weight (kg)');

return $chart;
