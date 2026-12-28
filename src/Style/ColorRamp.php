<?php

/**
 * ColorRamp class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Style;

use Belisoful\Charts\Exception\InvalidDataException;

/**
 * ColorRamp class.
 *
 * A continuous run of colour for encoding a magnitude, as a heatmap does. The
 * built-in ramps are ordered in lightness, so a larger value always reads as
 * further along; the rainbow ramp is deliberately absent, because its uneven
 * lightness invents edges in smooth data and hides real ones.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class ColorRamp
{
	/** The ramps {@see named()} knows. */
	public const array NAMES = ['viridis', 'blues', 'oranges', 'grays', 'diverging'];

	/** @var list<Color> the colours at evenly spaced stops */
	private array $stops;

	/**
	 * @param array<array-key, mixed> $stops two to 32 colours, evenly spaced from the low end to the high
	 * @param bool $diverging whether the middle of the ramp stands for a neutral value
	 * @throws InvalidDataException if the stop count is out of range or a colour does not parse
	 */
	public function __construct(array $stops, private bool $diverging = false)
	{
		if (count($stops) < 2 || count($stops) > 32) {
			throw new InvalidDataException('A colour ramp holds from 2 to 32 stops.');
		}
		$this->stops = (new Palette($stops))->colors();
	}

	/**
	 * @param string $name one of {@see NAMES}
	 * @throws InvalidDataException if the name is not a known ramp
	 * @return self the ramp
	 */
	public static function named(string $name): self
	{
		return match ($name) {
			'viridis' => new self(['#440154', '#472d7b', '#3b528b', '#2c728e', '#21918c', '#28ae80', '#5ec962', '#addc30', '#fde725']),
			'blues' => new self(['#f7fbff', '#c6dbef', '#6baed6', '#2171b5', '#08306b']),
			'oranges' => new self(['#fff5eb', '#fdd0a2', '#fd8d3c', '#d94801', '#7f2704']),
			'grays' => new self(['#f7f7f7', '#bdbdbd', '#636363', '#1a1a1a']),
			'diverging' => new self(['#2166ac', '#67a9cf', '#d1e5f0', '#f7f7f7', '#fddbc7', '#ef8a62', '#b2182b'], true),
			default => throw new InvalidDataException('Unknown colour ramp name.'),
		};
	}

	/**
	 * @return bool whether the middle of the ramp stands for a neutral value
	 */
	public function isDiverging(): bool
	{
		return $this->diverging;
	}

	/**
	 * @param float $t the position along the ramp, 0 to 1; clamped, and NAN is 0
	 * @return Color the colour there
	 */
	public function at(float $t): Color
	{
		$t = is_nan($t) ? 0.0 : max(0.0, min(1.0, $t));
		$scaled = $t * (count($this->stops) - 1);
		$index = (int) floor($scaled);
		if ($index >= count($this->stops) - 1) {
			return $this->stops[count($this->stops) - 1];
		}
		return $this->stops[$index]->mix($this->stops[$index + 1], $scaled - $index);
	}
}
