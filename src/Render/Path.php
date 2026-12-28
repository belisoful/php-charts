<?php

/**
 * Path class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Render;

/**
 * Path class.
 *
 * An outline built from straight lines and cubic curves. Arcs are stored as
 * the curves that approximate them, so every canvas draws the same geometry
 * and a full circle is not the special case it is for an SVG arc command.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Path
{
	/** @var list<array{0: string, 1?: float, 2?: float, 3?: float, 4?: float, 5?: float, 6?: float}> the commands: M, L, C or Z with their coordinates */
	private array $commands = [];

	/**
	 * @param float $x the x of the point a new outline starts at
	 * @param float $y the y of that point
	 * @return $this
	 */
	public function moveTo(float $x, float $y): static
	{
		$this->commands[] = ['M', $x, $y];
		return $this;
	}

	/**
	 * @param float $x the x of the point a straight line is drawn to
	 * @param float $y the y of that point
	 * @return $this
	 */
	public function lineTo(float $x, float $y): static
	{
		$this->commands[] = [$this->commands === [] ? 'M' : 'L', $x, $y];
		return $this;
	}

	/**
	 * @param float $c1x the x of the first control point
	 * @param float $c1y the y of the first control point
	 * @param float $c2x the x of the second control point
	 * @param float $c2y the y of the second control point
	 * @param float $x the x of the point the curve ends at
	 * @param float $y the y of that point
	 * @return $this
	 */
	public function curveTo(float $c1x, float $c1y, float $c2x, float $c2y, float $x, float $y): static
	{
		$this->commands[] = ['C', $c1x, $c1y, $c2x, $c2y, $x, $y];
		return $this;
	}

	/**
	 * Closes the current outline back to where it started.
	 * @return $this
	 */
	public function close(): static
	{
		$this->commands[] = ['Z'];
		return $this;
	}

	/**
	 * Draws a circular arc, joined by a straight line from the current point
	 * (or starting the outline, if there is none).
	 * @param float $cx the x of the centre
	 * @param float $cy the y of the centre
	 * @param float $r the radius
	 * @param float $from the angle the arc starts at, in radians clockwise from the positive x axis
	 * @param float $to the angle the arc ends at; less than $from draws anticlockwise
	 * @return $this
	 */
	public function arc(float $cx, float $cy, float $r, float $from, float $to): static
	{
		$this->lineTo($cx + $r * cos($from), $cy + $r * sin($from));
		$sweep = $to - $from;
		$pieces = (int) max(1, min(64, ceil(abs($sweep) / (M_PI / 2) - 1.0e-9)));
		$delta = $sweep / $pieces;
		$k = 4 / 3 * tan($delta / 4);
		for ($i = 0; $i < $pieces; $i++) {
			$a = $from + $i * $delta;
			$b = $a + $delta;
			$this->curveTo(
				$cx + $r * (cos($a) - $k * sin($a)),
				$cy + $r * (sin($a) + $k * cos($a)),
				$cx + $r * (cos($b) + $k * sin($b)),
				$cy + $r * (sin($b) - $k * cos($b)),
				$cx + $r * cos($b),
				$cy + $r * sin($b),
			);
		}
		return $this;
	}

	/**
	 * Builds a slice of a disc or a ring.
	 * @param float $cx the x of the centre
	 * @param float $cy the y of the centre
	 * @param float $outer the outer radius
	 * @param float $inner the inner radius; zero for a slice that reaches the centre
	 * @param float $from the angle the slice starts at, in radians
	 * @param float $to the angle the slice ends at
	 * @return self the outline of the slice
	 */
	public static function sector(float $cx, float $cy, float $outer, float $inner, float $from, float $to): self
	{
		$path = new self();
		$full = abs($to - $from) >= 2 * M_PI - 1.0e-9;
		if ($inner <= 0) {
			if (!$full) {
				$path->moveTo($cx, $cy);
			}
			return $path->arc($cx, $cy, $outer, $from, $to)->close();
		}
		$path->arc($cx, $cy, $outer, $from, $to);
		if ($full) {
			$path->close()->moveTo($cx + $inner * cos($to), $cy + $inner * sin($to));
		}
		return $path->arc($cx, $cy, $inner, $to, $from)->close();
	}

	/**
	 * @return list<array{0: string, 1?: float, 2?: float, 3?: float, 4?: float, 5?: float, 6?: float}> the commands
	 */
	public function commands(): array
	{
		return $this->commands;
	}

	/**
	 * @return bool whether the path draws nothing
	 */
	public function isEmpty(): bool
	{
		return count($this->commands) < 2;
	}

	/**
	 * Reduces the path to straight segments, for a canvas that has no curves.
	 * @param int $steps the segments each curve becomes
	 * @return list<array{points: list<array{0: float, 1: float}>, closed: bool}> the outlines
	 */
	public function flatten(int $steps = 12): array
	{
		$outlines = [];
		$points = [];
		$x = $y = 0.0;
		foreach ($this->commands as $command) {
			switch ($command[0]) {
				case 'M':
					if (count($points) > 1) {
						$outlines[] = ['points' => $points, 'closed' => false];
					}
					[, $x, $y] = $command;
					$points = [[$x, $y]];
					break;
				case 'L':
					[, $x, $y] = $command;
					$points[] = [$x, $y];
					break;
				case 'C':
					[, $c1x, $c1y, $c2x, $c2y, $ex, $ey] = $command;
					for ($i = 1; $i <= $steps; $i++) {
						$t = $i / $steps;
						$u = 1 - $t;
						$points[] = [
							$u ** 3 * $x + 3 * $u * $u * $t * $c1x + 3 * $u * $t * $t * $c2x + $t ** 3 * $ex,
							$u ** 3 * $y + 3 * $u * $u * $t * $c1y + 3 * $u * $t * $t * $c2y + $t ** 3 * $ey,
						];
					}
					[$x, $y] = [$ex, $ey];
					break;
				default:
					if (count($points) > 1) {
						$outlines[] = ['points' => $points, 'closed' => true];
					}
					$points = [];
			}
		}
		if (count($points) > 1) {
			$outlines[] = ['points' => $points, 'closed' => false];
		}
		return $outlines;
	}
}
