<?php

/**
 * Style class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Render;

use Belisoful\Charts\Style\Color;

/**
 * Style class.
 *
 * How a shape is painted: its fill, its outline, and how it arrives when the
 * chart is animated.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Style
{
	/**
	 * @param null|Color $fill the colour inside the shape, or null for none
	 * @param null|Color $stroke the colour of the outline, or null for none
	 * @param float $width the width of the outline
	 * @param list<float> $dash the lengths of the outline's dashes and gaps, or empty for a solid line
	 * @param bool $crisp whether edges snap to pixels, for straight rules and bars
	 * @param null|Motion $motion how the shape arrives when animated
	 * @param int $step the shape's turn among those animated, for staggering
	 */
	public function __construct(
		public readonly ?Color $fill = null,
		public readonly ?Color $stroke = null,
		public readonly float $width = 1.0,
		public readonly array $dash = [],
		public readonly bool $crisp = false,
		public readonly ?Motion $motion = null,
		public readonly int $step = 0,
	) {
	}

	/**
	 * @param Color $color the fill colour
	 * @param null|Motion $motion how the shape arrives when animated
	 * @param int $step the shape's turn among those animated
	 * @return self a filled shape with no outline
	 */
	public static function fill(Color $color, ?Motion $motion = null, int $step = 0): self
	{
		return new self(fill: $color, motion: $motion, step: $step);
	}

	/**
	 * @param Color $color the line colour
	 * @param float $width the line width
	 * @param list<float> $dash the dash pattern, or empty for solid
	 * @param bool $crisp whether the line snaps to pixels
	 * @return self an outline with no fill
	 */
	public static function stroke(Color $color, float $width = 1.0, array $dash = [], bool $crisp = false): self
	{
		return new self(stroke: $color, width: $width, dash: $dash, crisp: $crisp);
	}
}
