<?php

/**
 * BandScale class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Scale;

/**
 * BandScale class.
 *
 * An axis of categories: the axis is cut into equal bands, one per category,
 * and a category's index maps to the middle of its band.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class BandScale implements Scale
{
	/** @var int the number of bands, at least one */
	private int $count;

	/**
	 * @param list<string> $labels the category labels, in order
	 * @param int $count the number of bands, when the data has more positions than labels
	 */
	public function __construct(private array $labels, int $count = 0)
	{
		$this->count = max(1, count($labels), $count);
	}

	/**
	 * {@inheritDoc}
	 */
	public function position(float $value): float
	{
		return ($value + 0.5) / $this->count;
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
		for ($i = 0; $i < $this->count; $i++) {
			$ticks[] = [$this->position($i), $this->labels[$i] ?? (string) ($i + 1)];
		}
		return $ticks;
	}

	/**
	 * {@inheritDoc}
	 */
	public function min(): float
	{
		return -0.5;
	}

	/**
	 * {@inheritDoc}
	 */
	public function max(): float
	{
		return $this->count - 0.5;
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(float $value): string
	{
		$index = (int) round(max(-1.0, min((float) $this->count, $value)));
		return $this->labels[$index] ?? (string) ($index + 1);
	}

	/**
	 * @return int the number of bands
	 */
	public function count(): int
	{
		return $this->count;
	}

	/**
	 * @return float the width of one band, as a fraction of the axis
	 */
	public function bandWidth(): float
	{
		return 1.0 / $this->count;
	}
}
