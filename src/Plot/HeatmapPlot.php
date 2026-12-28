<?php

/**
 * HeatmapPlot class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Plot;

use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Render\Motion;
use Belisoful\Charts\Render\Style;
use Belisoful\Charts\Render\TextStyle;
use Belisoful\Charts\Series;
use Belisoful\Charts\Style\ColorRamp;
use Belisoful\Charts\Text\Text;

/**
 * HeatmapPlot class.
 *
 * Draws a heatmap: one row per series, one column per category, each cell
 * coloured by its value.
 *
 * The colours run in order of lightness, so more always reads as further
 * along. Data that spans zero takes a diverging ramp centred on zero, so the
 * neutral colour falls on the neutral value and not wherever the middle of the
 * range happens to be. A missing value is left blank, not coloured as zero.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class HeatmapPlot extends Plot
{
	/** @var list<Series> the rows */
	private array $rows = [];

	/** @var int the number of columns */
	private int $columns = 0;

	/** @var float the least value */
	private float $lo = INF;

	/** @var float the greatest value */
	private float $hi = -INF;

	/**
	 * {@inheritDoc}
	 */
	protected function prepare(): void
	{
		$chart = $this->frame->chart;
		$this->rows = $chart->getSeries();
		$this->columns = count($chart->getCategories());
		foreach ($this->rows as $series) {
			if ($series->getKind() !== Series::Y) {
				throw new InvalidDataException("The data of a series does not fit the 'heatmap' chart type.");
			}
			$this->columns = max($this->columns, $series->count());
			foreach ($series->getValues() as $value) {
				if ($value !== null) {
					$this->lo = min($this->lo, $value);
					$this->hi = max($this->hi, $value);
				}
			}
		}
		$this->frame->limits->check('maxCategories', $this->columns);
	}

	/**
	 * {@inheritDoc}
	 */
	public function legend(): array
	{
		return [];
	}

	/**
	 * {@inheritDoc}
	 */
	public function draw(float $x, float $y, float $w, float $h): void
	{
		$frame = $this->frame;
		$chart = $frame->chart;
		$canvas = $frame->canvas;
		if ($this->rows === [] || $this->columns === 0 || !is_finite($this->lo)) {
			$frame->warn('The chart has no values to show.');
			return;
		}
		$ramp = $chart->getColorRamp() ?? ColorRamp::named($this->lo < 0 && $this->hi > 0 ? 'diverging' : 'viridis');
		$reach = max(abs($this->lo), abs($this->hi));
		$shade = function (float $value) use ($ramp, $reach) {
			if ($ramp->isDiverging()) {
				return $ramp->at($reach > 0 ? ($value + $reach) / (2 * $reach) : 0.5);
			}
			return $ramp->at($this->hi > $this->lo ? ($value - $this->lo) / ($this->hi - $this->lo) : 0.5);
		};
		$label = $frame->muted();
		$size = $frame->fontSize;
		$labels = $chart->getCategories();
		$format = $chart->getYAxis()->getFormat();
		$left = min($w * 0.3, max(array_map(static fn (Series $row): float => $canvas->textWidth($row->getName(), $label), $this->rows)) + 8);
		$key = $w > 240 ? 14.0 + 8 + min($w * 0.16, max($canvas->textWidth($format->format($this->lo), $label), $canvas->textWidth($format->format($this->hi), $label))) + 10 : 0.0;
		$bottom = $chart->getXAxis()->getVisible() ? $size * 1.2 + 7 : 0.0;
		$pw = max(4.0, $w - $left - $key);
		$ph = max(4.0, $h - $bottom);
		$cw = $pw / $this->columns;
		$ch = $ph / count($this->rows);
		$gap = $cw >= 6 && $ch >= 6 ? 1.0 : 0.0;
		$px = $x + $left;
		$every = (int) max(1, ceil($size * 1.25 / max(0.5, $ch)));
		foreach ($this->rows as $r => $row) {
			if ($r % $every === 0) {
				$canvas->text($px - 7, $y + ($r + 0.5) * $ch, Text::fit($row->getName(), $left - 8, $label->size), $label->at(TextStyle::END));
			}
			foreach ($row->getValues() as $c => $value) {
				if ($value === null) {
					continue;
				}
				$color = $shade($value);
				$canvas->beginGroup(($row->getName() === '' ? '' : $row->getName() . ', ') . ($labels[$c] ?? (string) ($c + 1)) . ': ' . $format->format($value));
				$canvas->rect($px + $c * $cw + $gap / 2, $y + $r * $ch + $gap / 2, max(0.5, $cw - $gap), max(0.5, $ch - $gap), new Style($color, null, 1.0, [], true, Motion::Fade, min(30, $c)));
				$canvas->endGroup();
				if ($chart->getShowValues()) {
					$text = $format->format($value);
					$style = $frame->text(0.85)->in($color->contrasting())->at(TextStyle::MIDDLE);
					if ($ch >= $style->size * 1.3 && $cw >= $canvas->textWidth($text, $style) + 4) {
						$canvas->text($px + ($c + 0.5) * $cw, $y + ($r + 0.5) * $ch, $text, $style);
					}
				}
			}
		}
		if ($bottom > 0) {
			$widest = 0.0;
			for ($c = 0; $c < $this->columns; $c++) {
				$widest = max($widest, $canvas->textWidth($labels[$c] ?? (string) ($c + 1), $label));
			}
			$fit = min($widest, max($cw, 90.0));
			$skip = (int) max(1, ceil(($fit + 8) / max(0.5, $cw)));
			for ($c = 0; $c < $this->columns; $c += $skip) {
				$canvas->text($px + ($c + 0.5) * $cw, $y + $ph + 7, Text::fit($labels[$c] ?? (string) ($c + 1), $fit + 1, $label->size), $label->at(TextStyle::MIDDLE, TextStyle::TOP));
			}
		}
		if ($key > 0) {
			// The key: the ramp from the greatest value at the top to the least at the bottom.
			$kx = $px + $pw + 10;
			$steps = (int) max(2, min(64, floor($ph / 3)));
			for ($i = 0; $i < $steps; $i++) {
				$value = $this->hi - ($this->hi - $this->lo) * ($i + 0.5) / $steps;
				$canvas->rect($kx, $y + $ph * $i / $steps, 14, $ph / $steps + 0.5, new Style($shade($value), null, 1.0, [], true));
			}
			$canvas->text($kx + 20, $y, $format->format($this->hi), $label->at(TextStyle::START, TextStyle::TOP));
			$canvas->text($kx + 20, $y + $ph, $format->format($this->lo), $label->at(TextStyle::START, TextStyle::BOTTOM));
		}
	}
}
