<?php

/**
 * LegendPosition enum file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts;

/**
 * LegendPosition enum.
 *
 * Where a chart's legend is drawn, or that it is not.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
enum LegendPosition: string
{
	case Top = 'top';
	case Bottom = 'bottom';
	case Left = 'left';
	case Right = 'right';
	case None = 'none';
}
