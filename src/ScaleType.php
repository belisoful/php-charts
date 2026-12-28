<?php

/**
 * ScaleType enum file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts;

/**
 * ScaleType enum.
 *
 * How an axis maps values to positions.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
enum ScaleType: string
{
	/** Linear for numbers, categories where the data is by category. */
	case Auto = 'auto';
	/** Equal distances are equal differences. */
	case Linear = 'linear';
	/** Equal distances are equal ratios; only positive values can be placed. */
	case Log = 'log';
	/** Values are moments, in seconds since the Unix epoch. */
	case Time = 'time';
}
