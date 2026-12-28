<?php

/**
 * Limits class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts;

use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Exception\LimitExceededException;

/**
 * Limits class.
 *
 * The ceilings a chart is held to: how large its canvas, its data, its text and
 * its output may be. Every chart carries one, so the cost of drawing it is
 * bounded by numbers the application chose and not by whoever supplied the
 * data. Exceeding one throws {@see LimitExceededException}; nothing is silently
 * cut, because a chart missing half its points is a wrong chart.
 *
 * The defaults suit data an application produced itself. {@see strict()} is the
 * set to start from when the data or the whole specification comes from a
 * request. An instance is immutable; {@see with()} copies it with changes.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Limits
{
	/**
	 * @param int $maxWidth the widest canvas, in pixels (user units for SVG)
	 * @param int $maxHeight the tallest canvas
	 * @param int $maxRasterPixels the most pixels a raster image may allocate, supersampling included
	 * @param int $maxSeries the most series in one chart
	 * @param int $maxPointsPerSeries the most points in one series
	 * @param int $maxTotalPoints the most points in all series together
	 * @param int $maxCategories the most category labels
	 * @param int $maxTextLength the longest title, label or name, in characters; longer text is refused
	 * @param int $maxAnnotations the most annotations
	 * @param int $maxTicks the most ticks on one axis
	 * @param int $maxSpecDepth the deepest nesting of a specification array or JSON document
	 * @param int $maxSpecBytes the longest JSON or CSV document read, in bytes
	 * @param int $maxOutputBytes the longest SVG document written, in bytes
	 * @param float $maxAbsValue the largest magnitude a data value may have
	 */
	public function __construct(
		public readonly int $maxWidth = 4096,
		public readonly int $maxHeight = 4096,
		public readonly int $maxRasterPixels = 16_000_000,
		public readonly int $maxSeries = 64,
		public readonly int $maxPointsPerSeries = 20_000,
		public readonly int $maxTotalPoints = 100_000,
		public readonly int $maxCategories = 5_000,
		public readonly int $maxTextLength = 256,
		public readonly int $maxAnnotations = 64,
		public readonly int $maxTicks = 60,
		public readonly int $maxSpecDepth = 8,
		public readonly int $maxSpecBytes = 8_388_608,
		public readonly int $maxOutputBytes = 33_554_432,
		public readonly float $maxAbsValue = 1.0e100,
	) {
		foreach (get_object_vars($this) as $name => $value) {
			if (!is_finite((float) $value) || $value < 1) {
				throw new InvalidDataException("The limit '{$name}' must be at least 1.");
			}
		}
		if ($this->maxAbsValue > 1.0e150) {
			// Ranges, sums and squares of the data must stay finite.
			throw new InvalidDataException("The limit 'maxAbsValue' must not exceed 1e150.");
		}
		if ($this->maxTicks < 2) {
			throw new InvalidDataException("The limit 'maxTicks' must be at least 2.");
		}
	}

	/**
	 * The limits for input that comes from a request: small enough that one
	 * chart costs a few megabytes and a fraction of a second, large enough for
	 * any chart a person can read.
	 * @return self the strict limits
	 */
	public static function strict(): self
	{
		return new self(
			maxWidth: 2000,
			maxHeight: 2000,
			maxRasterPixels: 4_000_000,
			maxSeries: 24,
			maxPointsPerSeries: 2_000,
			maxTotalPoints: 10_000,
			maxCategories: 500,
			maxTextLength: 120,
			maxAnnotations: 16,
			maxTicks: 30,
			maxSpecDepth: 6,
			maxSpecBytes: 1_048_576,
			maxOutputBytes: 8_388_608,
			maxAbsValue: 1.0e30,
		);
	}

	/**
	 * Copies these limits with some of them replaced.
	 * @param float|int ...$changes the limits to replace, by name
	 * @throws InvalidDataException if a name is not a limit or a value is not valid for it
	 * @return self the changed limits
	 */
	public function with(int|float ...$changes): self
	{
		$values = get_object_vars($this);
		foreach ($changes as $name => $value) {
			if (!is_string($name) || !array_key_exists($name, $values)) {
				throw new InvalidDataException('Unknown limit.');
			}
			$values[$name] = $name === 'maxAbsValue' ? (float) $value : (int) $value;
		}
		return new self(...$values);
	}

	/**
	 * Refuses a count that is over one of these limits.
	 * @param string $limit the name of the limit
	 * @param float|int $actual the count to check
	 * @throws LimitExceededException if the count is over the limit
	 */
	public function check(string $limit, int|float $actual): void
	{
		$allowed = $this->{$limit};
		if ($actual > $allowed) {
			throw new LimitExceededException($limit, $allowed);
		}
	}
}
