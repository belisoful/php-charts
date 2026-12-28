<?php

/**
 * Lines
 *
 * A missing value is a gap in the line, not a straight stroke across it.
 * Reference lines and bands are annotations.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Annotation;
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Line)
	->setTitle('Response time')
	->setSubtitle('Milliseconds, weekly median')
	->setCategories(['W1', 'W2', 'W3', 'W4', 'W5', 'W6', 'W7', 'W8'])
	->addSeries('API', [310, 290, null, 420, 380, 300, 280, 260])
	->addSeries('Web', [450, 470, 440, 520, 610, 480, 430, 410])
	->setSmooth(true)
	->addAnnotation(Annotation::line('y', 500, 'Budget'))
	->addAnnotation(Annotation::band('y', 250, 350, 'Target'));
