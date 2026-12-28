<?php

/**
 * Canvas interface file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Render;

/**
 * Canvas interface.
 *
 * The drawing surface a chart is rendered onto. Coordinates are in pixels (or
 * SVG user units) from the top left corner, y downward. Everything a canvas is
 * given is already geometry, a {@see \Belisoful\Charts\Style\Color} or cleaned
 * text; a canvas is the one place text is escaped for its output format.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
interface Canvas
{
	/**
	 * @param float $x the left edge
	 * @param float $y the top edge
	 * @param float $w the width
	 * @param float $h the height
	 * @param Style $style how the rectangle is painted
	 */
	public function rect(float $x, float $y, float $w, float $h, Style $style): void;

	/**
	 * @param float $x1 the x of one end
	 * @param float $y1 the y of that end
	 * @param float $x2 the x of the other end
	 * @param float $y2 the y of that end
	 * @param Style $style how the line is painted; only its stroke is used
	 */
	public function line(float $x1, float $y1, float $x2, float $y2, Style $style): void;

	/**
	 * @param float $cx the x of the centre
	 * @param float $cy the y of the centre
	 * @param float $r the radius
	 * @param Style $style how the circle is painted
	 */
	public function circle(float $cx, float $cy, float $r, Style $style): void;

	/**
	 * @param list<array{0: float, 1: float}> $points the corners, in order
	 * @param Style $style how the polygon is painted
	 */
	public function polygon(array $points, Style $style): void;

	/**
	 * @param Path $path the outline
	 * @param Style $style how the path is painted
	 */
	public function path(Path $path, Style $style): void;

	/**
	 * @param float $x the x of the anchor point
	 * @param float $y the y of the anchor point
	 * @param string $text cleaned text
	 * @param TextStyle $style how the text is drawn and placed
	 */
	public function text(float $x, float $y, string $text, TextStyle $style): void;

	/**
	 * @param string $text cleaned text
	 * @param TextStyle $style how the text would be drawn
	 * @return float how wide the text would be
	 */
	public function textWidth(string $text, TextStyle $style): float;

	/**
	 * Starts a group of marks that stand for one thing.
	 * @param string $tooltip cleaned text describing the group, shown on hover where the format allows
	 */
	public function beginGroup(string $tooltip = ''): void;

	/**
	 * Ends the group {@see beginGroup()} started.
	 */
	public function endGroup(): void;

	/**
	 * Confines what is drawn next to a rectangle.
	 * @param float $x the left edge
	 * @param float $y the top edge
	 * @param float $w the width
	 * @param float $h the height
	 */
	public function beginClip(float $x, float $y, float $w, float $h): void;

	/**
	 * Ends the confinement {@see beginClip()} started.
	 */
	public function endClip(): void;
}
