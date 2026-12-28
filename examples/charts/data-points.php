<?php

/**
 * Points from rows
 *
 * For scatter and bubble charts, name the columns that hold x, y and, for
 * bubbles, the size.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

$rows = [
	['city' => 'Avon', 'rent' => 900, 'salary' => 31, 'people' => 40],
	['city' => 'Brill', 'rent' => 1400, 'salary' => 42, 'people' => 210],
	['city' => 'Corby', 'rent' => 1100, 'salary' => 36, 'people' => 95],
	['city' => 'Dale', 'rent' => 2100, 'salary' => 58, 'people' => 640],
	['city' => 'Esk', 'rent' => 1700, 'salary' => 47, 'people' => 330],
];

$chart = Chart::of(ChartType::Bubble)
	->setTitle('Rent, salary and size of five towns')
	->bindPoints('Towns', $rows, x: 'rent', y: 'salary', size: 'people');
$chart->getXAxis()->setTitle('Monthly rent');
$chart->getYAxis()->setTitle('Salary (thousands)');

return $chart;
