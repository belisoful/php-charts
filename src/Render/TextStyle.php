<?php

/**
 * TextStyle class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Render;

use Belisoful\Charts\Style\Color;

/**
 * TextStyle class.
 *
 * How a line of text is drawn and where it sits relative to its anchor point.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class TextStyle
{
	/** The anchor point is the start of the text. */
	public const string START = 'start';
	/** The anchor point is the middle of the text. */
	public const string MIDDLE = 'middle';
	/** The anchor point is the end of the text. */
	public const string END = 'end';
	/** The anchor point is at the top of the text. */
	public const string TOP = 'top';
	/** The anchor point is at the bottom of the text. */
	public const string BOTTOM = 'bottom';

	/**
	 * @param float $size the font size
	 * @param Color $color the text colour
	 * @param bool $bold whether the text is bold
	 * @param string $anchor where the anchor point is along the text: {@see START}, {@see MIDDLE} or {@see END}
	 * @param string $baseline where the anchor point is across the text: {@see TOP}, {@see MIDDLE} or {@see BOTTOM}
	 * @param float $angle the rotation about the anchor point, in degrees clockwise
	 */
	public function __construct(
		public readonly float $size,
		public readonly Color $color,
		public readonly bool $bold = false,
		public readonly string $anchor = self::START,
		public readonly string $baseline = self::MIDDLE,
		public readonly float $angle = 0.0,
	) {
	}

	/**
	 * @param string $anchor where the anchor point is along the text
	 * @param null|string $baseline where the anchor point is across the text; null keeps the current one
	 * @param null|float $angle the rotation in degrees; null keeps the current one
	 * @return self this style, placed differently
	 */
	public function at(string $anchor, ?string $baseline = null, ?float $angle = null): self
	{
		return new self($this->size, $this->color, $this->bold, $anchor, $baseline ?? $this->baseline, $angle ?? $this->angle);
	}

	/**
	 * @param Color $color the text colour
	 * @return self this style in that colour
	 */
	public function in(Color $color): self
	{
		return new self($this->size, $color, $this->bold, $this->anchor, $this->baseline, $this->angle);
	}
}
