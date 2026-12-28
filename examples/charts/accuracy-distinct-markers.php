<?php

/**
 * Series differ by shape as well as colour
 *
 * Series told apart by colour alone are lost in print and to colour-blind
 * readers.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Scatter)
	->setSize(380, 266)
	->setTitle('Three groups')
	->setPalette('grayscale')
	->addSeries('A', [[1, 2], [2, 3], [3, 2.5], [4, 4]])
	->addSeries('B', [[1, 4], [2, 4.5], [3, 5.5], [4, 6]])
	->addSeries('C', [[1, 6.5], [2, 7], [3, 7.5], [4, 9]]);
