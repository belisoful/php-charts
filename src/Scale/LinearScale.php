<?php

/**
 * LinearScale class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Scale;

use Belisoful\Charts\Text\NumberFormat;

/**
 * LinearScale class.
 *
 * An axis on which equal distances are equal differences. Its ticks fall on
 * round numbers (1, 2 or 5 times a power of ten), are computed by index and
 * not by repeated addition, and are rounded to the precision of the step, so
 * a tick reads `0.3` and never `0.30000000000000004`, and no range, however
 * extreme, can make the tick loop run away.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class LinearScale implements Scale
{
	/** @var float the value at the start of the axis */
	private float $min;

	/** @var float the value at the end of the axis */
	private float $max;

	/** @var list<float> the tick values */
	private array $values = [];

	/** @var int the decimals that tell neighbouring ticks apart */
	private int $decimals = 0;

	/**
	 * @param float $lo the least value to show
	 * @param float $hi the greatest value to show
	 * @param int $target about how many ticks to aim for
	 * @param int $maxTicks the most ticks allowed
	 * @param bool $niceMin whether the start of the axis may move out to a round number
	 * @param bool $niceMax whether the end of the axis may move out to a round number
	 * @param NumberFormat $format how tick labels are written
	 * @param null|\Closure(float): string $formatter a callback that writes tick labels instead
	 */
	public function __construct(
		float $lo,
		float $hi,
		int $target,
		int $maxTicks,
		bool $niceMin = true,
		bool $niceMax = true,
		private NumberFormat $format = new NumberFormat(),
		private ?\Closure $formatter = null,
	) {
		if ($lo > $hi) {
			[$lo, $hi] = [$hi, $lo];
		}
		$magnitude = max(abs($lo), abs($hi));
		$smallest = max($magnitude * 1.0e-9, 1.0e-300);
		if ($hi - $lo < $smallest) {
			// No range, or one too narrow for a float to divide into ticks.
			$pad = $magnitude > 0 ? max($magnitude * 0.5, $smallest) : 1.0;
			$lo -= $lo === 0.0 && $hi === 0.0 ? 0.0 : $pad;
			$hi += $pad;
			$niceMin = $niceMax = true;
		}
		$target = max(2, min($target, $maxTicks));
		$step = self::niceStep(($hi - $lo) / $target);
		$min = $first = $lo;
		$max = $hi;
		$count = 0;
		for ($attempt = 0; $attempt < 64; $attempt++) {
			$min = $niceMin ? floor($lo / $step) * $step : $lo;
			$max = $niceMax ? ceil($hi / $step) * $step : $hi;
			$first = ceil($min / $step - 1.0e-9) * $step;
			$count = (int) floor(($max - $first) / $step + 1.0e-9) + 1;
			if ($count <= $maxTicks) {
				break;
			}
			$step = self::niceStep($step * 1.5);
		}
		$this->min = $min;
		$this->max = $max;
		$this->decimals = (int) max(0, min(15, -floor(log10($step) + 1.0e-9)));
		$count = max(0, min($count, $maxTicks));
		for ($i = 0; $i < $count; $i++) {
			$value = $first + $i * $step;
			$value = $this->decimals < 15 && abs($value) < 1.0e15 ? round($value, $this->decimals) : $value;
			if ($value >= $min - $step * 1.0e-6 && $value <= $max + $step * 1.0e-6) {
				$this->values[] = $value === 0.0 ? 0.0 : $value;
			}
		}
	}

	/**
	 * Rounds a step up to 1, 2 or 5 times a power of ten.
	 * @param float $rough a positive step
	 * @return float the round step at or near it
	 */
	public static function niceStep(float $rough): float
	{
		if (!is_finite($rough) || $rough <= 0) {
			return 1.0;
		}
		$power = 10.0 ** floor(log10($rough));
		if ($power <= 0.0 || !is_finite($power)) {
			// Too small or too large for a power of ten to be told from zero or infinity.
			return $rough;
		}
		$fraction = $rough / $power;
		return match (true) {
			$fraction <= 1.0 => 1.0,
			$fraction <= 2.0 => 2.0,
			$fraction <= 5.0 => 5.0,
			default => 10.0,
		} * $power;
	}

	/**
	 * {@inheritDoc}
	 */
	public function position(float $value): float
	{
		return ($value - $this->min) / ($this->max - $this->min);
	}

	/**
	 * {@inheritDoc}
	 */
	public function accepts(float $value): bool
	{
		return is_finite($value);
	}

	/**
	 * {@inheritDoc}
	 */
	public function ticks(): array
	{
		$ticks = [];
		foreach ($this->values as $value) {
			$ticks[] = [$this->position($value), $this->label($value)];
		}
		return $ticks;
	}

	/**
	 * {@inheritDoc}
	 */
	public function min(): float
	{
		return $this->min;
	}

	/**
	 * {@inheritDoc}
	 */
	public function max(): float
	{
		return $this->max;
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(float $value): string
	{
		if ($this->formatter !== null) {
			return (string) ($this->formatter)($value);
		}
		return $this->format->format($value, $this->decimals);
	}

	/**
	 * @return list<float> the tick values
	 */
	public function values(): array
	{
		return $this->values;
	}
}
