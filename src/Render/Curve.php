<?php

/**
 * Curve class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Render;

/**
 * Curve class.
 *
 * Turns a run of points into the segments of the line through them: straight,
 * stepped, or smoothed.
 *
 * The default smoothing is monotone cubic interpolation (Fritsch–Carlson):
 * the curve passes through every point and, between two points, never leaves
 * the range they span. A cardinal spline, the usual choice, bulges past the
 * data wherever it turns sharply, drawing maxima and minima, even negative
 * values, that were never measured.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Curve
{
	/** Straight segments from point to point. */
	public const string LINEAR = 'linear';
	/** Each value held until the next point. */
	public const string STEP = 'step';
	/** A smooth curve that never overshoots the data. */
	public const string MONOTONE = 'monotone';
	/** A smooth cardinal spline, which may overshoot. */
	public const string CARDINAL = 'cardinal';

	/**
	 * Computes the segments of the line through a run of points.
	 * @param list<array{0: float, 1: float}> $points the points, each a position along the axis the line runs along and a position across it
	 * @param string $mode one of the mode constants
	 * @return list<array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float}> one cubic segment per step: its two control points and its end point; the line starts at the first point
	 */
	public static function segments(array $points, string $mode): array
	{
		$n = count($points);
		if ($n < 2) {
			return [];
		}
		if ($mode === self::STEP) {
			$stepped = [$points[0]];
			for ($i = 1; $i < $n; $i++) {
				$stepped[] = [$points[$i][0], $points[$i - 1][1]];
				$stepped[] = $points[$i];
			}
			return self::straight($stepped);
		}
		if ($mode === self::MONOTONE && $n > 2 && self::increasing($points)) {
			return self::monotone($points);
		}
		if (($mode === self::CARDINAL || $mode === self::MONOTONE) && $n > 2) {
			return self::cardinal($points);
		}
		return self::straight($points);
	}

	/**
	 * Reverses segments, so a line can be traced back to its start.
	 * @param array{0: float, 1: float} $start the point the segments start at
	 * @param list<array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float}> $segments the segments
	 * @return list<array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float}> the segments from the last point back to the start
	 */
	public static function reverse(array $start, array $segments): array
	{
		$reversed = [];
		for ($i = count($segments) - 1; $i >= 0; $i--) {
			$end = $i === 0 ? $start : [$segments[$i - 1][4], $segments[$i - 1][5]];
			$reversed[] = [$segments[$i][2], $segments[$i][3], $segments[$i][0], $segments[$i][1], $end[0], $end[1]];
		}
		return $reversed;
	}

	/**
	 * @param list<array{0: float, 1: float}> $points the points
	 * @return list<array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float}> straight segments, written as cubics
	 */
	private static function straight(array $points): array
	{
		$segments = [];
		for ($i = 1, $n = count($points); $i < $n; $i++) {
			[$ax, $ay] = $points[$i - 1];
			[$bx, $by] = $points[$i];
			$segments[] = [$ax + ($bx - $ax) / 3, $ay + ($by - $ay) / 3, $ax + ($bx - $ax) * 2 / 3, $ay + ($by - $ay) * 2 / 3, $bx, $by];
		}
		return $segments;
	}

	/**
	 * @param list<array{0: float, 1: float}> $points the points
	 * @return bool whether each point is further along than the one before
	 */
	private static function increasing(array $points): bool
	{
		for ($i = 1, $n = count($points); $i < $n; $i++) {
			if ($points[$i][0] - $points[$i - 1][0] <= 1.0e-12) {
				return false;
			}
		}
		return true;
	}

	/**
	 * @param list<array{0: float, 1: float}> $points at least three points, each further along than the one before
	 * @return list<array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float}> the monotone cubic segments
	 */
	private static function monotone(array $points): array
	{
		$n = count($points);
		$h = $slope = [];
		for ($i = 0; $i < $n - 1; $i++) {
			$h[$i] = $points[$i + 1][0] - $points[$i][0];
			$slope[$i] = ($points[$i + 1][1] - $points[$i][1]) / $h[$i];
		}
		$tangent = [$slope[0]];
		for ($i = 1; $i < $n - 1; $i++) {
			if ($slope[$i - 1] * $slope[$i] <= 0) {
				$tangent[$i] = 0.0;
			} else {
				// The weighted harmonic mean keeps the curve inside each interval's range.
				$w1 = 2 * $h[$i] + $h[$i - 1];
				$w2 = $h[$i] + 2 * $h[$i - 1];
				$tangent[$i] = ($w1 + $w2) / ($w1 / $slope[$i - 1] + $w2 / $slope[$i]);
			}
		}
		$tangent[$n - 1] = $slope[$n - 2];
		$segments = [];
		for ($i = 0; $i < $n - 1; $i++) {
			$third = $h[$i] / 3;
			$segments[] = [
				$points[$i][0] + $third,
				$points[$i][1] + $tangent[$i] * $third,
				$points[$i + 1][0] - $third,
				$points[$i + 1][1] - $tangent[$i + 1] * $third,
				$points[$i + 1][0],
				$points[$i + 1][1],
			];
		}
		return $segments;
	}

	/**
	 * @param list<array{0: float, 1: float}> $points at least three points
	 * @return list<array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float}> the segments of a Catmull–Rom spline
	 */
	private static function cardinal(array $points): array
	{
		$n = count($points);
		$segments = [];
		for ($i = 0; $i < $n - 1; $i++) {
			$p0 = $points[max(0, $i - 1)];
			$p1 = $points[$i];
			$p2 = $points[$i + 1];
			$p3 = $points[min($n - 1, $i + 2)];
			$segments[] = [
				$p1[0] + ($p2[0] - $p0[0]) / 6,
				$p1[1] + ($p2[1] - $p0[1]) / 6,
				$p2[0] - ($p3[0] - $p1[0]) / 6,
				$p2[1] - ($p3[1] - $p1[1]) / 6,
				$p2[0],
				$p2[1],
			];
		}
		return $segments;
	}
}
