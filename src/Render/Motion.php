<?php

/**
 * Motion enum file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Render;

/**
 * Motion enum.
 *
 * How a mark arrives when a chart is animated. The value is the suffix of the
 * class the SVG stylesheet animates; a mark's resting state is always its true
 * geometry, so a viewer that does not animate shows the finished chart.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
enum Motion: string
{
	/** Grows upward from its bottom edge. */
	case GrowUp = 'gu';
	/** Grows downward from its top edge. */
	case GrowDown = 'gd';
	/** Grows rightward from its left edge. */
	case GrowRight = 'gr';
	/** Grows leftward from its right edge. */
	case GrowLeft = 'gl';
	/** Fades in. */
	case Fade = 'f';
	/** Grows from its centre. */
	case Pop = 'p';
	/** Is drawn along its length. */
	case Draw = 'dr';
}
