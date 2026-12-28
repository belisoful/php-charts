<?php

/**
 * Renderer class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Render;

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\LegendPosition;
use Belisoful\Charts\Plot\CartesianPlot;
use Belisoful\Charts\Plot\FunnelPlot;
use Belisoful\Charts\Plot\GaugePlot;
use Belisoful\Charts\Plot\HeatmapPlot;
use Belisoful\Charts\Plot\PiePlot;
use Belisoful\Charts\Plot\Plot;
use Belisoful\Charts\Plot\RadarPlot;
use Belisoful\Charts\Plot\TreemapPlot;
use Belisoful\Charts\Style\Color;
use Belisoful\Charts\Text\Text;

/**
 * Renderer class.
 *
 * Lays a chart out on a canvas: the background, the title and subtitle, the
 * legend, and the plot in the space that is left.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Renderer
{
	/**
	 * @param Chart $chart the chart to draw
	 * @param Canvas $canvas the surface to draw it on
	 */
	public function __construct(private Chart $chart, private Canvas $canvas)
	{
	}

	/**
	 * Draws the chart.
	 * @return list<string> what the rendering left out or overrode
	 */
	public function render(): array
	{
		$chart = $this->chart;
		$canvas = $this->canvas;
		$frame = new Frame($chart, $canvas);
		$plot = self::plot($chart->getType(), $frame);
		$width = (float) $chart->getWidth();
		$height = (float) $chart->getHeight();
		if ($frame->theme->background->a > 0) {
			$canvas->rect(0, 0, $width, $height, Style::fill($frame->theme->background));
		}
		if ($chart->getSparkline()) {
			$plot->draw(2, 2, max(1.0, $width - 4), max(1.0, $height - 4));
			return $frame->warnings();
		}
		$pad = max(4.0, min(14.0, min($width, $height) * 0.035));
		[$x, $y, $w, $h] = [$pad, $pad, $width - 2 * $pad, $height - 2 * $pad];
		$size = $frame->fontSize;
		if ($chart->getTitle() !== '' && $h > $size * 6) {
			$style = $frame->text(1.4, true)->at(TextStyle::START, TextStyle::TOP);
			$canvas->text($x, $y, Text::fit($chart->getTitle(), $w, $style->size, true), $style);
			$y += $size * 1.4 * 1.3;
			$h -= $size * 1.4 * 1.3;
		}
		if ($chart->getSubtitle() !== '' && $h > $size * 6) {
			$style = $frame->muted(1.0)->at(TextStyle::START, TextStyle::TOP);
			$canvas->text($x, $y, Text::fit($chart->getSubtitle(), $w, $style->size), $style);
			$y += $size * 1.4;
			$h -= $size * 1.4;
		}
		if ($chart->getTitle() !== '' || $chart->getSubtitle() !== '') {
			$y += $size * 0.5;
			$h -= $size * 0.5;
		}
		$entries = $chart->getLegend() === LegendPosition::None ? [] : $plot->legend();
		if ($entries !== [] && $w > 120 && $h > 80) {
			[$x, $y, $w, $h] = $this->legend($frame, $entries, $chart->getLegend(), $x, $y, $w, $h);
		}
		$plot->draw($x, $y, max(1.0, $w), max(1.0, $h));
		return $frame->warnings();
	}

	/**
	 * @param ChartType $type the kind of chart
	 * @param Frame $frame what the rendering shares
	 * @return Plot the plot that draws that kind
	 */
	private static function plot(ChartType $type, Frame $frame): Plot
	{
		return match ($type) {
			ChartType::Pie, ChartType::Donut => new PiePlot($frame),
			ChartType::Radar, ChartType::PolarArea => new RadarPlot($frame),
			ChartType::Heatmap => new HeatmapPlot($frame),
			ChartType::Gauge => new GaugePlot($frame),
			ChartType::Funnel => new FunnelPlot($frame),
			ChartType::Treemap => new TreemapPlot($frame),
			default => new CartesianPlot($frame),
		};
	}

	/**
	 * Draws the legend along one side and returns the space left.
	 * @param Frame $frame what the rendering shares
	 * @param list<array{label: string, color: Color, shape: string}> $entries the entries
	 * @param LegendPosition $position the side the legend is on
	 * @param float $x the left edge of the space available
	 * @param float $y its top edge
	 * @param float $w its width
	 * @param float $h its height
	 * @return array{0: float, 1: float, 2: float, 3: float} the space left for the plot
	 */
	private function legend(Frame $frame, array $entries, LegendPosition $position, float $x, float $y, float $w, float $h): array
	{
		$canvas = $this->canvas;
		$style = $frame->text(0.95);
		$size = $style->size;
		$swatch = $size * 1.1;
		$gap = $size * 0.45;
		$line = $size * 1.55;
		$side = $position === LegendPosition::Left || $position === LegendPosition::Right;
		$room = $side ? max(40.0, min($w * 0.32, 220.0)) - $swatch - $gap : min($w * 0.6, 260.0);
		$items = [];
		foreach ($entries as $entry) {
			$label = Text::fit($entry['label'] === '' ? "\u{2014}" : $entry['label'], $room, $size);
			$items[] = [$label, $swatch + $gap + $canvas->textWidth($label, $style), $entry];
		}
		// Arrange the entries in rows (above or below) or one column (beside).
		$rows = [];
		if ($side) {
			$fits = max(1, (int) floor($h / $line));
			$rows = array_map(static fn (array $item): array => [$item], array_slice($items, 0, $fits));
		} else {
			$row = [];
			$used = 0.0;
			foreach ($items as $item) {
				$needed = $item[1] + ($row === [] ? 0 : $size * 1.4);
				if ($row !== [] && $used + $needed > $w) {
					$rows[] = $row;
					$row = [];
					$used = 0.0;
					$needed = $item[1];
				}
				$row[] = $item;
				$used += $needed;
			}
			if ($row !== []) {
				$rows[] = $row;
			}
			$rows = array_slice($rows, 0, max(1, min(4, (int) floor($h * 0.3 / $line))));
		}
		$shown = array_sum(array_map(count(...), $rows));
		$more = count($items) - $shown;
		$block = count($rows) * $line + ($more > 0 && !$side ? $line : 0);
		$column = $side ? max(array_map(static fn (array $row): float => $row[0][1], $rows)) : 0.0;
		[$lx, $ly] = match ($position) {
			LegendPosition::Top => [$x, $y],
			LegendPosition::Left => [$x, $y + max(0.0, ($h - $block) / 2)],
			LegendPosition::Right => [$x + $w - $column, $y + max(0.0, ($h - $block) / 2)],
			default => [$x, $y + $h - $block],
		};
		foreach ($rows as $index => $row) {
			$rowWidth = array_sum(array_map(static fn (array $item): float => $item[1], $row)) + (count($row) - 1) * $size * 1.4;
			$cx = $side ? $lx : $lx + max(0.0, ($w - $rowWidth) / 2);
			$cy = $ly + $index * $line + $line / 2;
			foreach ($row as [$label, $itemWidth, $entry]) {
				$this->swatch($frame, $entry['shape'], $entry['color'], $cx, $cy, $swatch);
				$canvas->text($cx + $swatch + $gap, $cy, $label, $style);
				$cx += $itemWidth + $size * 1.4;
			}
		}
		if ($more > 0 && !$side) {
			$canvas->text($lx + $w / 2, $ly + count($rows) * $line + $line / 2, '+' . $more . ' more', $frame->muted()->at(TextStyle::MIDDLE));
		}
		$space = $size * 0.8;
		return match ($position) {
			LegendPosition::Top => [$x, $y + $block + $space, $w, $h - $block - $space],
			LegendPosition::Left => [$x + $column + $space * 1.5, $y, $w - $column - $space * 1.5, $h],
			LegendPosition::Right => [$x, $y, $w - $column - $space * 1.5, $h],
			default => [$x, $y, $w, $h - $block - $space],
		};
	}

	/**
	 * @param Frame $frame what the rendering shares
	 * @param string $shape 'bar', 'line' or a marker shape
	 * @param Color $color the colour of the entry
	 * @param float $x the left edge of the swatch
	 * @param float $y the y of its centre
	 * @param float $size its width and height
	 */
	private function swatch(Frame $frame, string $shape, Color $color, float $x, float $y, float $size): void
	{
		if ($shape === 'bar') {
			$this->canvas->rect($x, $y - $size * 0.4, $size, $size * 0.8, Style::fill($color));
		} elseif ($shape === 'line') {
			$this->canvas->line($x, $y, $x + $size, $y, Style::stroke($color, 2.5));
		} else {
			$frame->marker($shape, $x + $size / 2, $y, $size * 0.36, Style::fill($color));
		}
	}
}
