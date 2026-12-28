<?php

/**
 * Sparkline
 *
 * A chart small enough to sit in a line of text or a table cell: no axes, no
 * title, no legend.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;

return Chart::sparkline([3, 5, 4, 8, 6, 9, 12, 10, 14, 13], 160, 40);
