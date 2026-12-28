<?php

/**
 * Animation
 *
 * Bars grow, lines draw themselves, slices and points fade in. It is CSS
 * inside the SVG: no script. Reload the page to see it play.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Animation;
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Series;

return Chart::of(ChartType::Bar)
	->setTitle('Sign-ups')
	->setCategories(['Mon', 'Tue', 'Wed', 'Thu', 'Fri'])
	->addSeries('New', [34, 41, 38, 52, 61])
	->addSeries(Series::of('Seven-day average', [36, 38, 40, 44, 49])->setType(ChartType::Line))
	->setAnimation(new Animation(duration: 900, stagger: 80));
