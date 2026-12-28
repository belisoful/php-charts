<?php

/**
 * Radar
 *
 * Several measures of the same things, around a circle.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Radar)
	->setTitle('Two designs compared')
	->setCategories(['Speed', 'Power', 'Range', 'Agility', 'Armour', 'Cost'])
	->addSeries('Mark I', [6, 8, 5, 7, 4, 6])
	->addSeries('Mark II', [8, 6, 7, 5, 9, 4]);
