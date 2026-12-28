<?php

/**
 * Scale interface file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Scale;

/**
 * Scale interface.
 *
 * Maps a value to where it falls along an axis, as a fraction of the axis
 * length, and says where the axis is marked.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
interface Scale
{
	/**
	 * @param float $value a value {@see accepts()} allows
	 * @return float where the value falls: 0 at the start of the axis, 1 at its end, beyond either when outside the axis
	 */
	public function position(float $value): float;

	/**
	 * @param float $value a finite value
	 * @return bool whether the scale can place the value at all
	 */
	public function accepts(float $value): bool;

	/**
	 * @return list<array{0: float, 1: string}> the marks along the axis, each a position from 0 to 1 and its label
	 */
	public function ticks(): array;

	/**
	 * @return float the value at the start of the axis
	 */
	public function min(): float;

	/**
	 * @return float the value at the end of the axis
	 */
	public function max(): float;

	/**
	 * Writes a value the way the axis labels are written.
	 * @param float $value the value
	 * @return string the value as text
	 */
	public function label(float $value): string;
}
