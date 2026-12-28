<?php

/**
 * Candlestick
 *
 * Open, high, low and close for each period. Rising and falling candles differ
 * by fill as well as by colour.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Candlestick)
	->setTitle('ACME, daily')
	->setCategories(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Mon', 'Tue', 'Wed'])
	->addSeries('ACME', [
		[10, 14, 9, 13], [13, 15, 11, 12], [12, 13, 8, 9], [9, 12, 9, 11.5],
		[11.5, 16, 11, 15], [15, 17, 13.5, 14], [14, 14.5, 10, 11], [11, 15, 10.5, 14.5],
	]);
