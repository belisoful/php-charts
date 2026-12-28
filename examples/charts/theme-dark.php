<?php

/**
 * Themes and palettes
 *
 * Three themes (`light`, `dark`, `print`) and five palettes (`okabe-ito`,
 * `tableau`, `pastel`, `vivid`, `grayscale`), or colours of your own.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Line)
	->setTitle('Sessions')
	->setCategories(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])
	->addSeries('This week', [320, 410, 380, 460, 520, 300, 260])
	->addSeries('Last week', [300, 360, 400, 410, 470, 340, 250])
	->setSmooth(true)
	->setTheme('dark')
	->setPalette(['#56B4E9', '#F0E442']);
