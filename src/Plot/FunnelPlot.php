<?php

/**
 * FunnelPlot class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Plot;

use Belisoful\Charts\Render\Motion;
use Belisoful\Charts\Render\Style;
use Belisoful\Charts\Render\TextStyle;
use Belisoful\Charts\Text\Text;

/**
 * FunnelPlot class.
 *
 * Draws a funnel: the stages of a process, each a centred bar whose width is
 * its value, joined by a taper to the next.
 *
 * The usual funnel is one tapering shape cut into slabs of equal height, in
 * which a stage's area says nothing true about its value. Here only the width
 * of each bar carries the value, measured from zero, and the tapers between
 * are drawn faintly as connections, not as quantities.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class FunnelPlot extends Plot
{
	/** @var list<array{label: string, value: float, index: int}> the stages */
	private array $stages = [];

	/**
	 * {@inheritDoc}
	 */
	protected function prepare(): void
	{
		$this->stages = $this->parts(true);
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
		$n = count($this->stages);
		if ($n === 0) {
			$frame->warn('The chart has no values to show.');
			return;
		}
		$largest = max(array_column($this->stages, 'value'));
		$first = $this->stages[0]['value'];
		$name = $frame->text(0.95);
		$note = $frame->muted();
		$format = $chart->getYAxis()->getFormat();
		$left = min($w * 0.28, max(array_map(static fn (array $stage): float => $canvas->textWidth($stage['label'], $name), $this->stages)) + 10);
		$right = min($w * 0.26, $note->size * 9);
		$room = max(10.0, $w - $left - $right);
		$cx = $x + $left + $room / 2;
		$row = $h / $n;
		$thick = $row * 0.68;
		$before = null;
		foreach ($this->stages as $i => $stage) {
			$half = $largest > 0 ? $room * $stage['value'] / $largest / 2 : 0.0;
			$top = $y + $i * $row + ($row - $thick) / 2;
			$color = $frame->color($stage['index']);
			if ($before !== null) {
				$canvas->polygon([[$cx - $before[0], $before[1]], [$cx + $before[0], $before[1]], [$cx + $half, $top], [$cx - $half, $top]], Style::fill($color->withAlpha(0.18)));
			}
			// A stage many thousands of times the first has no percentage worth writing.
			$ratio = $first > 0 ? $stage['value'] / $first * 100 : INF;
			$share = $ratio <= 99999 ? ' (' . (int) round($ratio) . '%)' : '';
			$canvas->beginGroup($stage['label'] . ': ' . $format->format($stage['value']) . $share);
			$canvas->rect($cx - $half, $top, $half * 2, $thick, Style::fill($color, Motion::Fade, min(30, $i)));
			$canvas->endGroup();
			$canvas->text($x + $left - 8, $top + $thick / 2, Text::fit($stage['label'], $left - 10, $name->size), $name->at(TextStyle::END));
			$canvas->text($x + $left + $room + 8, $top + $thick / 2, Text::fit($format->format($stage['value']) . $share, $right - 8, $note->size), $note);
			$before = [$half, $top + $thick];
		}
	}
}
