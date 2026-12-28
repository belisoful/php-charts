<?php

/**
 * Treemap
 *
 * Parts of a whole as rectangles, each with an area in proportion to its
 * value.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Treemap)
	->setTitle('Where the disk went')
	->setCategories(['Photos', 'Video', 'Music', 'Documents', 'Apps', 'System', 'Other'])
	->addSeries('Gigabytes', [120, 310, 45, 30, 85, 60, 18]);
