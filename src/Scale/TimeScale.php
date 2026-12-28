<?php

/**
 * TimeScale class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Scale;

/**
 * TimeScale class.
 *
 * An axis of moments, given as seconds since the Unix epoch. Values are placed
 * by their true distance in time, so unevenly spaced observations are drawn
 * unevenly spaced; spreading them out as equal categories is a common way a
 * chart invents a steady trend. Ticks fall on calendar boundaries (the start
 * of a year, a month, a day, an hour) in the scale's time zone.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class TimeScale implements Scale
{
	/** The first moment the scale handles: the start of the year 1. */
	public const float EARLIEST = -62135596800.0;

	/** The last moment the scale handles: the end of the year 9999. */
	public const float LATEST = 253402300799.0;

	/** The tick intervals tried, smallest first: seconds, a unit, a count of that unit, and a label format. */
	private const array INTERVALS = [
		[1, 'second', 1, 'H:i:s'], [5, 'second', 5, 'H:i:s'], [15, 'second', 15, 'H:i:s'], [30, 'second', 30, 'H:i:s'],
		[60, 'minute', 1, 'H:i'], [300, 'minute', 5, 'H:i'], [900, 'minute', 15, 'H:i'], [1800, 'minute', 30, 'H:i'],
		[3600, 'hour', 1, 'H:i'], [10800, 'hour', 3, 'H:i'], [21600, 'hour', 6, 'M j H:i'], [43200, 'hour', 12, 'M j H:i'],
		[86400, 'day', 1, 'M j'], [172800, 'day', 2, 'M j'], [604800, 'day', 7, 'M j'], [1209600, 'day', 14, 'M j'],
		[2629800, 'month', 1, 'M Y'], [7889400, 'month', 3, 'M Y'], [15778800, 'month', 6, 'M Y'],
		[31557600, 'year', 1, 'Y'], [63115200, 'year', 2, 'Y'], [157788000, 'year', 5, 'Y'],
		[315576000, 'year', 10, 'Y'], [631152000, 'year', 20, 'Y'], [1577880000, 'year', 50, 'Y'],
		[3155760000, 'year', 100, 'Y'], [6311520000, 'year', 200, 'Y'], [15778800000, 'year', 500, 'Y'],
		[31557600000, 'year', 1000, 'Y'], [63115200000, 'year', 2000, 'Y'], [157788000000, 'year', 5000, 'Y'],
	];

	/** @var float the moment at the start of the axis */
	private float $min;

	/** @var float the moment at the end of the axis */
	private float $max;

	/** @var list<float> the tick moments */
	private array $values = [];

	/** @var string the date format of the tick labels */
	private string $pattern;

	/**
	 * @param float $lo the earliest moment to show
	 * @param float $hi the latest moment to show
	 * @param int $target about how many ticks to aim for
	 * @param int $maxTicks the most ticks allowed
	 * @param \DateTimeZone $zone the time zone ticks and labels are in
	 * @param null|string $pattern a {@see \DateTimeInterface::format()} pattern for the labels; null chooses by interval
	 * @param null|\Closure(float): string $formatter a callback that writes tick labels instead
	 */
	public function __construct(
		float $lo,
		float $hi,
		int $target,
		int $maxTicks,
		private \DateTimeZone $zone = new \DateTimeZone('UTC'),
		?string $pattern = null,
		private ?\Closure $formatter = null,
	) {
		$lo = max(self::EARLIEST, min(self::LATEST, $lo));
		$hi = max(self::EARLIEST, min(self::LATEST, $hi));
		if ($lo > $hi) {
			[$lo, $hi] = [$hi, $lo];
		}
		if ($hi - $lo < 1.0) {
			$lo = max(self::EARLIEST, $lo - 43200);
			$hi = min(self::LATEST, $hi + 43200);
		}
		$this->min = $lo;
		$this->max = $hi;
		$target = max(2, min($target, $maxTicks));
		$chosen = self::INTERVALS[count(self::INTERVALS) - 1];
		foreach (self::INTERVALS as $interval) {
			if (($hi - $lo) / $interval[0] <= $target) {
				$chosen = $interval;
				break;
			}
		}
		[, $unit, $step, $auto] = $chosen;
		$this->pattern = $pattern ?? $auto;
		$moment = $this->floor($lo, $unit, $step);
		for ($i = 0; $i < $maxTicks + 2 && count($this->values) < $maxTicks; $i++) {
			$stamp = (float) $moment->getTimestamp();
			if ($stamp > $hi) {
				break;
			}
			if ($stamp >= $lo) {
				$this->values[] = $stamp;
			}
			$next = $unit === 'year' ? self::addYears($moment, $step) : $moment->modify("+{$step} {$unit}");
			if ($next === null || $next <= $moment) {
				break;
			}
			$moment = $next;
		}
	}

	/**
	 * Tells whether text is acceptable as a label pattern: date format letters
	 * and plain separators only, and short.
	 * @param string $pattern the pattern
	 * @return bool whether it may be used
	 */
	public static function isPattern(string $pattern): bool
	{
		return preg_match('/^[A-Za-z :\/.,\-]{1,32}$/D', $pattern) === 1;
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
		return is_finite($value) && $value >= self::EARLIEST && $value <= self::LATEST;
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
		if (!$this->accepts($value)) {
			return '';
		}
		return self::moment($value, $this->zone)->format($this->pattern);
	}

	/**
	 * @param float $stamp seconds since the Unix epoch, within the scale's range
	 * @param \DateTimeZone $zone the time zone to express it in
	 * @return \DateTimeImmutable the moment
	 */
	private static function moment(float $stamp, \DateTimeZone $zone): \DateTimeImmutable
	{
		return (new \DateTimeImmutable('@' . (int) floor($stamp)))->setTimezone($zone);
	}

	/**
	 * @param float $stamp a moment within the scale's range
	 * @param string $unit the calendar unit of the tick interval
	 * @param int $step the count of that unit between ticks
	 * @return \DateTimeImmutable the tick boundary at or before the moment
	 */
	private function floor(float $stamp, string $unit, int $step): \DateTimeImmutable
	{
		$moment = self::moment($stamp, $this->zone);
		[$year, $month, $day, $hour, $minute, $second] = array_map(intval(...), explode(' ', $moment->format('Y n j G i s')));
		switch ($unit) {
			case 'year':
				return $moment->setDate(max(1, $year - $year % $step), 1, 1)->setTime(0, 0);
			case 'month':
				return $moment->setDate($year, $month - ($month - 1) % $step, 1)->setTime(0, 0);
			case 'day':
				return $moment->setTime(0, 0);
			case 'hour':
				return $moment->setTime($hour - $hour % $step, 0);
			case 'minute':
				return $moment->setTime($hour, $minute - $minute % $step);
			default:
				return $moment->setTime($hour, $minute, $second - $second % $step);
		}
	}

	/**
	 * @param \DateTimeImmutable $moment the first of January of some year
	 * @param int $years how many years to add
	 * @return null|\DateTimeImmutable the first of January that many years on, or null past the year 9999
	 */
	private static function addYears(\DateTimeImmutable $moment, int $years): ?\DateTimeImmutable
	{
		$year = (int) $moment->format('Y') + $years;
		return $year > 9999 ? null : $moment->setDate($year, 1, 1);
	}
}
