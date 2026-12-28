<?php

/**
 * Bubbles are sized by area
 *
 * Scale a bubble's radius by its value and a value twice as large looks four
 * times as large. The three bubbles here stand for 10, 20 and 40.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Bubble)
	->setSize(380, 266)
	->setTitle('10, 20 and 40')
	->addSeries('Size', [[1, 1, 10], [2, 1, 20], [3, 1, 40]]);
