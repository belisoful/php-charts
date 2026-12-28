<?php

/**
 * TreemapPlot class file.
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
 * TreemapPlot class.
 *
 * Draws a treemap: the first series as tiles whose areas are its values,
 * packed largest first by the squarified algorithm so tiles stay close to
 * square and their areas can be compared.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class TreemapPlot extends Plot
{
	/** @var list<array{label: string, value: float, index: int}> the tiles, largest first */
	private array $tiles = [];

	/**
	 * {@inheritDoc}
	 */
	protected function prepare(): void
	{
		$this->tiles = $this->parts();
		usort($this->tiles, static fn (array $a, array $b): int => $b['value'] <=> $a['value'] ?: $a['index'] <=> $b['index']);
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
		$canvas = $frame->canvas;
		$total = array_sum(array_column($this->tiles, 'value'));
		if ($total <= 0 || $w <= 0 || $h <= 0) {
			$frame->warn('The chart has no positive values to show.');
			return;
		}
		$format = $frame->chart->getYAxis()->getFormat();
		$edge = $frame->theme->background->withAlpha(1.0);
		$name = $frame->text(0.95, true);
		$note = $frame->text(0.85);
		$scale = $w * $h / $total;
		$n = count($this->tiles);
		$start = 0;
		while ($start < $n) {
			// Take tiles into the row while doing so keeps them squarer.
			$side = min($w, $h);
			$sum = 0.0;
			$end = $start;
			$worst = INF;
			$largest = $this->tiles[$start]['value'] * $scale;
			while ($end < $n) {
				$area = $this->tiles[$end]['value'] * $scale;
				$next = $sum + $area;
				// Values too small to have an area cannot be compared; they share whatever row they fall in.
				$ratio = $area > 0 && $side > 0 ? max($side * $side * $largest / ($next * $next), $next * $next / ($side * $side * $area)) : INF;
				if ($end > $start && $ratio > $worst) {
					break;
				}
				$worst = $ratio;
				$sum = $next;
				$end++;
			}
			$across = $w >= $h;
			$thick = $sum / max($side, 1.0e-9);
			$offset = 0.0;
			for ($i = $start; $i < $end; $i++) {
				$tile = $this->tiles[$i];
				$long = $tile['value'] * $scale / max($thick, 1.0e-9);
				[$tx, $ty, $tw, $th] = $across ? [$x, $y + $offset, $thick, $long] : [$x + $offset, $y, $long, $thick];
				$offset += $long;
				$color = $frame->color($tile['index']);
				$canvas->beginGroup($tile['label'] . ': ' . $format->format($tile['value']) . ' (' . round($tile['value'] / $total * 100, 1) . '%)');
				$canvas->rect($tx, $ty, $tw, $th, new Style($color, $edge, 1.5, [], false, Motion::Fade, min(30, $i)));
				$canvas->endGroup();
				if ($tw > $name->size * 2.5 && $th > $name->size * 1.6) {
					$ink = $color->contrasting();
					$canvas->text($tx + 6, $ty + 5, Text::fit($tile['label'], $tw - 12, $name->size, true), $name->in($ink)->at(TextStyle::START, TextStyle::TOP));
					if ($th > $name->size * 3.1) {
						$canvas->text($tx + 6, $ty + 5 + $name->size * 1.35, Text::fit($format->format($tile['value']), $tw - 12, $note->size), $note->in($ink)->at(TextStyle::START, TextStyle::TOP));
					}
				}
			}
			if ($across) {
				$x += $thick;
				$w = max(0.0, $w - $thick);
			} else {
				$y += $thick;
				$h = max(0.0, $h - $thick);
			}
			$start = $end;
		}
	}
}
