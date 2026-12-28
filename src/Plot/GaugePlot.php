<?php

/**
 * GaugePlot class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Plot;

use Belisoful\Charts\Annotation;
use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Render\Motion;
use Belisoful\Charts\Render\Path;
use Belisoful\Charts\Render\Style;
use Belisoful\Charts\Render\TextStyle;
use Belisoful\Charts\Series;
use Belisoful\Charts\Text\Text;

/**
 * GaugePlot class.
 *
 * Draws a gauge: one value against a range, as an arc over a half circle.
 * The range is the y axis's minimum and maximum, 0 to 100 unless set. Bands
 * annotated on the y axis colour their stretch of the dial.
 *
 * The arc's angle is the value's share of the range, and the number itself is
 * written in the middle; a value outside the range fills or empties the dial
 * and is reported, so the dial never suggests a reading it does not have.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class GaugePlot extends Plot
{
	/** @var null|float the value shown */
	private ?float $value = null;

	/** @var string the name written under the value */
	private string $name = '';

	/**
	 * {@inheritDoc}
	 */
	protected function prepare(): void
	{
		$chart = $this->frame->chart;
		$all = $chart->getSeries();
		if ($all === []) {
			return;
		}
		if ($all[0]->getKind() !== Series::Y) {
			throw new InvalidDataException("The data of a series does not fit the 'gauge' chart type.");
		}
		foreach ($all[0]->getValues() as $index => $value) {
			if ($value !== null) {
				$this->value = $value;
				$this->name = $chart->getCategories()[$index] ?? $all[0]->getName();
				break;
			}
		}
		if (count($all) > 1 || $all[0]->count() > 1) {
			$this->frame->warn('A gauge shows one value; only the first was drawn.');
		}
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
		$settings = $chart->getYAxis();
		$max = $settings->getMax();
		$min = $settings->getMin() ?? ($max !== null && $max <= 0 ? $max - 100.0 : 0.0);
		$max ??= max(100.0, $min + 100.0);
		$label = $frame->muted();
		$outer = max(4.0, min($w / 2 - 2, $h - $label->size * 1.8));
		$inner = $outer * ($chart->getInnerRadius() ?? 0.72);
		$cx = $x + $w / 2;
		$cy = $y + ($h + $outer - $label->size * 1.8) / 2;
		$angle = static fn (float $value): float => M_PI + max(0.0, min(1.0, ($value - $min) / ($max - $min))) * M_PI;
		$canvas->path(Path::sector($cx, $cy, $outer, $inner, M_PI, 2 * M_PI), Style::fill($frame->theme->grid));
		foreach ($chart->getAnnotations() as $annotation) {
			if ($annotation->kind === Annotation::BAND && $annotation->axis === 'y' && $annotation->to > $min && $annotation->from < $max) {
				$color = $annotation->color ?? $frame->theme->muted;
				$canvas->beginGroup($annotation->label);
				$canvas->path(Path::sector($cx, $cy, $outer, $outer - ($outer - $inner) * 0.22, $angle($annotation->from), $angle($annotation->to)), Style::fill($color));
				$canvas->endGroup();
			}
		}
		$canvas->text($cx - ($outer + $inner) / 2, $cy + 6, $frame->format($min, $settings), $label->at(TextStyle::MIDDLE, TextStyle::TOP));
		$canvas->text($cx + ($outer + $inner) / 2, $cy + 6, $frame->format($max, $settings), $label->at(TextStyle::MIDDLE, TextStyle::TOP));
		if ($this->value === null) {
			$frame->warn('The chart has no value to show.');
			return;
		}
		if ($this->value < $min || $this->value > $max) {
			$frame->warn('The value is outside the range of the gauge; the dial shows the nearest end of its range.');
		}
		$series = $chart->getSeries()[0];
		$canvas->beginGroup(($this->name === '' ? '' : $this->name . ': ') . $frame->format($this->value, $settings));
		if ($angle($this->value) > M_PI) {
			$canvas->path(Path::sector($cx, $cy, $outer - ($outer - $inner) * 0.28, $inner, M_PI, $angle($this->value)), Style::fill($frame->color(0, $series), Motion::Fade));
		}
		$canvas->endGroup();
		$big = $frame->text(max(1.2, min(3.0, $inner / $frame->fontSize / 2.4)), true)->at(TextStyle::MIDDLE, TextStyle::BOTTOM);
		$canvas->text($cx, $cy - ($this->name === '' ? 2 : $label->size * 1.3), Text::fit($frame->format($this->value, $settings), $inner * 1.8, $big->size, true), $big);
		if ($this->name !== '') {
			$canvas->text($cx, $cy - 2, Text::fit($this->name, $inner * 1.8, $label->size), $label->at(TextStyle::MIDDLE, TextStyle::BOTTOM));
		}
	}
}
