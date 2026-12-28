<?php

/**
 * CartesianPlot class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Plot;

use Belisoful\Charts\Annotation;
use Belisoful\Charts\Axis;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Render\Curve;
use Belisoful\Charts\Render\Motion;
use Belisoful\Charts\Render\Path;
use Belisoful\Charts\Render\Style;
use Belisoful\Charts\Render\TextStyle;
use Belisoful\Charts\Scale\BandScale;
use Belisoful\Charts\Scale\LinearScale;
use Belisoful\Charts\Scale\LogScale;
use Belisoful\Charts\Scale\Scale;
use Belisoful\Charts\Scale\TimeScale;
use Belisoful\Charts\ScaleType;
use Belisoful\Charts\Series;
use Belisoful\Charts\Stacking;
use Belisoful\Charts\Style\Color;
use Belisoful\Charts\Text\Text;

/**
 * CartesianPlot class.
 *
 * Draws every chart that has a pair of axes: lines, areas, bars, points,
 * bubbles, candlesticks, OHLC bars, box plots, histograms and waterfalls, and
 * any combination of line, area, bar and point series in one chart.
 *
 * One axis is the domain: categories in bands, or a continuous scale of
 * numbers or time when the data is points. The other is the value axis, of
 * which there may be a second. A horizontal chart swaps where the two are
 * drawn and nothing else.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class CartesianPlot extends Plot
{
	/** The order series types are drawn in, backmost first. */
	private const array ORDER = ['area' => 0, 'bar' => 1, 'boxplot' => 2, 'candlestick' => 2, 'ohlc' => 2, 'line' => 3, 'bubble' => 4, 'scatter' => 5];

	/** The colours of rising and falling marks; distinguishable without red–green vision. */
	private const array RISE_FALL = [0x0072B2, 0xD55E00];

	/** @var list<array{series: Series, index: int, type: ChartType, color: Color, axis: int}> the series to draw */
	private array $layers = [];

	/** @var bool whether the domain is categories */
	private bool $band = true;

	/** @var bool whether the domain runs down the side */
	private bool $horizontal = false;

	/** @var int the number of categories */
	private int $count = 0;

	/** @var list<string> the category labels */
	private array $labels = [];

	/** @var array<int, float> the least value on each value axis */
	private array $lo = [INF, INF];

	/** @var array<int, float> the greatest value on each value axis */
	private array $hi = [-INF, -INF];

	/** @var array<int, float> the least positive value on each value axis, for a logarithmic scale */
	private array $loPositive = [INF, INF];

	/** @var array<int, bool> whether each value axis carries marks that are measured from zero */
	private array $fromZero = [false, false];

	/** @var array{0: float, 1: float, 2: float} the least, greatest and least positive domain value of point data */
	private array $domainExtent = [INF, -INF, INF];

	/** @var array<int, list<null|array{0: float, 1: float}>> for each stacked layer, the base and top of each category */
	private array $stacks = [];

	/** @var array<int, array<int, int>> for each layer stacked to 100%, the whole percentage of each category */
	private array $percents = [];

	/** @var null|array{start: float, step: float, counts: array<int, list<int>>} the bins of a histogram */
	private ?array $bins = null;

	/** @var null|list<array{0: float, 1: float, 2: int}> the bars of a waterfall: from, to, and 1 for a rise, -1 for a fall, 0 for a total */
	private ?array $waterfall = null;

	/** @var float the largest bubble size */
	private float $maxSize = 0.0;

	/** @var array<int, Scale> the value scales in use */
	private array $scales = [];

	/** @var Scale the domain scale */
	private Scale $domain;

	/** @var array{0: float, 1: float, 2: float, 3: float} the plot area: left, top, width, height */
	private array $area = [0.0, 0.0, 1.0, 1.0];

	/** @var list<array{0: float, 1: float, 2: string, 3: TextStyle}> value labels, drawn last so nothing covers them */
	private array $valueLabels = [];

	/** @var int how many values had no place on a logarithmic axis */
	private int $unplaceable = 0;

	/**
	 * {@inheritDoc}
	 */
	protected function prepare(): void
	{
		$chart = $this->frame->chart;
		$type = $chart->getType();
		$special = $type === ChartType::Histogram || $type === ChartType::Waterfall;
		$points = $byCategory = false;
		foreach ($chart->getSeries() as $index => $series) {
			$drawn = $special ? ChartType::Bar : ($series->getType() ?? $type);
			$kind = $series->getKind();
			$fits = match ($drawn) {
				ChartType::Line, ChartType::Area, ChartType::Scatter => $kind === Series::Y || $kind === Series::XY,
				ChartType::Bubble => $kind === Series::XYZ,
				ChartType::Candlestick, ChartType::Ohlc => $kind === Series::OHLC,
				ChartType::BoxPlot => $kind === Series::BOX,
				default => $kind === Series::Y,
			};
			if (!$fits) {
				throw new InvalidDataException("The data of a series does not fit the '{$drawn->value}' chart type.");
			}
			if ($kind === Series::XY || $kind === Series::XYZ) {
				$points = true;
			} else {
				$byCategory = true;
			}
			$this->layers[] = [
				'series' => $series,
				'index' => $index,
				'type' => $drawn,
				'color' => $this->frame->color($index, $series),
				'axis' => $series->getSecondaryAxis() && !$special ? 1 : 0,
			];
		}
		if ($points && $byCategory) {
			throw new InvalidDataException('A chart cannot mix series by category with series of x and y points.');
		}
		$this->band = !$points && $type !== ChartType::Histogram;
		$this->horizontal = $chart->getHorizontal() && $this->band;
		$this->labels = $chart->getCategories();
		if ($type === ChartType::Histogram) {
			$this->prepareHistogram();
			return;
		}
		if ($type === ChartType::Waterfall) {
			$this->prepareWaterfall();
			return;
		}
		if ($this->horizontal) {
			foreach ($this->layers as $i => $layer) {
				if ($layer['axis'] === 1) {
					$this->layers[$i]['axis'] = 0;
					$this->frame->warn('A horizontal chart has one value axis; series set to the secondary axis are drawn on the primary.');
				}
			}
		}
		$this->count = count($this->labels);
		foreach ($this->layers as $layer) {
			$this->count = max($this->count, $this->band ? $layer['series']->count() : 0);
		}
		$this->frame->limits->check('maxCategories', $this->count);
		$this->prepareStacks();
		$this->prepareExtents();
		if (in_array(1, array_column($this->layers, 'axis'), true) && in_array(0, array_column($this->layers, 'axis'), true)) {
			$this->frame->warn('The chart has two value axes. Where their series cross or how steep each looks depends on the two scales and means nothing; compare each series only against its own axis.');
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function legend(): array
	{
		if ($this->frame->chart->getSparkline()) {
			return [];
		}
		if ($this->waterfall !== null) {
			$entries = [
				['label' => 'Increase', 'color' => Color::fromInt(self::RISE_FALL[0]), 'shape' => 'bar'],
				['label' => 'Decrease', 'color' => Color::fromInt(self::RISE_FALL[1]), 'shape' => 'bar'],
			];
			if ($this->frame->chart->getWaterfallTotal() !== null) {
				$entries[] = ['label' => $this->frame->chart->getWaterfallTotal(), 'color' => $this->frame->theme->muted, 'shape' => 'bar'];
			}
			return $entries;
		}
		if (count($this->layers) < 2) {
			return [];
		}
		$entries = [];
		foreach ($this->layers as $layer) {
			$entries[] = [
				'label' => $layer['series']->getName(),
				'color' => $layer['color'],
				'shape' => match ($layer['type']) {
					ChartType::Line => 'line',
					ChartType::Scatter => $this->frame->shape($layer['index']),
					ChartType::Bubble => 'circle',
					default => 'bar',
				},
			];
		}
		return $entries;
	}

	/**
	 * {@inheritDoc}
	 */
	public function draw(float $x, float $y, float $w, float $h): void
	{
		$frame = $this->frame;
		$chart = $frame->chart;
		$canvas = $frame->canvas;
		$bare = $chart->getSparkline();
		$valueLength = $this->horizontal ? $w : $h;
		$target = (int) max(2, min(10, round($valueLength / ($this->horizontal ? 90 : 46))));
		foreach ([0, 1] as $axis) {
			if ($axis === 0 || in_array(1, array_column($this->layers, 'axis'), true)) {
				$this->scales[$axis] = $this->valueScale($axis, $target);
			}
		}
		$this->domain = $this->domainScale((int) max(2, min(12, round(($this->horizontal ? $h : $w) / 95))));
		$layout = $bare ? null : ($this->horizontal ? $this->layoutHorizontal($x, $y, $w, $h) : $this->layoutVertical($x, $y, $w, $h));
		if ($layout === null) {
			$this->area = [$x, $y, $w, $h];
		}
		[$px, $py, $pw, $ph] = $this->area;
		if (!$bare) {
			$this->drawGrid();
			$this->drawAnnotations(Annotation::BAND);
		}
		// Bars and areas are cut exactly at the plot's edge; points on the edge are left whole.
		$spill = array_filter($this->fromZero) !== [] ? 1.0 : 6.0;
		$canvas->beginClip($px - $spill, $py - $spill, $pw + 2 * $spill, $ph + 2 * $spill);
		if ($this->bins !== null) {
			$this->drawHistogram();
		} elseif ($this->waterfall !== null) {
			$this->drawWaterfall();
		} else {
			$order = array_keys($this->layers);
			usort($order, fn (int $a, int $b): int => self::ORDER[$this->layers[$a]['type']->value] <=> self::ORDER[$this->layers[$b]['type']->value] ?: $a <=> $b);
			$bars = array_values(array_filter($order, fn (int $i): bool => $this->layers[$i]['type'] === ChartType::Bar));
			$boxes = array_values(array_filter($order, fn (int $i): bool => $this->layers[$i]['type'] === ChartType::BoxPlot));
			foreach ($order as $i) {
				match ($this->layers[$i]['type']) {
					ChartType::Bar => $this->drawBars($i, $bars),
					ChartType::Line => $this->drawLine($i, false),
					ChartType::Area => $this->drawLine($i, true),
					ChartType::Scatter => $this->drawPoints($i),
					ChartType::Bubble => $this->drawBubbles($i),
					ChartType::BoxPlot => $this->drawBoxes($i, $boxes),
					default => $this->drawPrices($i),
				};
			}
		}
		$canvas->endClip();
		if ($this->unplaceable > 0) {
			$frame->warn($this->unplaceable . ' value(s) are zero or negative and have no place on a logarithmic axis; they were left out.');
		}
		if ($layout === null) {
			return;
		}
		$this->drawAxes($layout);
		$this->drawAnnotations(Annotation::LINE);
		foreach ($this->valueLabels as [$lx, $ly, $text, $style]) {
			$canvas->text($lx, $ly, $text, $style);
		}
	}

	/**
	 * Works out, for stacked bars and areas, where each one starts and ends.
	 */
	private function prepareStacks(): void
	{
		$stacking = $this->frame->chart->getStacking();
		if ($stacking === Stacking::None || !$this->band) {
			return;
		}
		$groups = [];
		foreach ($this->layers as $i => $layer) {
			if ($layer['type'] === ChartType::Bar || $layer['type'] === ChartType::Area) {
				$groups[$layer['type']->value . $layer['axis']][] = $i;
			}
		}
		$negativeArea = false;
		foreach ($groups as $members) {
			$totals = array_fill(0, $this->count, 0.0);
			$values = [];
			foreach ($members as $i) {
				$values[$i] = $this->layers[$i]['series']->getValues();
				foreach ($values[$i] as $j => $value) {
					$totals[$j] += abs($value ?? 0.0);
				}
			}
			if ($stacking === Stacking::Percent) {
				for ($j = 0; $j < $this->count; $j++) {
					$shares = self::percentages(array_map(static fn (int $i): float => abs($values[$i][$j] ?? 0.0), $members), $this->frame->chart->getAccuracy()->exactPercentages);
					foreach ($members as $at => $i) {
						$this->percents[$i][$j] = $shares[$at] * (($values[$i][$j] ?? 0.0) < 0 ? -1 : 1);
					}
				}
			}
			$above = $below = array_fill(0, $this->count, 0.0);
			foreach ($members as $i) {
				$isArea = $this->layers[$i]['type'] === ChartType::Area;
				$stack = [];
				for ($j = 0; $j < $this->count; $j++) {
					$value = $values[$i][$j] ?? null;
					if ($value === null && !$isArea) {
						$stack[] = null;
						continue;
					}
					$value ??= 0.0;
					if ($stacking === Stacking::Percent) {
						$value = $totals[$j] > 0 ? $value / $totals[$j] * 100 : 0.0;
					}
					if ($value < 0 && $isArea) {
						$negativeArea = true;
					}
					if ($value >= 0) {
						$stack[] = [$above[$j], $above[$j] + $value];
						$above[$j] += $value;
					} else {
						$stack[] = [$below[$j], $below[$j] + $value];
						$below[$j] += $value;
					}
				}
				$this->stacks[$i] = $stack;
			}
		}
		if ($negativeArea) {
			$this->frame->warn('A stacked area holds negative values. A stack shows parts of a total, which negative parts do not have; the areas are stacked on each side of zero.');
		}
	}

	/**
	 * Finds the range of the data on each axis.
	 */
	private function prepareExtents(): void
	{
		foreach ($this->layers as $i => $layer) {
			$axis = $layer['axis'];
			$series = $layer['series'];
			if ($layer['type'] === ChartType::Bar || $layer['type'] === ChartType::Area) {
				$this->fromZero[$axis] = true;
			}
			if (isset($this->stacks[$i])) {
				foreach ($this->stacks[$i] as $pair) {
					if ($pair !== null) {
						$this->extend($axis, $pair[0]);
						$this->extend($axis, $pair[1]);
					}
				}
				continue;
			}
			$kind = $series->getKind();
			foreach ($series->getPoints() as $j => $point) {
				if ($point === null) {
					continue;
				}
				if ($kind === Series::XY || $kind === Series::XYZ) {
					$this->domainExtent[0] = min($this->domainExtent[0], $point[0]);
					$this->domainExtent[1] = max($this->domainExtent[1], $point[0]);
					if ($point[0] > 0) {
						$this->domainExtent[2] = min($this->domainExtent[2], $point[0]);
					}
					$this->extend($axis, $point[1]);
					if ($kind === Series::XYZ) {
						$this->maxSize = max($this->maxSize, $point[2]);
					}
				} else {
					foreach ($point as $value) {
						$this->extend($axis, $value);
					}
					foreach ($series->getOutliers()[$j] ?? [] as $value) {
						$this->extend($axis, $value);
					}
				}
			}
		}
		if ($this->maxSize > 0) {
			// Room for the bubbles at the edges, which would otherwise be cut by the plot's border.
			$pad = ($this->domainExtent[1] - $this->domainExtent[0]) * 0.1;
			$this->domainExtent[0] -= $pad;
			$this->domainExtent[1] += $pad;
			foreach ([0, 1] as $axis) {
				if (is_finite($this->lo[$axis])) {
					$pad = ($this->hi[$axis] - $this->lo[$axis]) * 0.1;
					$this->lo[$axis] -= $pad;
					$this->hi[$axis] += $pad;
				}
			}
		}
	}

	/**
	 * @param int $axis the value axis
	 * @param float $value a value on it
	 */
	private function extend(int $axis, float $value): void
	{
		$this->lo[$axis] = min($this->lo[$axis], $value);
		$this->hi[$axis] = max($this->hi[$axis], $value);
		if ($value > 0) {
			$this->loPositive[$axis] = min($this->loPositive[$axis], $value);
		}
	}

	/**
	 * Sorts the observations of a histogram into bins.
	 *
	 * Unless the chart fixes the number of bins it comes from the
	 * Freedman–Diaconis rule, which sizes bins by the spread of the middle
	 * half of the data and so is not thrown by outliers. Every series shares
	 * the same bins, or their bars could not be compared.
	 */
	private function prepareHistogram(): void
	{
		$samples = [];
		$all = [];
		foreach ($this->layers as $i => $layer) {
			$samples[$i] = array_values(array_filter($layer['series']->getValues(), static fn (?float $value): bool => $value !== null));
			array_push($all, ...$samples[$i]);
		}
		$this->fromZero[0] = true;
		$this->extend(0, 0.0);
		if ($all === []) {
			$this->bins = ['start' => 0.0, 'step' => 1.0, 'counts' => array_fill_keys(array_keys($this->layers), [0])];
			return;
		}
		sort($all);
		$n = count($all);
		[$lo, $hi] = [$all[0], $all[$n - 1]];
		$fixed = $this->frame->chart->getBins();
		if ($hi - $lo <= max(max(abs($lo), abs($hi)) * 1.0e-12, 1.0e-290)) {
			// One value, or a spread too fine for a float to cut into bins.
			[$start, $step, $count] = [$lo - 0.5, 1.0, 1];
		} elseif ($fixed !== null) {
			[$start, $step, $count] = [$lo, ($hi - $lo) / $fixed, $fixed];
		} else {
			$width = 2 * (Series::quantile($all, 0.75) - Series::quantile($all, 0.25)) / ($n ** (1 / 3));
			$wanted = $width > 0 ? ($hi - $lo) / $width : log($n, 2) + 1;
			$step = LinearScale::niceStep(($hi - $lo) / max(1.0, min(60.0, ceil($wanted))));
			$start = floor($lo / $step) * $step;
			$count = (int) max(1, min(500, ceil(($hi - $start) / $step - 1.0e-9)));
		}
		$counts = [];
		foreach ($samples as $i => $values) {
			$counts[$i] = array_fill(0, $count, 0);
			foreach ($values as $value) {
				$counts[$i][(int) max(0, min($count - 1, floor(($value - $start) / $step)))]++;
			}
			$this->extend(0, (float) max($counts[$i]));
		}
		$this->bins = ['start' => $start, 'step' => $step, 'counts' => $counts];
	}

	/**
	 * Works out the bars of a waterfall: each from the running total before it
	 * to the running total after.
	 */
	private function prepareWaterfall(): void
	{
		if (count($this->layers) > 1) {
			$this->frame->warn('A waterfall chart draws its first series; the others were left out.');
			$this->layers = [$this->layers[0]];
		}
		$this->fromZero[0] = true;
		$this->extend(0, 0.0);
		$this->waterfall = [];
		$total = 0.0;
		foreach ($this->layers === [] ? [] : $this->layers[0]['series']->getValues() as $value) {
			$value ??= 0.0;
			$this->waterfall[] = [$total, $total + $value, $value < 0 ? -1 : 1];
			$total += $value;
			$this->extend(0, $total);
		}
		$label = $this->frame->chart->getWaterfallTotal();
		$this->labels = array_slice(array_pad($this->labels, count($this->waterfall), ''), 0, count($this->waterfall));
		if ($label !== null && $this->waterfall !== []) {
			$this->waterfall[] = [0.0, $total, 0];
			$this->labels[] = $label;
		}
		$this->count = count($this->waterfall);
		$this->frame->limits->check('maxCategories', $this->count);
	}

	/**
	 * Builds the scale of a value axis.
	 * @param int $axis 0 for the primary axis, 1 for the secondary
	 * @param int $target about how many ticks to aim for
	 * @return Scale the scale
	 */
	private function valueScale(int $axis, int $target): Scale
	{
		$frame = $this->frame;
		$chart = $frame->chart;
		$settings = $axis === 0 ? $chart->getYAxis() : $chart->getY2Axis();
		$formatter = $this->formatter($settings);
		$fromZero = $this->fromZero[$axis] && $chart->getAccuracy()->zeroBaseline;
		[$min, $max] = [$settings->getMin(), $settings->getMax()];
		$maxTicks = $frame->limits->maxTicks;
		$target = $settings->getTickCount() ?? $target;
		if ($settings->getScale() === ScaleType::Log) {
			if ($this->fromZero[$axis]) {
				$frame->warn('Bars and areas on a logarithmic axis have no zero to be measured from; their lengths are not proportional to their values.');
			}
			if ($min !== null && $min <= 0) {
				$frame->warn('A logarithmic axis cannot start at zero or below; its minimum was not applied.');
				$min = null;
			}
			$lo = is_finite($this->loPositive[$axis]) ? $this->loPositive[$axis] : 1.0;
			$hi = $this->hi[$axis] > 0 ? $this->hi[$axis] : $lo * 10;
			return new LogScale($min ?? $lo, $max ?? $hi, $maxTicks, $min === null, $max === null, $settings->getFormat(), $formatter);
		}
		[$lo, $hi] = is_finite($this->lo[$axis]) ? [$this->lo[$axis], $this->hi[$axis]] : [0.0, 1.0];
		if ($fromZero) {
			$lo = min($lo, 0.0);
			$hi = max($hi, 0.0);
			if (($min !== null && $min > $lo) || ($max !== null && $max < $hi)) {
				$frame->warn('The axis range would cut bars or areas short of zero, which makes differences look larger than they are; it was not applied. Turn off the zeroBaseline accuracy setting to allow it.');
				$min = $min !== null && $min > $lo ? null : $min;
				$max = $max !== null && $max < $hi ? null : $max;
			}
		} elseif ($this->fromZero[$axis] && (($min ?? $lo) > 0 || ($max ?? $hi) < 0)) {
			$frame->warn('The value axis does not include zero, so the lengths of bars and areas are not proportional to their values.');
		}
		[$from, $to] = [$min ?? $lo, $max ?? $hi];
		if ($to < $from) {
			[$from, $to] = $min !== null ? [$from, $from] : [$to, $to];
		}
		return new LinearScale($from, $to, $target, $maxTicks, $min === null, $max === null, $settings->getFormat(), $formatter);
	}

	/**
	 * Builds the scale of the domain axis.
	 * @param int $target about how many ticks to aim for on a continuous domain
	 * @return Scale the scale
	 */
	private function domainScale(int $target): Scale
	{
		$frame = $this->frame;
		$settings = $frame->chart->getXAxis();
		$maxTicks = $frame->limits->maxTicks;
		if ($this->bins !== null) {
			$end = $this->bins['start'] + $this->bins['step'] * count(reset($this->bins['counts']) ?: [0]);
			return new LinearScale($this->bins['start'], $end, $target, $maxTicks, false, false, $settings->getFormat(), $this->formatter($settings));
		}
		if ($this->band) {
			return new BandScale($this->labels, $this->count);
		}
		$target = $settings->getTickCount() ?? $target;
		[$lo, $hi] = is_finite($this->domainExtent[0]) ? [$this->domainExtent[0], $this->domainExtent[1]] : [0.0, 1.0];
		[$min, $max] = [$settings->getMin(), $settings->getMax()];
		$formatter = $this->formatter($settings);
		if ($settings->getScale() === ScaleType::Time) {
			[$from, $to] = [$min ?? $lo, $max ?? $hi];
			if ($from >= TimeScale::EARLIEST && $to <= TimeScale::LATEST) {
				return new TimeScale($from, $to, $target, $maxTicks, new \DateTimeZone($settings->getTimeZone()), $settings->getTimeFormat(), $formatter);
			}
			$frame->warn('The x values are outside the years 1 to 9999 and cannot be shown as dates; they are shown as numbers.');
		}
		if ($settings->getScale() === ScaleType::Log) {
			if ($min !== null && $min <= 0) {
				$frame->warn('A logarithmic axis cannot start at zero or below; its minimum was not applied.');
				$min = null;
			}
			$lo = is_finite($this->domainExtent[2]) ? $this->domainExtent[2] : 1.0;
			return new LogScale($min ?? $lo, $max ?? ($hi > 0 ? $hi : $lo * 10), $maxTicks, $min === null, $max === null, $settings->getFormat(), $formatter);
		}
		[$from, $to] = [$min ?? $lo, $max ?? $hi];
		if ($to < $from) {
			[$from, $to] = $min !== null ? [$from, $from] : [$to, $to];
		}
		return new LinearScale($from, $to, $target, $maxTicks, $min === null, $max === null, $settings->getFormat(), $formatter);
	}

	/**
	 * @param Axis $settings an axis
	 * @return null|\Closure(float): string its formatter, wrapped so what it returns is cleaned
	 */
	private function formatter(Axis $settings): ?\Closure
	{
		$formatter = $settings->getFormatter();
		return $formatter === null ? null : fn (float $value): string => $this->frame->clean((string) $formatter($value));
	}

	/**
	 * Lays out an upright chart: values up the side, the domain along the bottom.
	 * @param float $x the left edge of the space
	 * @param float $y its top edge
	 * @param float $w its width
	 * @param float $h its height
	 * @return array<string, mixed> how the axis labels are arranged
	 */
	private function layoutVertical(float $x, float $y, float $w, float $h): array
	{
		$frame = $this->frame;
		$chart = $frame->chart;
		$canvas = $frame->canvas;
		$label = $frame->muted();
		$size = $frame->fontSize;
		$sides = [];
		foreach ([0 => $chart->getYAxis(), 1 => $chart->getY2Axis()] as $axis => $settings) {
			$sides[$axis] = 0.0;
			if (!isset($this->scales[$axis])) {
				continue;
			}
			if ($settings->getVisible()) {
				$widest = 0.0;
				foreach ($this->scales[$axis]->ticks() as [, $text]) {
					$widest = max($widest, $canvas->textWidth($text, $label));
				}
				$sides[$axis] = min($widest, $w * 0.3) + 8;
			}
			if ($settings->getTitle() !== '') {
				$sides[$axis] += $size * 1.5;
			}
		}
		$left = $sides[0];
		$right = max($sides[1], $size * 0.9);
		$top = $size * 0.7;
		$pw = max(10.0, $w - $left - $right);
		$xAxis = $chart->getXAxis();
		$ticks = $this->domain->ticks();
		$arrangement = ['angle' => 0.0, 'every' => 1, 'fit' => 0.0, 'height' => 0.0];
		if ($xAxis->getVisible() && $ticks !== []) {
			$widest = 0.0;
			foreach ($ticks as [, $text]) {
				$widest = max($widest, $canvas->textWidth($text, $label));
			}
			$slot = $pw / max(1, $this->band ? count($ticks) : count($ticks) - 1);
			if ($widest + 6 <= $slot) {
				$arrangement = ['angle' => 0.0, 'every' => 1, 'fit' => $slot, 'height' => $size * 1.2];
			} elseif (!$this->band) {
				$arrangement = ['angle' => 0.0, 'every' => (int) ceil(($widest + 10) / max(1.0, $slot)), 'fit' => $widest + 1, 'height' => $size * 1.2];
			} else {
				$fit = min($widest, max(40.0, $h * 0.22)) + 1;
				$arrangement = ['angle' => -45.0, 'every' => (int) max(1, ceil($size * 1.5 / max(0.5, $slot))), 'fit' => $fit, 'height' => $fit * 0.71 + $size * 0.8];
				// Slanted labels reach to the left of the first tick.
				$left = max($left, min($fit * 0.71 - $slot / 2, $w * 0.2));
				$pw = max(10.0, $w - $left - $right);
			}
		}
		$bottom = $arrangement['height'] + ($xAxis->getVisible() ? 7 : 2) + ($xAxis->getTitle() !== '' ? $size * 1.6 : 0);
		$this->area = [$x + $left, $y + $top, $pw, max(10.0, $h - $top - $bottom)];
		return $arrangement;
	}

	/**
	 * Lays out a horizontal chart: categories down the side, values along the bottom.
	 * @param float $x the left edge of the space
	 * @param float $y its top edge
	 * @param float $w its width
	 * @param float $h its height
	 * @return array<string, mixed> how the axis labels are arranged
	 */
	private function layoutHorizontal(float $x, float $y, float $w, float $h): array
	{
		$frame = $this->frame;
		$chart = $frame->chart;
		$canvas = $frame->canvas;
		$label = $frame->muted();
		$size = $frame->fontSize;
		$xAxis = $chart->getXAxis();
		$yAxis = $chart->getYAxis();
		$left = 0.0;
		$fit = 0.0;
		if ($xAxis->getVisible()) {
			foreach ($this->domain->ticks() as [, $text]) {
				$fit = max($fit, $canvas->textWidth($text, $label));
			}
			$fit = min($fit, $w * 0.32) + 1;
			$left = $fit + 8;
		}
		$left += $xAxis->getTitle() !== '' ? $size * 1.5 : 0;
		$widest = 0.0;
		$valueTicks = $this->scales[0]->ticks();
		foreach ($valueTicks as [, $text]) {
			$widest = max($widest, $canvas->textWidth($text, $label));
		}
		$right = max($size * 0.9, $widest / 2 + 2);
		$top = $size * 0.4;
		$bottom = ($yAxis->getVisible() ? $size * 1.2 + 7 : 2) + ($yAxis->getTitle() !== '' ? $size * 1.6 : 0);
		$pw = max(10.0, $w - $left - $right);
		$ph = max(10.0, $h - $top - $bottom);
		$this->area = [$x + $left, $y + $top, $pw, $ph];
		return [
			'angle' => 0.0,
			'every' => (int) max(1, ceil($size * 1.25 / max(0.5, $ph / max(1, $this->count)))),
			'fit' => $fit,
			'valueEvery' => (int) max(1, ceil(($widest + 10) / max(1.0, $pw / max(1, count($valueTicks) - 1)))),
		];
	}

	/**
	 * Maps a position on the domain and a position on the value axis to a point.
	 * @param float $d the position along the domain, 0 to 1
	 * @param float $v the position along the value axis, 0 to 1
	 * @return array{0: float, 1: float} the point on the canvas
	 */
	private function at(float $d, float $v): array
	{
		[$px, $py, $pw, $ph] = $this->area;
		// Kept within reach of the plot so no coordinate grows without bound.
		$d = max(-4.0, min(5.0, $d));
		$v = max(-4.0, min(5.0, $v));
		return $this->horizontal ? [$px + $v * $pw, $py + $d * $ph] : [$px + $d * $pw, $py + (1 - $v) * $ph];
	}

	/**
	 * @param int $axis a value axis
	 * @return float where marks measured from zero start on it, as a position from 0 to 1
	 */
	private function baseline(int $axis): float
	{
		$scale = $this->scales[$axis];
		return $scale->accepts(0.0) ? max(0.0, min(1.0, $scale->position(0.0))) : 0.0;
	}

	/**
	 * Draws the grid lines of the value axis and, where asked, the domain.
	 */
	private function drawGrid(): void
	{
		$frame = $this->frame;
		$chart = $frame->chart;
		$style = Style::stroke($frame->theme->grid, 1, [], true);
		[$px, $py, $pw, $ph] = $this->area;
		if ($chart->getYAxis()->getGrid() ?? true) {
			foreach ($this->scales[0]->ticks() as [$position]) {
				if ($position < -1.0e-6 || $position > 1 + 1.0e-6) {
					continue;
				}
				[$ax, $ay] = $this->at(0, $position);
				[$bx, $by] = $this->at(1, $position);
				$frame->canvas->line($ax, $ay, $bx, $by, $style);
			}
		}
		if ($chart->getXAxis()->getGrid() ?? (!$this->band && $this->bins === null)) {
			foreach ($this->domain->ticks() as [$position]) {
				if ($position < -1.0e-6 || $position > 1 + 1.0e-6) {
					continue;
				}
				[$ax, $ay] = $this->at($position, 0);
				[$bx, $by] = $this->at($position, 1);
				$frame->canvas->line($ax, $ay, $bx, $by, $style);
			}
		}
	}

	/**
	 * Draws the axis lines, ticks, labels and titles.
	 * @param array<string, mixed> $layout how the labels are arranged
	 */
	private function drawAxes(array $layout): void
	{
		$frame = $this->frame;
		$chart = $frame->chart;
		$canvas = $frame->canvas;
		$label = $frame->muted();
		$title = $frame->text(0.95);
		$size = $frame->fontSize;
		$line = Style::stroke($frame->theme->axis, 1, [], true);
		[$px, $py, $pw, $ph] = $this->area;
		$xAxis = $chart->getXAxis();
		$domainTicks = $this->domain->ticks();
		if ($this->horizontal) {
			if ($xAxis->getVisible()) {
				foreach ($domainTicks as $index => [$position, $text]) {
					if ($index % $layout['every'] === 0) {
						$canvas->text($px - 7, $py + $position * $ph, Text::fit($text, $layout['fit'], $label->size), $label->at(TextStyle::END));
					}
				}
			}
			if ($xAxis->getTitle() !== '') {
				$canvas->text($px - $layout['fit'] - 8 - $size * 0.75, $py + $ph / 2, Text::fit($xAxis->getTitle(), $ph, $title->size), $title->at(TextStyle::MIDDLE, TextStyle::MIDDLE, -90.0));
			}
			$yAxis = $chart->getYAxis();
			if ($yAxis->getVisible()) {
				foreach ($this->scales[0]->ticks() as $index => [$position, $text]) {
					if ($index % $layout['valueEvery'] === 0 && $position >= -1.0e-6 && $position <= 1 + 1.0e-6) {
						$canvas->text($px + $position * $pw, $py + $ph + 7, $text, $label->at(TextStyle::MIDDLE, TextStyle::TOP));
					}
				}
			}
			if ($yAxis->getTitle() !== '') {
				$canvas->text($px + $pw / 2, $py + $ph + ($yAxis->getVisible() ? $size * 1.2 + 9 : 4), Text::fit($yAxis->getTitle(), $pw, $title->size), $title->at(TextStyle::MIDDLE, TextStyle::TOP));
			}
			$zero = $this->baseline(0);
			$canvas->line($px + $zero * $pw, $py, $px + $zero * $pw, $py + $ph, $line);
			return;
		}
		foreach ([0 => $chart->getYAxis(), 1 => $chart->getY2Axis()] as $axis => $settings) {
			if (!isset($this->scales[$axis])) {
				continue;
			}
			$edge = $axis === 0 ? $px : $px + $pw;
			$toward = $axis === 0 ? -1 : 1;
			$widest = 0.0;
			if ($settings->getVisible()) {
				foreach ($this->scales[$axis]->ticks() as [$position, $text]) {
					if ($position < -1.0e-6 || $position > 1 + 1.0e-6) {
						continue;
					}
					$text = Text::fit($text, $pw * 0.4, $label->size);
					$widest = max($widest, $canvas->textWidth($text, $label));
					$canvas->text($edge + $toward * 7, $py + (1 - $position) * $ph, $text, $label->at($axis === 0 ? TextStyle::END : TextStyle::START));
				}
				if ($axis === 1) {
					$canvas->line($edge, $py, $edge, $py + $ph, $line);
				}
			}
			if ($settings->getTitle() !== '') {
				$canvas->text($edge + $toward * ($widest + 8 + $size * 0.75), $py + $ph / 2, Text::fit($settings->getTitle(), $ph, $title->size), $title->at(TextStyle::MIDDLE, TextStyle::MIDDLE, -90.0));
			}
		}
		if ($xAxis->getVisible()) {
			$slanted = $layout['angle'] !== 0.0;
			foreach ($domainTicks as $index => [$position, $text]) {
				if ($index % $layout['every'] !== 0 || $position < -1.0e-6 || $position > 1 + 1.0e-6) {
					continue;
				}
				$tx = $px + $position * $pw;
				if (!$this->band) {
					$canvas->line($tx, $py + $ph, $tx, $py + $ph + 4, $line);
				}
				$text = Text::fit($text, $layout['fit'], $label->size);
				if ($slanted) {
					$canvas->text($tx + $size * 0.3, $py + $ph + 9, $text, $label->at(TextStyle::END, TextStyle::MIDDLE, $layout['angle']));
				} else {
					$canvas->text($tx, $py + $ph + 7, $text, $label->at(TextStyle::MIDDLE, TextStyle::TOP));
				}
			}
		}
		if ($xAxis->getTitle() !== '') {
			$canvas->text($px + $pw / 2, $py + $ph + ($xAxis->getVisible() ? $layout['height'] + 9 : 4), Text::fit($xAxis->getTitle(), $pw, $title->size), $title->at(TextStyle::MIDDLE, TextStyle::TOP));
		}
		$zero = $this->baseline(0);
		$canvas->line($px, $py + (1 - $zero) * $ph, $px + $pw, $py + (1 - $zero) * $ph, $line);
		if ($zero > 1.0e-6) {
			$canvas->line($px, $py + $ph, $px + $pw, $py + $ph, Style::stroke($frame->theme->grid, 1, [], true));
		}
	}

	/**
	 * Draws the reference bands, or the reference lines.
	 * @param string $kind which of the two to draw
	 */
	private function drawAnnotations(string $kind): void
	{
		$frame = $this->frame;
		$canvas = $frame->canvas;
		[$px, $py, $pw, $ph] = $this->area;
		foreach ($frame->chart->getAnnotations() as $annotation) {
			if ($annotation->kind !== $kind) {
				continue;
			}
			$onDomain = $annotation->axis === 'x';
			$scale = $onDomain ? $this->domain : $this->scales[0];
			if (!$scale->accepts($annotation->from) || !$scale->accepts($annotation->to)) {
				$frame->warn('An annotation has no place on its axis and was left out.');
				continue;
			}
			$from = max(0.0, min(1.0, $scale->position($annotation->from)));
			$to = max(0.0, min(1.0, $scale->position($annotation->to)));
			$color = $annotation->color ?? ($kind === Annotation::BAND ? $frame->theme->muted : $frame->theme->text);
			$label = $frame->muted(0.88)->in($annotation->color ?? $frame->theme->text);
			if ($kind === Annotation::BAND) {
				[$ax, $ay] = $onDomain ? $this->at($from, 0) : $this->at(0, $from);
				[$bx, $by] = $onDomain ? $this->at($to, 1) : $this->at(1, $to);
				$canvas->rect(min($ax, $bx), min($ay, $by), abs($bx - $ax), abs($by - $ay), Style::fill($color->withAlpha(min($color->a, 0.14))));
				if ($annotation->label !== '') {
					$canvas->text(min($ax, $bx) + 4, min($ay, $by) + 3, Text::fit($annotation->label, max(0.0, abs($bx - $ax) - 8), $label->size), $label->at(TextStyle::START, TextStyle::TOP));
				}
				continue;
			}
			$outside = $scale->position($annotation->from);
			if ($outside < -1.0e-6 || $outside > 1 + 1.0e-6) {
				continue;
			}
			[$ax, $ay] = $onDomain ? $this->at($from, 0) : $this->at(0, $from);
			[$bx, $by] = $onDomain ? $this->at($from, 1) : $this->at(1, $from);
			$canvas->line($ax, $ay, $bx, $by, Style::stroke($color, 1.5, [6, 4]));
			if ($annotation->label !== '') {
				$upright = abs($bx - $ax) < abs($by - $ay);
				$text = Text::fit($annotation->label, $pw * 0.5, $label->size);
				if ($upright) {
					$nearRight = $ax > $px + $pw * 0.6;
					$canvas->text($ax + ($nearRight ? -5 : 5), $py + 3, $text, $label->at($nearRight ? TextStyle::END : TextStyle::START, TextStyle::TOP));
				} else {
					$canvas->text($px + $pw - 4, $ay - 4, $text, $label->at(TextStyle::END, TextStyle::BOTTOM));
				}
			}
		}
	}

	/**
	 * Works out where each point of a series falls.
	 * @param int $i the layer
	 * @return list<null|array{0: float, 1: float, 2: float, 3: float, 4: int}> for each point, its domain position, value position, base position, value and index; null for a gap
	 */
	private function points(int $i): array
	{
		$layer = $this->layers[$i];
		$scale = $this->scales[$layer['axis']];
		$base = $this->baseline($layer['axis']);
		$placed = [];
		foreach ($layer['series']->getPoints() as $j => $point) {
			$stack = $this->stacks[$i][$j] ?? null;
			if ($point === null && $stack === null) {
				$placed[] = null;
				continue;
			}
			if ($this->band) {
				$d = $this->domain->position($j);
				$value = $stack[1] ?? $point[0];
			} else {
				if (!$this->domain->accepts($point[0])) {
					$this->unplaceable++;
					$placed[] = null;
					continue;
				}
				$d = $this->domain->position($point[0]);
				$value = $point[1];
			}
			if (!$scale->accepts($value)) {
				$this->unplaceable++;
				$placed[] = null;
				continue;
			}
			$from = $stack === null ? $base : ($scale->accepts($stack[0]) ? $scale->position($stack[0]) : 0.0);
			$placed[] = [$d, $scale->position($value), $from, $value, $j];
		}
		return $placed;
	}

	/**
	 * Draws a line series, with the area under it if it is an area series.
	 * @param int $i the layer
	 * @param bool $filled whether the area under the line is filled
	 */
	private function drawLine(int $i, bool $filled): void
	{
		$frame = $this->frame;
		$chart = $frame->chart;
		$canvas = $frame->canvas;
		$layer = $this->layers[$i];
		$series = $layer['series'];
		$accuracy = $chart->getAccuracy();
		$points = $this->points($i);
		if (!$accuracy->breakAtGaps) {
			$points = array_values(array_filter($points));
		}
		$mode = match (true) {
			$series->getStep() ?? $chart->getStep() => Curve::STEP,
			$series->getSmooth() ?? $chart->getSmooth() => $accuracy->monotoneCurves ? Curve::MONOTONE : Curve::CARDINAL,
			default => Curve::LINEAR,
		};
		$runs = [];
		$run = [];
		foreach ($points as $point) {
			if ($point === null) {
				if ($run !== []) {
					$runs[] = $run;
					$run = [];
				}
				continue;
			}
			$run[] = $point;
		}
		if ($run !== []) {
			$runs[] = $run;
		}
		$width = $series->getLineWidth() ?? ($chart->getSparkline() ? min(1.5, $chart->getLineWidth()) : $chart->getLineWidth());
		$stacked = isset($this->stacks[$i]);
		$opacity = $stacked ? 0.82 : ($accuracy->translucentOverlap ? 0.28 : 0.9);
		$total = array_sum(array_map(count(...), $runs));
		$marked = $series->getMarkers() ?? $chart->getMarkers() ?? ($total <= 40 && !$chart->getSparkline() && $mode !== Curve::STEP);
		$shape = $frame->shape($layer['index']);
		$step = min(8, $layer['index']);
		foreach ($runs as $run) {
			$top = array_map(static fn (array $point): array => [$point[0], $point[1]], $run);
			$segments = Curve::segments($top, $mode);
			if ($filled && count($run) > 1) {
				$area = new Path();
				$this->trace($area, $top[0], $segments);
				if ($stacked) {
					$floor = array_map(static fn (array $point): array => [$point[0], $point[2]], $run);
					$back = Curve::reverse($floor[0], Curve::segments($floor, $mode));
					$area->lineTo(...$this->at(...$floor[count($floor) - 1]));
					$this->trace($area, null, $back);
				} else {
					$area->lineTo(...$this->at($top[count($top) - 1][0], $run[0][2]));
					$area->lineTo(...$this->at($top[0][0], $run[0][2]));
				}
				$canvas->path($area->close(), Style::fill($layer['color']->withAlpha($opacity), Motion::Fade, $step));
			}
			if (count($run) > 1) {
				$line = new Path();
				$this->trace($line, $top[0], $segments);
				$canvas->path($line, new Style(null, $layer['color'], $width, $series->getDash(), false, Motion::Draw, $step));
			}
			foreach ($run as $point) {
				[$mx, $my] = $this->at($point[0], $point[1]);
				// A point with a gap on both sides has no line to show it.
				if ($marked || count($run) === 1) {
					$canvas->beginGroup($this->tip($layer, $point[4], $point[3]));
					$frame->marker($shape, $mx, $my, max(2.2, $width * 1.5), Style::fill($layer['color'], Motion::Fade, $step));
					$canvas->endGroup();
				}
				if ($chart->getShowValues() && $total <= 60) {
					$this->valueLabels[] = [$mx, $my - $width - 5, $this->value($point[3], $layer['axis']), $frame->muted(0.85)->at(TextStyle::MIDDLE, TextStyle::BOTTOM)];
				}
			}
		}
		if ($chart->getSparkline() && $runs !== []) {
			$last = $runs[count($runs) - 1];
			[$mx, $my] = $this->at($last[count($last) - 1][0], $last[count($last) - 1][1]);
			$canvas->circle($mx, $my, $width * 1.4, Style::fill($layer['color']));
		}
	}

	/**
	 * Adds curve segments, given in axis positions, to a path in canvas points.
	 * @param Path $path the path to add to
	 * @param null|array{0: float, 1: float} $start the point the segments start at, or null when the path is already there
	 * @param list<array{0: float, 1: float, 2: float, 3: float, 4: float, 5: float}> $segments the segments
	 */
	private function trace(Path $path, ?array $start, array $segments): void
	{
		if ($start !== null) {
			$path->lineTo(...$this->at(...$start));
		}
		foreach ($segments as $segment) {
			$path->curveTo(...$this->at($segment[0], $segment[1]), ...$this->at($segment[2], $segment[3]), ...$this->at($segment[4], $segment[5]));
		}
	}

	/**
	 * Draws a bar series.
	 * @param int $i the layer
	 * @param list<int> $bars every bar layer, in drawing order
	 */
	private function drawBars(int $i, array $bars): void
	{
		$frame = $this->frame;
		$chart = $frame->chart;
		$layer = $this->layers[$i];
		$stacked = isset($this->stacks[$i]);
		if ($stacked) {
			$axes = array_values(array_unique(array_map(fn (int $b): int => $this->layers[$b]['axis'], $bars)));
			sort($axes);
			[$slot, $slots] = [(int) array_search($layer['axis'], $axes, true), count($axes)];
		} else {
			[$slot, $slots] = [(int) array_search($i, $bars, true), count($bars)];
		}
		$band = 1 / max(1, $this->count);
		$group = $band * $chart->getBarWidth();
		$width = $group / $slots;
		[, , $pw, $ph] = $this->area;
		$pixels = $width * ($this->horizontal ? $ph : $pw);
		$inset = $slots > 1 && $pixels > 6 ? $width * 0.06 : 0.0;
		foreach ($this->points($i) as $point) {
			if ($point === null) {
				continue;
			}
			[$d, $v, $base, $value, $j] = $point;
			$from = $d - $group / 2 + $slot * $width + $inset;
			$this->bar($from, $from + $width - 2 * $inset, $base, $v, $layer['color'], $j, $this->tip($layer, $j, $stacked && $chart->getStacking() === Stacking::Percent ? ($layer['series']->getValues()[$j] ?? $value) : ($stacked ? $this->stacks[$i][$j][1] - $this->stacks[$i][$j][0] : $value)));
			if ($chart->getShowValues() && $pixels >= $frame->fontSize * 0.9) {
				$shown = $stacked ? $this->stacks[$i][$j][1] - $this->stacks[$i][$j][0] : $value;
				$this->barLabel($from + $width / 2 - $inset, $base, $v, isset($this->percents[$i][$j]) ? $this->percents[$i][$j] . '%' : $this->value($shown, $layer['axis']), $stacked, $layer['color']);
			}
		}
	}

	/**
	 * Draws one bar.
	 * @param float $d0 where it starts along the domain
	 * @param float $d1 where it ends along the domain
	 * @param float $v0 the position its value is measured from
	 * @param float $v1 the position of its value
	 * @param Color $color its colour
	 * @param int $turn its turn among the bars, for animation
	 * @param string $tip its tooltip
	 */
	private function bar(float $d0, float $d1, float $v0, float $v1, Color $color, int $turn, string $tip): void
	{
		$canvas = $this->frame->canvas;
		[$ax, $ay] = $this->at($d0, $v0);
		[$bx, $by] = $this->at($d1, $v1);
		$rising = $v1 >= $v0;
		$motion = $this->horizontal ? ($rising ? Motion::GrowRight : Motion::GrowLeft) : ($rising ? Motion::GrowUp : Motion::GrowDown);
		$canvas->beginGroup($tip);
		$canvas->rect(min($ax, $bx), min($ay, $by), abs($bx - $ax), abs($by - $ay), new Style($color, null, 1.0, [], true, $motion, min(30, $turn)));
		$canvas->endGroup();
	}

	/**
	 * Queues the value label of a bar: beyond its end, or inside it when stacked.
	 * @param float $d the middle of the bar along the domain
	 * @param float $v0 the position its value is measured from
	 * @param float $v1 the position of its value
	 * @param string $text the label
	 * @param bool $inside whether the label goes inside the bar
	 * @param Color $color the bar's colour
	 */
	private function barLabel(float $d, float $v0, float $v1, string $text, bool $inside, Color $color): void
	{
		$frame = $this->frame;
		$style = $frame->muted(0.85);
		[, , $pw, $ph] = $this->area;
		$length = abs($v1 - $v0) * ($this->horizontal ? $pw : $ph);
		if ($inside) {
			$needed = $this->horizontal ? $frame->canvas->textWidth($text, $style) + 6 : $style->size * 1.3;
			if ($length >= $needed) {
				[$lx, $ly] = $this->at($d, ($v0 + $v1) / 2);
				$this->valueLabels[] = [$lx, $ly, $text, $style->in($color->contrasting())->at(TextStyle::MIDDLE)];
			}
			return;
		}
		[$lx, $ly] = $this->at($d, $v1);
		$rising = $v1 >= $v0;
		if ($this->horizontal) {
			$this->valueLabels[] = [$lx + ($rising ? 5 : -5), $ly, $text, $style->at($rising ? TextStyle::START : TextStyle::END)];
		} else {
			$this->valueLabels[] = [$lx, $ly + ($rising ? -4 : 4), $text, $style->at(TextStyle::MIDDLE, $rising ? TextStyle::BOTTOM : TextStyle::TOP)];
		}
	}

	/**
	 * Draws a series of points.
	 * @param int $i the layer
	 */
	private function drawPoints(int $i): void
	{
		$frame = $this->frame;
		$chart = $frame->chart;
		$layer = $this->layers[$i];
		$shape = $frame->shape($layer['index']);
		$points = array_values(array_filter($this->points($i)));
		$alpha = $chart->getAccuracy()->translucentOverlap ? (count($points) > 400 ? 0.4 : 0.7) : 1.0;
		$style = Style::fill($layer['color']->withAlpha($alpha), Motion::Fade, min(8, $layer['index']));
		$radius = count($points) > 1500 ? 2.0 : 3.6;
		foreach ($points as [$d, $v, , $value, $j]) {
			[$mx, $my] = $this->at($d, $v);
			$frame->canvas->beginGroup($this->tip($layer, $j, $value));
			$frame->marker($shape, $mx, $my, $radius, $style);
			$frame->canvas->endGroup();
			if ($chart->getShowValues() && count($points) <= 60) {
				$this->valueLabels[] = [$mx, $my - 7, $this->value($value, $layer['axis']), $frame->muted(0.85)->at(TextStyle::MIDDLE, TextStyle::BOTTOM)];
			}
		}
	}

	/**
	 * Draws a series of bubbles, largest first so none hides a smaller one.
	 * @param int $i the layer
	 */
	private function drawBubbles(int $i): void
	{
		$frame = $this->frame;
		$chart = $frame->chart;
		$layer = $this->layers[$i];
		$raw = $layer['series']->getPoints();
		[, , $pw, $ph] = $this->area;
		$largest = max(4.0, min($pw, $ph) * 0.09);
		$byArea = $chart->getAccuracy()->proportionalArea;
		$bubbles = [];
		$negative = 0;
		foreach (array_filter($this->points($i)) as [$d, $v, , $value, $j]) {
			$size = $raw[$j][2] ?? 0.0;
			if ($size < 0) {
				$negative++;
				continue;
			}
			$share = $this->maxSize > 0 ? $size / $this->maxSize : 0.0;
			$bubbles[] = [$d, $v, $value, $j, $size, $largest * ($byArea ? sqrt($share) : $share)];
		}
		if ($negative > 0) {
			$frame->warn($negative . ' bubble(s) have a negative size, which an area cannot show; they were left out.');
		}
		usort($bubbles, static fn (array $a, array $b): int => $b[5] <=> $a[5] ?: $a[3] <=> $b[3]);
		$alpha = $chart->getAccuracy()->translucentOverlap ? 0.55 : 1.0;
		$style = new Style($layer['color']->withAlpha($alpha), $layer['color'], 1.0, [], false, Motion::Pop, min(8, $layer['index']));
		foreach ($bubbles as [$d, $v, $value, $j, $size, $radius]) {
			[$mx, $my] = $this->at($d, $v);
			$frame->canvas->beginGroup($this->tip($layer, $j, $value) . ' (' . $chart->getYAxis()->getFormat()->format($size) . ')');
			$frame->canvas->circle($mx, $my, max(1.0, $radius), $style);
			$frame->canvas->endGroup();
		}
	}

	/**
	 * Draws a series of candlesticks or OHLC bars.
	 * @param int $i the layer
	 */
	private function drawPrices(int $i): void
	{
		$frame = $this->frame;
		$canvas = $frame->canvas;
		$layer = $this->layers[$i];
		$scale = $this->scales[$layer['axis']];
		$half = min(0.5, $frame->chart->getBarWidth() * 0.9) / max(1, $this->count) / 2;
		$own = $layer['series']->getColor();
		$colors = $own === null ? [Color::fromInt(self::RISE_FALL[0]), Color::fromInt(self::RISE_FALL[1])] : [$own, $own->mix($frame->theme->text, 0.55)];
		foreach ($layer['series']->getPoints() as $j => $point) {
			if ($point === null) {
				continue;
			}
			[$open, $high, $low, $close] = $point;
			if (!$scale->accepts($low) || !$scale->accepts($high)) {
				$this->unplaceable++;
				continue;
			}
			$d = $this->domain->position($j);
			$color = $colors[$close >= $open ? 0 : 1];
			$stroke = Style::stroke($color, 1.5);
			$canvas->beginGroup($this->tip($layer, $j, $close) . ' (open ' . $this->value($open, $layer['axis']) . ', high ' . $this->value($high, $layer['axis']) . ', low ' . $this->value($low, $layer['axis']) . ')');
			[$ax, $ay] = $this->at($d, $scale->position($low));
			[$bx, $by] = $this->at($d, $scale->position($high));
			$canvas->line($ax, $ay, $bx, $by, $stroke);
			if ($layer['type'] === ChartType::Candlestick) {
				[$ax, $ay] = $this->at($d - $half, $scale->position($open));
				[$bx, $by] = $this->at($d + $half, $scale->position($close));
				// A falling candle is filled and a rising one hollow, so the two differ in more than colour.
				$fill = $close >= $open ? $frame->theme->background->withAlpha(1.0) : $color;
				$long = $this->horizontal ? abs($bx - $ax) : abs($by - $ay);
				if ($long < 1) {
					$canvas->line($ax, $ay, $this->horizontal ? $ax : $bx, $this->horizontal ? $by : $ay, $stroke);
				} else {
					$canvas->rect(min($ax, $bx), min($ay, $by), abs($bx - $ax), abs($by - $ay), new Style($fill, $color, 1.5, [], false, Motion::Fade, min(30, $j)));
				}
			} else {
				foreach ([[$open, -$half], [$close, $half]] as [$price, $reach]) {
					[$ax, $ay] = $this->at($d, $scale->position($price));
					[$bx, $by] = $this->at($d + $reach, $scale->position($price));
					$canvas->line($ax, $ay, $bx, $by, $stroke);
				}
			}
			$canvas->endGroup();
		}
	}

	/**
	 * Draws a series of box plots.
	 * @param int $i the layer
	 * @param list<int> $boxes every box layer, in drawing order
	 */
	private function drawBoxes(int $i, array $boxes): void
	{
		$frame = $this->frame;
		$canvas = $frame->canvas;
		$layer = $this->layers[$i];
		$scale = $this->scales[$layer['axis']];
		$group = $frame->chart->getBarWidth() / max(1, $this->count);
		$width = $group / count($boxes);
		$slot = (int) array_search($i, $boxes, true);
		$stroke = Style::stroke($layer['color'], 1.5);
		$outliers = $layer['series']->getOutliers();
		foreach ($layer['series']->getPoints() as $j => $point) {
			if ($point === null) {
				continue;
			}
			if (!$scale->accepts($point[0])) {
				$this->unplaceable++;
				continue;
			}
			[$min, $q1, $median, $q3, $max] = array_map($scale->position(...), $point);
			$from = $this->domain->position($j) - $group / 2 + $slot * $width + $width * 0.12;
			$to = $from + $width * 0.76;
			$middle = ($from + $to) / 2;
			$canvas->beginGroup($this->tip($layer, $j, $point[2]) . ' (median; quartiles ' . $this->value($point[1], $layer['axis']) . ' to ' . $this->value($point[3], $layer['axis']) . ', whiskers ' . $this->value($point[0], $layer['axis']) . ' to ' . $this->value($point[4], $layer['axis']) . ')');
			foreach ([[$min, $q1], [$q3, $max]] as [$a, $b]) {
				$canvas->line(...$this->at($middle, $a), ...$this->at($middle, $b), ...[$stroke]);
			}
			foreach ([$min, $max] as $cap) {
				$canvas->line(...$this->at($middle - $width * 0.18, $cap), ...$this->at($middle + $width * 0.18, $cap), ...[$stroke]);
			}
			[$ax, $ay] = $this->at($from, $q1);
			[$bx, $by] = $this->at($to, $q3);
			$canvas->rect(min($ax, $bx), min($ay, $by), abs($bx - $ax), abs($by - $ay), new Style($layer['color']->withAlpha(0.3), $layer['color'], 1.5, [], false, Motion::Fade, min(30, $j)));
			$canvas->line(...$this->at($from, $median), ...$this->at($to, $median), ...[Style::stroke($layer['color'], 2.5)]);
			foreach ($outliers[$j] ?? [] as $value) {
				if ($scale->accepts($value)) {
					[$mx, $my] = $this->at($middle, $scale->position($value));
					$canvas->circle($mx, $my, 2.4, new Style(null, $layer['color'], 1.2));
				}
			}
			$canvas->endGroup();
		}
	}

	/**
	 * Draws the bars of a histogram, each spanning its bin.
	 */
	private function drawHistogram(): void
	{
		$frame = $this->frame;
		$bins = $this->bins ?? ['start' => 0.0, 'step' => 1.0, 'counts' => []];
		$several = count($bins['counts']) > 1;
		$alpha = $several && $frame->chart->getAccuracy()->translucentOverlap ? 0.55 : 1.0;
		$base = $this->baseline(0);
		[, , $pw] = $this->area;
		foreach ($bins['counts'] as $i => $counts) {
			$layer = $this->layers[$i];
			$gap = $pw / max(1, count($counts)) > 5 ? 0.5 / max(1.0, $pw) : 0.0;
			foreach ($counts as $bin => $count) {
				if ($count === 0) {
					continue;
				}
				$from = $bins['start'] + $bin * $bins['step'];
				$to = $from + $bins['step'];
				$tip = ($layer['series']->getName() === '' ? '' : $layer['series']->getName() . ': ') . $this->domain->label($from) . " \u{2013} " . $this->domain->label($to) . ': ' . $count;
				$this->bar($this->domain->position($from) + $gap, $this->domain->position($to) - $gap, $base, $this->scales[0]->position((float) $count), $layer['color']->withAlpha($alpha), $bin, $tip);
				if ($frame->chart->getShowValues() && !$several) {
					$this->barLabel($this->domain->position(($from + $to) / 2), $base, $this->scales[0]->position((float) $count), (string) $count, false, $layer['color']);
				}
			}
		}
	}

	/**
	 * Draws the bars of a waterfall and the lines that carry each total to the next bar.
	 */
	private function drawWaterfall(): void
	{
		$frame = $this->frame;
		$chart = $frame->chart;
		$scale = $this->scales[0];
		$band = 1 / max(1, $this->count);
		$half = $band * $chart->getBarWidth() / 2;
		$layer = $this->layers[0] ?? null;
		$before = null;
		foreach ($this->waterfall ?? [] as $j => [$from, $to, $direction]) {
			$d = $this->domain->position($j);
			$color = match ($direction) {
				1 => Color::fromInt(self::RISE_FALL[0]),
				-1 => Color::fromInt(self::RISE_FALL[1]),
				default => $frame->theme->muted,
			};
			if (!$scale->accepts($from) || !$scale->accepts($to)) {
				$this->unplaceable++;
				continue;
			}
			if ($before !== null) {
				$frame->canvas->line(...$this->at($d - $band + $half, $scale->position($before)), ...$this->at($d - $half, $scale->position($before)), ...[Style::stroke($frame->theme->axis, 1, [], true)]);
			}
			$change = $to - $from;
			$tip = ($this->labels[$j] ?? '') . ': ' . ($direction === 0 ? '' : ($change >= 0 ? '+' : '')) . $this->value($change, 0) . ($direction === 0 ? '' : ' (running total ' . $this->value($to, 0) . ')');
			$this->bar($d - $half, $d + $half, $scale->position($from), $scale->position($to), $layer === null || $layer['series']->getColor() === null || $direction !== 1 ? $color : $layer['series']->getColor(), $j, $tip);
			if ($chart->getShowValues()) {
				$this->barLabel($d, $scale->position($from), $scale->position($to), ($direction !== 0 && $change > 0 ? '+' : '') . $this->value($change, 0), false, $color);
			}
			$before = $to;
		}
	}

	/**
	 * @param array{series: Series, index: int, type: ChartType, color: Color, axis: int} $layer a layer
	 * @param int $j the index of one of its points
	 * @param float $value the value of the point
	 * @return string the tooltip of the point
	 */
	private function tip(array $layer, int $j, float $value): string
	{
		$name = $layer['series']->getName();
		if ($this->band) {
			$where = $this->labels[$j] ?? (string) ($j + 1);
		} else {
			$point = $layer['series']->getPoints()[$j] ?? null;
			$where = $point === null ? '' : $this->domain->label($point[0]);
		}
		return ($name === '' ? '' : $name . ', ') . $where . ': ' . $this->value($value, $layer['axis']);
	}

	/**
	 * @param float $value a value
	 * @param int $axis the value axis it is on
	 * @return string the value as the axis would write it, with enough decimals to tell it from its neighbours
	 */
	private function value(float $value, int $axis): string
	{
		$chart = $this->frame->chart;
		return $this->frame->format($value, $axis === 0 ? $chart->getYAxis() : $chart->getY2Axis());
	}
}
