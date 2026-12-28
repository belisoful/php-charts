<?php

/**
 * Funnel
 *
 * Stages of a process, each as wide as what is left.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Funnel)
	->setTitle('From visit to sale')
	->setCategories(['Visits', 'Sign-ups', 'Trials', 'Paid'])
	->addSeries('People', [5000, 1800, 600, 240]);
