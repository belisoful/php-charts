<?php

/**
 * Small slices are grouped
 *
 * A pie with a dozen slivers cannot be read. The smallest slices fold into
 * one, labelled "Other".
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Pie)
	->setSize(380, 266)
	->setTitle('Votes')
	->setCategories(['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'])
	->addSeries('Votes', [340, 280, 150, 90, 12, 11, 9, 8, 7, 6, 5, 4])
	->setMaxSlices(5);
