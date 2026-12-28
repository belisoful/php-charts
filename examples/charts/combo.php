<?php

/**
 * Bars and a line on two axes
 *
 * A series can take a type of its own and be measured against a second value
 * axis.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Series;
use Belisoful\Charts\Text\NumberFormat;

$chart = Chart::of(ChartType::Bar)
	->setTitle('Units sold and margin')
	->setCategories(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'])
	->addSeries('Units', [120, 150, 90, 220, 180, 250])
	->addSeries(Series::of('Margin', [12, 15, 9, 22, 18, 25])->setType(ChartType::Line)->setSecondaryAxis(true));
$chart->getYAxis()->setTitle('Units');
$chart->getY2Axis()->setTitle('Margin')->setFormat(new NumberFormat(suffix: '%'));

return $chart;
