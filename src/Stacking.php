<?php

/**
 * Stacking enum file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts;

/**
 * Stacking enum.
 *
 * How the bar and area series of a chart share a category.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
enum Stacking: string
{
	/** Each series is drawn from the baseline. */
	case None = 'none';
	/** Each series is drawn on top of the one before. */
	case Stacked = 'stacked';
	/** As stacked, with every category scaled to a total of 100%. */
	case Percent = 'percent';
}
