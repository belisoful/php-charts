<?php

/**
 * LogScale class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Scale;

use Belisoful\Charts\Text\NumberFormat;

/**
 * LogScale class.
 *
 * An axis on which equal distances are equal ratios, in base ten. It has no
 * zero and no negative side: {@see accepts()} refuses such a value, and the
 * chart leaves it out and says so, where placing it at the edge of the axis
 * would draw a value that is not in the data.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class LogScale implements Scale
{
	/** @var float the base-ten logarithm of the start of the axis */
	private float $logMin;

	/** @var float the base-ten logarithm of the end of the axis */
	private float $logMax;

	/** @var list<float> the tick values */
	private array $values = [];

	/**
	 * @param float $lo the least value to show; a value that is not positive is taken as 1
	 * @param float $hi the greatest value to show
	 * @param int $maxTicks the most ticks allowed
	 * @param bool $niceMin whether the start of the axis may move out to a power of ten
	 * @param bool $niceMax whether the end of the axis may move out to a power of ten
	 * @param NumberFormat $format how tick labels are written
	 * @param null|\Closure(float): string $formatter a callback that writes tick labels instead
	 */
	public function __construct(
		float $lo,
		float $hi,
		int $maxTicks,
		bool $niceMin = true,
		bool $niceMax = true,
		private NumberFormat $format = new NumberFormat(),
		private ?\Closure $formatter = null,
	) {
		$lo = $lo > 0 ? $lo : 1.0;
		$hi = $hi > 0 ? $hi : $lo;
		if ($lo > $hi) {
			[$lo, $hi] = [$hi, $lo];
		}
		$this->logMin = $niceMin ? floor(log10($lo) + 1.0e-12) : log10($lo);
		$this->logMax = $niceMax ? ceil(log10($hi) - 1.0e-12) : log10($hi);
		if ($this->logMax - $this->logMin < 1.0e-9) {
			$this->logMin = floor($this->logMin + 1.0e-12);
			$this->logMax = $this->logMin + 1;
		}
		$first = (int) ceil($this->logMin - 1.0e-9);
		$last = (int) floor($this->logMax + 1.0e-9);
		$decades = $last - $first;
		$every = max(1, (int) ceil(($decades + 1) / max(2, $maxTicks)));
		$multiples = $decades <= 2 && ($decades + 2) * 3 <= $maxTicks ? [1, 2, 5] : [1];
		for ($exponent = $first - (count($multiples) > 1 ? 1 : 0); $exponent <= $last; $exponent += $every) {
			foreach ($multiples as $multiple) {
				$log = $exponent + log10($multiple);
				if ($log >= $this->logMin - 1.0e-9 && $log <= $this->logMax + 1.0e-9 && count($this->values) < $maxTicks) {
					$this->values[] = $multiple * 10.0 ** $exponent;
				}
			}
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function position(float $value): float
	{
		if ($value <= 0) {
			return -1.0;
		}
		return (log10($value) - $this->logMin) / ($this->logMax - $this->logMin);
	}

	/**
	 * {@inheritDoc}
	 */
	public function accepts(float $value): bool
	{
		return is_finite($value) && $value > 0;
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
		return 10.0 ** $this->logMin;
	}

	/**
	 * {@inheritDoc}
	 */
	public function max(): float
	{
		return 10.0 ** $this->logMax;
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(float $value): string
	{
		if ($this->formatter !== null) {
			return (string) ($this->formatter)($value);
		}
		$magnitude = abs($value);
		return $this->format->format($value, $magnitude >= 1 || $magnitude === 0.0 ? 0 : (int) min(10, ceil(-log10($magnitude) - 1.0e-9)));
	}
}
