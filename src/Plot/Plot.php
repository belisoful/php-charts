<?php

/**
 * Plot class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Plot;

use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Render\Frame;
use Belisoful\Charts\Series;
use Belisoful\Charts\Style\Color;

/**
 * Plot class.
 *
 * The part of a chart that draws its data, for one family of chart types. A
 * plot reads the chart when it is made, so data that does not fit the type is
 * refused before anything is drawn, then says what its legend holds and draws
 * itself into the rectangle it is given.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
abstract class Plot
{
	/**
	 * @param Frame $frame what this rendering shares
	 */
	public function __construct(protected Frame $frame)
	{
		$this->prepare();
	}

	/**
	 * Reads the chart's data and settings.
	 * @throws \Belisoful\Charts\Exception\InvalidDataException if the data does not fit the chart's type
	 */
	abstract protected function prepare(): void;

	/**
	 * @return list<array{label: string, color: Color, shape: string}> what the legend lists: a label, a colour and a swatch shape ('bar', 'line' or a marker shape) for each entry
	 */
	abstract public function legend(): array;

	/**
	 * Draws the data.
	 * @param float $x the left edge of the rectangle to draw in
	 * @param float $y its top edge
	 * @param float $w its width
	 * @param float $h its height
	 */
	abstract public function draw(float $x, float $y, float $w, float $h): void;

	/**
	 * Reads the chart as parts of one whole: the values of its first series,
	 * labelled by the categories. A part cannot be negative, so a negative
	 * value is left out and reported.
	 * @param bool $keepZero whether parts of zero are kept
	 * @throws InvalidDataException if the first series is not one value per category
	 * @return list<array{label: string, value: float, index: int}> the parts, with their position in the data
	 */
	protected function parts(bool $keepZero = false): array
	{
		$frame = $this->frame;
		$all = $frame->chart->getSeries();
		if ($all === []) {
			return [];
		}
		if ($all[0]->getKind() !== Series::Y) {
			throw new InvalidDataException("The data of a series does not fit the '{$frame->chart->getType()->value}' chart type.");
		}
		if (count($all) > 1) {
			$frame->warn('This chart type shows one series; only the first was drawn.');
		}
		$labels = $frame->chart->getCategories();
		$parts = [];
		$negative = 0;
		foreach ($all[0]->getValues() as $index => $value) {
			if ($value === null || ($value === 0.0 && !$keepZero)) {
				continue;
			}
			if ($value < 0) {
				$negative++;
				continue;
			}
			$parts[] = ['label' => $labels[$index] ?? (string) ($index + 1), 'value' => $value, 'index' => $index];
		}
		if ($negative > 0) {
			$frame->warn($negative . ' negative value(s) cannot be shown as a share of a whole and were left out.');
		}
		return $parts;
	}

	/**
	 * Shares 100 among values as whole percentages that add up to 100.
	 *
	 * Rounding each share on its own lets the total come to 99 or 101. The
	 * largest-remainder method rounds every share down and gives the points
	 * left over to the shares that lost the most.
	 *
	 * @param list<float> $values values that are not negative
	 * @param bool $exact whether the percentages must add up to 100
	 * @return list<int> the percentage of each value
	 */
	protected static function percentages(array $values, bool $exact): array
	{
		$total = array_sum($values);
		if ($total <= 0) {
			return array_fill(0, count($values), 0);
		}
		if (!$exact) {
			return array_map(static fn (float $value): int => (int) round($value / $total * 100), $values);
		}
		$shares = array_map(static fn (float $value): float => $value / $total * 100, $values);
		$floors = array_map(static fn (float $share): int => (int) floor($share + 1.0e-9), $shares);
		$left = 100 - array_sum($floors);
		$order = array_keys($shares);
		usort($order, static fn (int $a, int $b): int => ($shares[$b] - $floors[$b]) <=> ($shares[$a] - $floors[$a]) ?: $a <=> $b);
		for ($i = 0; $i < $left && $i < count($order); $i++) {
			$floors[$order[$i]]++;
		}
		return $floors;
	}
}
