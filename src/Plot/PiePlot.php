<?php

/**
 * PiePlot class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Plot;

use Belisoful\Charts\ChartType;
use Belisoful\Charts\Render\Motion;
use Belisoful\Charts\Render\Path;
use Belisoful\Charts\Render\Style;
use Belisoful\Charts\Render\TextStyle;
use Belisoful\Charts\Style\Color;

/**
 * PiePlot class.
 *
 * Draws pie and donut charts: the first series as shares of its total.
 *
 * Slices run clockwise from the top in the order of the data. A pie is flat,
 * never tilted or exploded, because depth and perspective change the apparent
 * size of a slice. More slices than the chart allows are folded, smallest
 * first, into one; the percentages shown add up to 100.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class PiePlot extends Plot
{
	/** @var list<array{label: string, value: float, color: Color, percent: int}> the slices */
	private array $slices = [];

	/** @var float the sum of the slices */
	private float $total = 0.0;

	/**
	 * {@inheritDoc}
	 */
	protected function prepare(): void
	{
		$frame = $this->frame;
		$chart = $frame->chart;
		$parts = $this->parts();
		$most = $chart->getMaxSlices();
		$other = null;
		if (count($parts) > $most && $chart->getAccuracy()->groupSmallSlices) {
			$ranked = $parts;
			usort($ranked, static fn (array $a, array $b): int => $b['value'] <=> $a['value'] ?: $a['index'] <=> $b['index']);
			$kept = array_column(array_slice($ranked, 0, $most - 1), 'index', 'index');
			$other = 0.0;
			foreach ($parts as $part) {
				$other += isset($kept[$part['index']]) ? 0.0 : $part['value'];
			}
			$frame->warn((count($parts) - count($kept)) . ' of the smallest slices were grouped into one.');
			$parts = array_values(array_filter($parts, static fn (array $part): bool => isset($kept[$part['index']])));
		}
		foreach ($parts as $part) {
			$this->slices[] = ['label' => $part['label'], 'value' => $part['value'], 'color' => $frame->color($part['index']), 'percent' => 0];
		}
		if ($other !== null) {
			$this->slices[] = ['label' => $chart->getOtherLabel(), 'value' => $other, 'color' => $frame->theme->muted->mix($frame->theme->background->withAlpha(1.0), 0.35), 'percent' => 0];
		}
		$this->total = array_sum(array_column($this->slices, 'value'));
		foreach (self::percentages(array_column($this->slices, 'value'), $chart->getAccuracy()->exactPercentages) as $i => $percent) {
			$this->slices[$i]['percent'] = $percent;
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function legend(): array
	{
		return array_map(static fn (array $slice): array => ['label' => $slice['label'] . ' (' . $slice['percent'] . '%)', 'color' => $slice['color'], 'shape' => 'bar'], $this->slices);
	}

	/**
	 * {@inheritDoc}
	 */
	public function draw(float $x, float $y, float $w, float $h): void
	{
		$frame = $this->frame;
		$chart = $frame->chart;
		$canvas = $frame->canvas;
		$cx = $x + $w / 2;
		$cy = $y + $h / 2;
		$outer = max(1.0, min($w, $h) / 2 - 2);
		$inner = $outer * ($chart->getInnerRadius() ?? ($chart->getType() === ChartType::Donut ? 0.58 : 0.0));
		if ($this->total <= 0) {
			$canvas->circle($cx, $cy, $outer, Style::stroke($frame->theme->grid, 1.5));
			$frame->warn('The chart has no positive values to show.');
			return;
		}
		$angle = deg2rad($chart->getStartAngle() - 90);
		$edge = Style::stroke($frame->theme->background->withAlpha(1.0), count($this->slices) > 1 ? 1.5 : 0.0);
		$label = $frame->text(0.95, true);
		$format = $chart->getYAxis()->getFormat();
		foreach ($this->slices as $i => $slice) {
			$sweep = $slice['value'] / $this->total * 2 * M_PI;
			$canvas->beginGroup($slice['label'] . ': ' . $format->format($slice['value']) . ' (' . $slice['percent'] . '%)');
			$canvas->path(Path::sector($cx, $cy, $outer, $inner, $angle, $angle + $sweep), new Style($slice['color'], $edge->stroke, $edge->width, [], false, Motion::Fade, min(30, $i)));
			$canvas->endGroup();
			$text = $chart->getShowValues() ? $format->format($slice['value']) : $slice['percent'] . '%';
			$at = $inner > 0 ? ($outer + $inner) / 2 : $outer * 0.66;
			$room = min($at * $sweep, $inner > 0 ? ($outer - $inner) * 1.6 : $outer * 0.6);
			if ($room >= $canvas->textWidth($text, $label) + 6 && $at * $sweep >= $label->size * 1.3) {
				$middle = $angle + $sweep / 2;
				$canvas->text($cx + $at * cos($middle), $cy + $at * sin($middle), $text, $label->in($slice['color']->contrasting())->at(TextStyle::MIDDLE));
			}
			$angle += $sweep;
		}
		if ($inner > $frame->fontSize * 2.2) {
			$total = $format->format($this->total);
			$style = $frame->text(min(2.0, $inner / $frame->fontSize / 2.2), true)->at(TextStyle::MIDDLE);
			if ($canvas->textWidth($total, $style) < $inner * 1.7) {
				$canvas->text($cx, $cy, $total, $style);
			}
		}
	}
}
