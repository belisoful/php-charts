<?php

/**
 * RadarPlot class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Plot;

use Belisoful\Charts\ChartType;
use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Render\Motion;
use Belisoful\Charts\Render\Path;
use Belisoful\Charts\Render\Style;
use Belisoful\Charts\Render\TextStyle;
use Belisoful\Charts\Scale\LinearScale;
use Belisoful\Charts\Series;
use Belisoful\Charts\Text\Text;

/**
 * RadarPlot class.
 *
 * Draws the two charts laid out around a centre: the radar chart, with one
 * spoke per category and a closed line per series, and the polar-area chart,
 * with one wedge per category of the first series.
 *
 * A polar-area wedge is sized so its area is proportional to its value. Its
 * radius therefore grows with the square root of the value; a radius
 * proportional to the value itself, the usual way, makes a value twice as
 * large cover four times the area.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class RadarPlot extends Plot
{
	/** @var bool whether this is a polar-area chart */
	private bool $polar = false;

	/** @var int the number of spokes or wedges */
	private int $count = 0;

	/** @var list<string> the category labels */
	private array $labels = [];

	/** @var float the least value */
	private float $lo = 0.0;

	/** @var float the greatest value */
	private float $hi = 0.0;

	/**
	 * {@inheritDoc}
	 */
	protected function prepare(): void
	{
		$chart = $this->frame->chart;
		$this->polar = $chart->getType() === ChartType::PolarArea;
		$this->labels = $chart->getCategories();
		$this->count = count($this->labels);
		$negative = 0;
		foreach ($chart->getSeries() as $index => $series) {
			if ($series->getKind() !== Series::Y) {
				throw new InvalidDataException("The data of a series does not fit the '{$chart->getType()->value}' chart type.");
			}
			if ($this->polar && $index > 0) {
				$this->frame->warn('This chart type shows one series; only the first was drawn.');
				break;
			}
			$this->count = max($this->count, $series->count());
			foreach ($series->getValues() as $value) {
				if ($value !== null) {
					$negative += $value < 0 ? 1 : 0;
					$this->lo = min($this->lo, $value);
					$this->hi = max($this->hi, $value);
				}
			}
		}
		$this->frame->limits->check('maxCategories', $this->count);
		if ($this->polar && $negative > 0) {
			$this->lo = 0.0;
			$this->frame->warn($negative . ' negative value(s) cannot be shown as an area and were left out.');
		}
		if (!$this->polar && $this->count > 0 && $this->count < 3) {
			throw new InvalidDataException('A radar chart needs at least three categories.');
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function legend(): array
	{
		$frame = $this->frame;
		$all = $frame->chart->getSeries();
		if ($this->polar) {
			$entries = [];
			for ($i = 0; $i < $this->count && $all !== []; $i++) {
				$entries[] = ['label' => $this->labels[$i] ?? (string) ($i + 1), 'color' => $frame->color($i), 'shape' => 'bar'];
			}
			return $entries;
		}
		if (count($all) < 2) {
			return [];
		}
		return array_map(static fn (Series $series, int $i): array => ['label' => $series->getName(), 'color' => $frame->color($i, $series), 'shape' => 'line'], $all, array_keys($all));
	}

	/**
	 * {@inheritDoc}
	 */
	public function draw(float $x, float $y, float $w, float $h): void
	{
		$frame = $this->frame;
		$chart = $frame->chart;
		$canvas = $frame->canvas;
		if ($this->count === 0) {
			$frame->warn('The chart has no values to show.');
			return;
		}
		$label = $frame->muted();
		$settings = $chart->getYAxis();
		$scale = new LinearScale($settings->getMin() ?? min(0.0, $this->lo), $settings->getMax() ?? $this->hi, $settings->getTickCount() ?? 4, min(8, $frame->limits->maxTicks), $settings->getMin() === null, $settings->getMax() === null, $settings->getFormat(), $settings->getFormatter() === null ? null : fn (float $value): string => $frame->format($value, $settings));
		$margin = $this->polar ? 4.0 : min($w * 0.22, 90.0);
		$radius = max(4.0, min($w / 2 - $margin, $h / 2 - $label->size * 1.8));
		$cx = $x + $w / 2;
		$cy = $y + $h / 2;
		$turn = 2 * M_PI / $this->count;
		$start = deg2rad($chart->getStartAngle() - 90);
		$byArea = $this->polar && $chart->getAccuracy()->proportionalArea;
		$reach = static function (float $value) use ($scale, $radius, $byArea): float {
			$share = max(0.0, min(1.0, $scale->position($value)));
			return $radius * ($byArea ? sqrt($share) : $share);
		};
		$grid = Style::stroke($frame->theme->grid, 1);
		foreach ($scale->ticks() as [$position, $text]) {
			$ring = $radius * ($byArea ? sqrt(max(0.0, $position)) : $position);
			if ($ring <= 0.5) {
				continue;
			}
			if ($this->polar) {
				$canvas->circle($cx, $cy, $ring, $grid);
			} else {
				$corners = [];
				for ($i = 0; $i < $this->count; $i++) {
					$corners[] = [$cx + $ring * cos($start + $i * $turn), $cy + $ring * sin($start + $i * $turn)];
				}
				$canvas->polygon($corners, $grid);
			}
			if ($settings->getVisible()) {
				$canvas->text($cx + 3, $cy - $ring - 1, $text, $frame->muted(0.8)->at(TextStyle::START, TextStyle::BOTTOM));
			}
		}
		if ($this->polar) {
			$first = $chart->getSeries()[0] ?? null;
			foreach ($first === null ? [] : $first->getValues() as $i => $value) {
				if ($value === null || $value <= 0) {
					continue;
				}
				$color = $frame->color($i);
				$canvas->beginGroup(($this->labels[$i] ?? (string) ($i + 1)) . ': ' . $frame->format($value, $settings));
				$canvas->path(Path::sector($cx, $cy, $reach($value), 0.0, $start + $i * $turn, $start + ($i + 1) * $turn), new Style($color->withAlpha(0.82), $frame->theme->background->withAlpha(1.0), 1.0, [], false, Motion::Pop, min(30, $i)));
				$canvas->endGroup();
			}
			return;
		}
		for ($i = 0; $i < $this->count; $i++) {
			$angle = $start + $i * $turn;
			$canvas->line($cx, $cy, $cx + $radius * cos($angle), $cy + $radius * sin($angle), $grid);
			$side = cos($angle);
			$anchor = abs($side) < 0.15 ? TextStyle::MIDDLE : ($side > 0 ? TextStyle::START : TextStyle::END);
			$room = abs($side) < 0.15 ? $w * 0.5 : $w / 2 - abs($radius * $side) - 10;
			$canvas->text($cx + ($radius + 7) * $side, $cy + ($radius + 7 + $label->size * 0.35) * sin($angle), Text::fit($this->labels[$i] ?? (string) ($i + 1), max(0.0, $room), $label->size), $label->at($anchor));
		}
		foreach ($chart->getSeries() as $index => $series) {
			$color = $frame->color($index, $series);
			$values = array_pad($series->getValues(), $this->count, null);
			$corners = [];
			foreach ($values as $i => $value) {
				$corners[] = $value === null ? null : [$cx + $reach($value) * cos($start + $i * $turn), $cy + $reach($value) * sin($start + $i * $turn)];
			}
			$whole = !in_array(null, $corners, true);
			$stroke = Style::stroke($color, $series->getLineWidth() ?? $chart->getLineWidth(), $series->getDash());
			if ($whole || !$chart->getAccuracy()->breakAtGaps) {
				$canvas->polygon(array_values(array_filter($corners)), new Style($color->withAlpha(0.16), $color, $stroke->width, $stroke->dash, false, Motion::Fade, min(8, $index)));
			} else {
				// A missing value leaves the outline open on both sides of it, and unfilled.
				for ($i = 0; $i < $this->count; $i++) {
					$next = $corners[($i + 1) % $this->count];
					if ($corners[$i] !== null && $next !== null) {
						$canvas->line($corners[$i][0], $corners[$i][1], $next[0], $next[1], $stroke);
					}
				}
			}
			foreach ($corners as $i => $corner) {
				if ($corner !== null) {
					$canvas->beginGroup(($series->getName() === '' ? '' : $series->getName() . ', ') . ($this->labels[$i] ?? (string) ($i + 1)) . ': ' . $frame->format((float) $values[$i], $settings));
					$frame->marker($frame->shape($index), $corner[0], $corner[1], 3.0, Style::fill($color));
					$canvas->endGroup();
				}
			}
		}
	}
}
