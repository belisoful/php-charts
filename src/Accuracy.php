<?php

/**
 * Accuracy class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts;

use Belisoful\Charts\Exception\InvalidDataException;

/**
 * Accuracy class.
 *
 * The corrections a chart applies for the well-known ways charts mislead.
 * Every one is on unless turned off, because each default here is the choice
 * that draws the data as it is; turning one off is a decision to make on
 * purpose, with {@see with()}.
 *
 * Some corrections are not optional because their alternative is not a style
 * but an error, and are applied always: a value that cannot be placed on a
 * logarithmic axis is left out and reported, never drawn at the edge; tick
 * labels are rounded to the precision of their step and never repeat; time is
 * placed by its true distance; and a slice, a tile or a bubble never stands
 * for a negative quantity. Whatever a chart had to leave out or override it
 * reports through {@see Chart::getWarnings()}.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Accuracy
{
	/**
	 * @param bool $zeroBaseline bars, areas, histograms, waterfalls and funnels always measure from zero, and an axis minimum or maximum that would cut them is not applied. A bar's length is its value; a truncated axis turns a small difference into a large one.
	 * @param bool $proportionalArea bubbles and polar-area wedges are sized so their area, not their radius, is proportional to the value. Sizing by radius makes a value twice as large look four times as large.
	 * @param bool $breakAtGaps a line or area stops at a missing value and resumes after it. Drawing straight across a gap shows data that was never measured.
	 * @param bool $monotoneCurves smoothed lines use monotone interpolation, which passes through every point without rising above or dipping below the data between them. Ordinary splines overshoot and show peaks that are not there.
	 * @param bool $exactPercentages the rounded percentages shown for the parts of a whole are adjusted, by the largest-remainder method, to add up to exactly 100.
	 * @param bool $groupSmallSlices a pie or donut with more slices than {@see Chart::setMaxSlices()} allows folds the smallest into one "other" slice. Dozens of slivers cannot be compared or even told apart.
	 * @param bool $distinctMarkers each series of points takes its own marker shape as well as its own colour, so series stay distinguishable without colour vision and in monochrome print.
	 * @param bool $translucentOverlap marks that can cover one another (scatter points, bubbles, unstacked areas, overlaid histograms) are drawn translucent, so density and hidden marks show through.
	 */
	public function __construct(
		public readonly bool $zeroBaseline = true,
		public readonly bool $proportionalArea = true,
		public readonly bool $breakAtGaps = true,
		public readonly bool $monotoneCurves = true,
		public readonly bool $exactPercentages = true,
		public readonly bool $groupSmallSlices = true,
		public readonly bool $distinctMarkers = true,
		public readonly bool $translucentOverlap = true,
	) {
	}

	/**
	 * @return self every optional correction turned off: the chart is drawn as most charting tools draw it by default
	 */
	public static function none(): self
	{
		return new self(false, false, false, false, false, false, false, false);
	}

	/**
	 * Copies these settings with some of them changed.
	 * @param bool ...$changes the corrections to turn on or off, by name
	 * @throws InvalidDataException if a name is not a correction
	 * @return self the changed settings
	 */
	public function with(bool ...$changes): self
	{
		$values = get_object_vars($this);
		foreach ($changes as $name => $value) {
			if (!is_string($name) || !array_key_exists($name, $values)) {
				throw new InvalidDataException('Unknown accuracy setting.');
			}
			$values[$name] = $value;
		}
		return new self(...$values);
	}

	/**
	 * @return array<string, bool> the settings by name
	 */
	public function toArray(): array
	{
		return get_object_vars($this);
	}
}
