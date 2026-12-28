<?php

/**
 * Annotation class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts;

use Belisoful\Charts\Data\Number;
use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Style\Color;
use Belisoful\Charts\Text\Text;

/**
 * Annotation class.
 *
 * A reference mark on a chart with axes: a line at a value (a target, a
 * threshold, an event) or a band between two values (a normal range, a
 * period). On a gauge, bands on the y axis colour stretches of the dial.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Annotation
{
	/** A line at one value. */
	public const string LINE = 'line';
	/** A band between two values. */
	public const string BAND = 'band';

	/**
	 * @param string $kind {@see LINE} or {@see BAND}
	 * @param string $axis the axis the values are on: 'x' or 'y'
	 * @param float $from the value of a line, or where a band starts
	 * @param float $to where a band ends; the same as $from for a line
	 * @param string $label cleaned text drawn beside the mark
	 * @param null|Color $color the colour of the mark, or null for the theme's
	 */
	private function __construct(
		public readonly string $kind,
		public readonly string $axis,
		public readonly float $from,
		public readonly float $to,
		public readonly string $label,
		public readonly ?Color $color,
	) {
	}

	/**
	 * @param string $axis 'x' or 'y'
	 * @param mixed $value the value the line is drawn at; on a category axis, the position of the category from 0; on a time axis, a moment
	 * @param string $label text drawn beside the line
	 * @param null|Color|string $color the colour of the line, or null for the theme's
	 * @param null|Limits $limits the limits the value and label must respect
	 * @throws InvalidDataException if the axis, the value or the colour is not acceptable
	 * @return self the annotation
	 */
	public static function line(string $axis, mixed $value, string $label = '', Color|string|null $color = null, ?Limits $limits = null): self
	{
		$limits ??= new Limits();
		$at = self::value($value, $limits);
		return new self(self::LINE, self::axis($axis), $at, $at, Text::clean($label, $limits), self::color($color));
	}

	/**
	 * @param string $axis 'x' or 'y'
	 * @param mixed $from the value the band starts at
	 * @param mixed $to the value the band ends at
	 * @param string $label text drawn in the band
	 * @param null|Color|string $color the colour of the band, or null for the theme's
	 * @param null|Limits $limits the limits the values and label must respect
	 * @throws InvalidDataException if the axis, a value or the colour is not acceptable
	 * @return self the annotation
	 */
	public static function band(string $axis, mixed $from, mixed $to, string $label = '', Color|string|null $color = null, ?Limits $limits = null): self
	{
		$limits ??= new Limits();
		[$a, $b] = [self::value($from, $limits), self::value($to, $limits)];
		return new self(self::BAND, self::axis($axis), min($a, $b), max($a, $b), Text::clean($label, $limits), self::color($color));
	}

	/**
	 * @return array<string, mixed> this annotation as the specification describes one
	 */
	public function toArray(): array
	{
		$spec = ['type' => $this->kind, 'axis' => $this->axis];
		$spec += $this->kind === self::LINE ? ['value' => $this->from] : ['from' => $this->from, 'to' => $this->to];
		if ($this->label !== '') {
			$spec['label'] = $this->label;
		}
		if ($this->color !== null) {
			$spec['color'] = (string) $this->color;
		}
		return $spec;
	}

	/**
	 * @param string $axis the axis as given
	 * @throws InvalidDataException if it is not 'x' or 'y'
	 * @return string 'x' or 'y'
	 */
	private static function axis(string $axis): string
	{
		if ($axis !== 'x' && $axis !== 'y') {
			throw new InvalidDataException("An annotation is on the 'x' or the 'y' axis.");
		}
		return $axis;
	}

	/**
	 * @param mixed $value a number or a moment
	 * @param Limits $limits the limits in force
	 * @throws InvalidDataException if the value is missing or not a number
	 * @return float the value
	 */
	private static function value(mixed $value, Limits $limits): float
	{
		return Number::positionOrNull($value, $limits) ?? throw new InvalidDataException('An annotation needs a value.');
	}

	/**
	 * @param null|Color|string $color a colour, colour text, or null
	 * @return null|Color the colour
	 */
	private static function color(Color|string|null $color): ?Color
	{
		return is_string($color) ? Color::parse($color) : $color;
	}
}
