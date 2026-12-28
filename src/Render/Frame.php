<?php

/**
 * Frame class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Render;

use Belisoful\Charts\Axis;
use Belisoful\Charts\Chart;
use Belisoful\Charts\Limits;
use Belisoful\Charts\Series;
use Belisoful\Charts\Style\Color;
use Belisoful\Charts\Style\Theme;
use Belisoful\Charts\Text\Text;

/**
 * Frame class.
 *
 * What the parts of one rendering share: the chart, the canvas, the theme, the
 * text styles, and the list of things the rendering had to leave out or
 * override.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Frame
{
	/** The marker shapes series take in turn. */
	public const array SHAPES = ['circle', 'square', 'diamond', 'triangle', 'down', 'cross'];

	/** @var Theme the colours and type in use */
	public readonly Theme $theme;

	/** @var Limits the limits in force */
	public readonly Limits $limits;

	/** @var float the size of labels */
	public readonly float $fontSize;

	/** @var array<string, true> what was left out or overridden, as keys so each note appears once */
	private array $warnings = [];

	/**
	 * @param Chart $chart the chart being drawn
	 * @param Canvas $canvas the surface it is drawn on
	 */
	public function __construct(public readonly Chart $chart, public readonly Canvas $canvas)
	{
		$this->theme = $chart->getTheme();
		$this->limits = $chart->getLimits();
		$this->fontSize = $chart->getSparkline() ? min($this->theme->fontSize, 10.0) : $this->theme->fontSize;
	}

	/**
	 * Records something the rendering left out or overrode.
	 * @param string $note the note, in plain words
	 */
	public function warn(string $note): void
	{
		$this->warnings[$note] = true;
	}

	/**
	 * @return list<string> the notes recorded
	 */
	public function warnings(): array
	{
		return array_keys($this->warnings);
	}

	/**
	 * @param float $scale the size relative to a label
	 * @param bool $bold whether the text is bold
	 * @return TextStyle a style in the theme's main text colour
	 */
	public function text(float $scale = 1.0, bool $bold = false): TextStyle
	{
		return new TextStyle($this->fontSize * $scale, $this->theme->text, $bold);
	}

	/**
	 * @param float $scale the size relative to a label
	 * @return TextStyle a style in the theme's secondary text colour
	 */
	public function muted(float $scale = 0.92): TextStyle
	{
		return new TextStyle($this->fontSize * $scale, $this->theme->muted);
	}

	/**
	 * @param int $index the position of a series in the chart
	 * @param null|Series $series the series, whose own colour wins over the palette's
	 * @return Color the colour of the series
	 */
	public function color(int $index, ?Series $series = null): Color
	{
		return $series?->getColor() ?? $this->theme->palette->color($index);
	}

	/**
	 * @param int $index the position of a series in the chart
	 * @return string the marker shape of the series
	 */
	public function shape(int $index): string
	{
		return $this->chart->getAccuracy()->distinctMarkers ? self::SHAPES[$index % count(self::SHAPES)] : 'circle';
	}

	/**
	 * Writes a value the way an axis writes its labels.
	 * @param float $value the value
	 * @param Axis $axis the axis whose format applies
	 * @param null|int $decimals the decimals to show when the format does not fix them
	 * @return string the value as cleaned text
	 */
	public function format(float $value, Axis $axis, ?int $decimals = null): string
	{
		$formatter = $axis->getFormatter();
		if ($formatter !== null) {
			return $this->clean((string) $formatter($value));
		}
		return $axis->getFormat()->format($value, $decimals);
	}

	/**
	 * Cleans text that code, not a caller's data, produced: a formatter's
	 * result. It is cut to the text limit, not refused.
	 * @param string $text the text
	 * @return string the cleaned text
	 */
	public function clean(string $text): string
	{
		$text = Text::clean(strlen($text) > 4096 ? substr($text, 0, 4096) : $text);
		$chars = Text::chars($text);
		return count($chars) > $this->limits->maxTextLength ? implode('', array_slice($chars, 0, $this->limits->maxTextLength)) : $text;
	}

	/**
	 * Draws a marker.
	 * @param string $shape one of {@see SHAPES}
	 * @param float $x the x of its centre
	 * @param float $y the y of its centre
	 * @param float $r its radius
	 * @param Style $style how it is painted
	 */
	public function marker(string $shape, float $x, float $y, float $r, Style $style): void
	{
		$canvas = $this->canvas;
		switch ($shape) {
			case 'square':
				$canvas->rect($x - $r * 0.9, $y - $r * 0.9, $r * 1.8, $r * 1.8, $style);
				break;
			case 'diamond':
				$canvas->polygon([[$x, $y - $r * 1.25], [$x + $r * 1.25, $y], [$x, $y + $r * 1.25], [$x - $r * 1.25, $y]], $style);
				break;
			case 'triangle':
				$canvas->polygon([[$x, $y - $r * 1.2], [$x + $r * 1.15, $y + $r * 0.85], [$x - $r * 1.15, $y + $r * 0.85]], $style);
				break;
			case 'down':
				$canvas->polygon([[$x, $y + $r * 1.2], [$x + $r * 1.15, $y - $r * 0.85], [$x - $r * 1.15, $y - $r * 0.85]], $style);
				break;
			case 'cross':
				$a = $r * 0.4;
				$b = $r * 1.15;
				$canvas->polygon([
					[$x - $a, $y - $b], [$x + $a, $y - $b], [$x + $a, $y - $a], [$x + $b, $y - $a], [$x + $b, $y + $a], [$x + $a, $y + $a],
					[$x + $a, $y + $b], [$x - $a, $y + $b], [$x - $a, $y + $a], [$x - $b, $y + $a], [$x - $b, $y - $a], [$x - $a, $y - $a],
				], $style);
				break;
			default:
				$canvas->circle($x, $y, $r, $style);
		}
	}
}
