<?php

/**
 * Number class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Data;

use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\Limits;

/**
 * Number class.
 *
 * Turns what a caller supplied as a number into a float the rest of the
 * library can do arithmetic on without checking again: finite, and no larger
 * in magnitude than {@see Limits::$maxAbsValue}, so differences, sums and
 * squares of chart data stay finite too.
 *
 * Only a number is read as a number. A string must be a plain decimal,
 * optionally with an exponent: no hexadecimal, no surrounding space, no
 * trailing text, nothing PHP's loose conversion would otherwise let through.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Number
{
	/** A decimal number with an optional fraction and exponent. */
	private const string DECIMAL = '/^[+-]?(?:\d{1,60}(?:\.\d{0,60})?|\.\d{1,60})(?:[eE][+-]?\d{1,4})?$/D';

	/** An ISO 8601 calendar date with an optional time and UTC offset. */
	private const string ISO_DATE = '/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2})(?::(\d{2})(?:\.\d{1,9})?)?(Z|[+-]\d{2}:?\d{2})?)?$/D';

	/**
	 * Reads a data value, where nothing stands for a gap.
	 * @param mixed $value an int, a float, a decimal string, or null, '' or NAN for a missing value
	 * @param Limits $limits the limits whose `maxAbsValue` the number must respect
	 * @throws InvalidDataException if the value is not a number
	 * @throws LimitExceededException if the number is infinite or too large
	 * @return null|float the number, or null for a missing value
	 */
	public static function orNull(mixed $value, Limits $limits): ?float
	{
		if ($value === null || $value === '') {
			return null;
		}
		if (is_float($value) && is_nan($value)) {
			return null;
		}
		return self::of($value, $limits);
	}

	/**
	 * Reads a number.
	 * @param mixed $value an int, a float or a decimal string
	 * @param Limits $limits the limits whose `maxAbsValue` the number must respect
	 * @throws InvalidDataException if the value is not a number
	 * @throws LimitExceededException if the number is infinite or too large
	 * @return float the number
	 */
	public static function of(mixed $value, Limits $limits): float
	{
		if (is_int($value)) {
			$number = (float) $value;
		} elseif (is_float($value)) {
			if (is_nan($value)) {
				throw new InvalidDataException('A number is required; NAN was given.');
			}
			$number = $value;
		} elseif (is_string($value) && strlen($value) <= 130 && preg_match(self::DECIMAL, $value) === 1) {
			$number = (float) $value;
		} else {
			throw new InvalidDataException('A number is required; ' . get_debug_type($value) . ' was given.');
		}
		if (!is_finite($number) || abs($number) > $limits->maxAbsValue) {
			throw new LimitExceededException('maxAbsValue', $limits->maxAbsValue);
		}
		return $number === 0.0 ? 0.0 : $number;
	}

	/**
	 * Reads a position on an axis that may be a moment in time.
	 * @param mixed $value a number, a {@see \DateTimeInterface}, an ISO 8601 date or date-time string, or nothing for a gap
	 * @param Limits $limits the limits in force
	 * @throws InvalidDataException if the value is none of those
	 * @return null|float the number, the moment as seconds since the Unix epoch, or null
	 */
	public static function positionOrNull(mixed $value, Limits $limits): ?float
	{
		if ($value instanceof \DateTimeInterface) {
			return (float) $value->format('U.u');
		}
		if (is_string($value) && strlen($value) <= 40 && preg_match(self::ISO_DATE, $value, $m) === 1) {
			return self::isoToTimestamp($m);
		}
		return self::orNull($value, $limits);
	}

	/**
	 * Reads a whole number within a range.
	 * @param mixed $value an int, a float with no fraction, or a string of digits
	 * @param int $min the least value allowed
	 * @param int $max the greatest value allowed
	 * @param string $what what the number is, for the message
	 * @throws InvalidDataException if the value is not a whole number in the range
	 * @return int the number
	 */
	public static function int(mixed $value, int $min, int $max, string $what): int
	{
		if (is_string($value) && preg_match('/^-?\d{1,18}$/D', $value) === 1) {
			$value = (int) $value;
		} elseif (is_float($value) && is_finite($value) && floor($value) === $value && abs($value) < 1.0e15) {
			$value = (int) $value;
		}
		if (!is_int($value) || $value < $min || $value > $max) {
			throw new InvalidDataException("{$what} must be a whole number from {$min} to {$max}.");
		}
		return $value;
	}

	/**
	 * Reads a number within a range.
	 * @param mixed $value an int, a float or a decimal string
	 * @param float $min the least value allowed
	 * @param float $max the greatest value allowed
	 * @param string $what what the number is, for the message
	 * @throws InvalidDataException if the value is not a number in the range
	 * @return float the number
	 */
	public static function range(mixed $value, float $min, float $max, string $what): float
	{
		if (is_string($value) && (strlen($value) > 130 || preg_match(self::DECIMAL, $value) !== 1)) {
			$value = null;
		}
		if ((!is_int($value) && !is_float($value) && !is_string($value)) || !is_finite((float) $value) || (float) $value < $min || (float) $value > $max) {
			throw new InvalidDataException("{$what} must be a number from {$min} to {$max}.");
		}
		return (float) $value;
	}

	/**
	 * @param array<int, string> $m the groups of {@see ISO_DATE}
	 * @throws InvalidDataException if the fields do not name a real moment
	 * @return float seconds since the Unix epoch
	 */
	private static function isoToTimestamp(array $m): float
	{
		[$year, $month, $day] = [(int) $m[1], (int) $m[2], (int) $m[3]];
		[$hour, $minute, $second] = [(int) ($m[4] ?? 0), (int) ($m[5] ?? 0), (int) ($m[6] ?? 0)];
		if (!checkdate($month, $day, $year) || $hour > 23 || $minute > 59 || $second > 59) {
			throw new InvalidDataException('A date is not a real calendar date.');
		}
		$offset = 0;
		$zone = $m[7] ?? '';
		if ($zone !== '' && $zone !== 'Z') {
			$digits = str_replace(':', '', substr($zone, 1));
			[$zh, $zm] = [(int) substr($digits, 0, 2), (int) substr($digits, 2, 2)];
			if ($zh > 14 || $zm > 59) {
				throw new InvalidDataException('A date has an impossible UTC offset.');
			}
			$offset = ($zh * 3600 + $zm * 60) * ($zone[0] === '-' ? -1 : 1);
		}
		return (float) (gmmktime($hour, $minute, $second, $month, $day, $year) - $offset);
	}
}
