<?php

/**
 * Animation class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts;

use Belisoful\Charts\Exception\InvalidDataException;

/**
 * Animation class.
 *
 * Turns on the entrance animation of an SVG chart: bars grow from the
 * baseline, lines draw along their length, slices and points fade in, each
 * mark a moment after the one before.
 *
 * The animation is a fixed CSS stylesheet inside the SVG; there is no script.
 * Only the two numbers here vary, and nothing a chart's data or text holds
 * ever reaches the stylesheet. It runs only for a viewer who has not asked for
 * reduced motion, and every mark's resting state is its true geometry, so a
 * viewer that ignores the stylesheet, a content security policy that blocks
 * inline styles, and every raster format all show the finished chart.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Animation
{
	/**
	 * @param int $duration how long one mark takes to arrive, in milliseconds, from 50 to 10000
	 * @param int $stagger the delay between one mark and the next, in milliseconds, from 0 to 1000
	 * @throws InvalidDataException if a value is out of range
	 */
	public function __construct(public readonly int $duration = 700, public readonly int $stagger = 40)
	{
		if ($duration < 50 || $duration > 10000 || $stagger < 0 || $stagger > 1000) {
			throw new InvalidDataException('An animation lasts from 50 to 10000 ms with a stagger from 0 to 1000 ms.');
		}
	}
}
