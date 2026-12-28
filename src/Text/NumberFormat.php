<?php

/**
 * NumberFormat class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Text;

use Belisoful\Charts\Exception\InvalidDataException;

/**
 * NumberFormat class.
 *
 * How the numbers on an axis, in a data label and in a tooltip are written.
 * It is a description, not a callback, so it can come from a specification
 * that is not trusted: every part of it is a number, a flag or a separator
 * from a short fixed list, and the prefix and suffix are cleaned text.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class NumberFormat
{
	/** The grouping separators accepted. */
	public const array THOUSANDS = ['', ',', '.', ' ', "'", '_', "\u{00A0}", "\u{202F}"];

	/** The decimal separators accepted. */
	public const array DECIMALS = ['.', ','];

	/** The longest prefix or suffix, in characters. */
	public const int MAX_AFFIX = 16;

	/** @var string the text written before the number */
	public readonly string $prefix;

	/** @var string the text written after the number */
	public readonly string $suffix;

	/**
	 * @param null|int $decimals the digits after the decimal separator, 0 to 10; null lets each use choose
	 * @param string $thousands the grouping separator, one of {@see THOUSANDS}
	 * @param string $decimalPoint the decimal separator, one of {@see DECIMALS}
	 * @param string $prefix text written before the number, such as a currency sign; one trailing space is kept
	 * @param string $suffix text written after the number, such as a unit; one leading space is kept
	 * @param bool $compact whether thousands, millions, billions and trillions are written as K, M, B and T
	 * @throws InvalidDataException if a part is out of range or not on its list
	 */
	public function __construct(
		public readonly ?int $decimals = null,
		public readonly string $thousands = ',',
		public readonly string $decimalPoint = '.',
		string $prefix = '',
		string $suffix = '',
		public readonly bool $compact = false,
	) {
		if ($decimals !== null && ($decimals < 0 || $decimals > 10)) {
			throw new InvalidDataException('The decimals of a number format must be from 0 to 10.');
		}
		if (!in_array($thousands, self::THOUSANDS, true) || !in_array($decimalPoint, self::DECIMALS, true)) {
			throw new InvalidDataException('A number format separator is not one of those accepted.');
		}
		if ($thousands === $decimalPoint) {
			throw new InvalidDataException('The grouping and decimal separators of a number format must differ.');
		}
		// Cleaning trims; the one space that sets an affix off from the number is kept.
		$before = Text::clean($prefix);
		$after = Text::clean($suffix);
		if (Text::length($before) > self::MAX_AFFIX || Text::length($after) > self::MAX_AFFIX) {
			throw new InvalidDataException('A number format prefix or suffix is at most ' . self::MAX_AFFIX . ' characters.');
		}
		$this->prefix = $before . ($before !== '' && str_ends_with($prefix, ' ') ? ' ' : '');
		$this->suffix = ($after !== '' && str_starts_with($suffix, ' ') ? ' ' : '') . $after;
	}

	/**
	 * Writes a number.
	 * @param float $value the number; one that is not finite is written as an em dash
	 * @param null|int $autoDecimals the digits to show when the format does not fix them; null shows up to four significant decimals
	 * @return string the number as text
	 */
	public function format(float $value, ?int $autoDecimals = null): string
	{
		if (!is_finite($value)) {
			return "\u{2014}";
		}
		$unit = '';
		$magnitude = abs($value);
		if ($this->compact && $magnitude >= 1000 && $magnitude < 1.0e15) {
			foreach ([[1.0e12, 'T'], [1.0e9, 'B'], [1.0e6, 'M'], [1.0e3, 'K']] as [$size, $letter]) {
				if ($magnitude >= $size) {
					$value /= $size;
					$unit = $letter;
					$autoDecimals = null;
					break;
				}
			}
			$magnitude = abs($value);
		}
		if ($magnitude >= 1.0e15 || ($magnitude > 0 && $magnitude < 1.0e-6 && $this->decimals === null)) {
			$body = self::scientific($value, $this->decimalPoint);
		} else {
			$decimals = $this->decimals ?? $autoDecimals;
			if ($decimals === null) {
				$body = number_format($value, $magnitude >= 100 || $unit !== '' ? 1 : 4, $this->decimalPoint, $this->thousands);
				if (str_contains($body, $this->decimalPoint)) {
					$body = rtrim(rtrim($body, '0'), $this->decimalPoint);
				}
			} else {
				$body = number_format($value, max(0, min(10, $decimals)), $this->decimalPoint, $this->thousands);
			}
			if (ltrim($body, '-0' . $this->decimalPoint . $this->thousands) === '') {
				$body = ltrim($body, '-');
			}
		}
		return $this->prefix . $body . $unit . $this->suffix;
	}

	/**
	 * @return array<string, mixed> this format as the specification describes one
	 */
	public function toArray(): array
	{
		return array_filter([
			'decimals' => $this->decimals,
			'thousands' => $this->thousands === ',' ? null : $this->thousands,
			'decimal' => $this->decimalPoint === '.' ? null : $this->decimalPoint,
			'prefix' => $this->prefix === '' ? null : $this->prefix,
			'suffix' => $this->suffix === '' ? null : $this->suffix,
			'compact' => $this->compact ?: null,
		], static fn (mixed $value): bool => $value !== null);
	}

	/**
	 * @param float $value a finite number
	 * @param string $decimalPoint the decimal separator
	 * @return string the number as a mantissa and a power of ten, such as `1.5e20`
	 */
	private static function scientific(float $value, string $decimalPoint): string
	{
		[$mantissa, $exponent] = explode('e', sprintf('%.3e', $value));
		$mantissa = rtrim(rtrim($mantissa, '0'), '.');
		return str_replace('.', $decimalPoint, $mantissa) . 'e' . (int) $exponent;
	}
}
