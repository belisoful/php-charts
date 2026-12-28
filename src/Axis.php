<?php

/**
 * Axis class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts;

use Belisoful\Charts\Data\Number;
use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Scale\TimeScale;
use Belisoful\Charts\Text\NumberFormat;
use Belisoful\Charts\Text\Text;

/**
 * Axis class.
 *
 * The settings of one axis of a chart: its title, its scale, its range and how
 * its labels are written. A chart has an x axis, a y axis and a secondary y
 * axis; each exists from the start and is changed in place.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Axis
{
	/** @var string the cleaned title */
	private string $title = '';

	/** @var ScaleType how values map to positions */
	private ScaleType $scale = ScaleType::Auto;

	/** @var null|float the value the axis starts at, or null to fit the data */
	private ?float $min = null;

	/** @var null|float the value the axis ends at, or null to fit the data */
	private ?float $max = null;

	/** @var bool whether the axis line, ticks and labels are drawn */
	private bool $visible = true;

	/** @var null|bool whether grid lines are drawn from the ticks; null lets the chart decide */
	private ?bool $grid = null;

	/** @var null|int about how many ticks to aim for; null fits the space */
	private ?int $tickCount = null;

	/** @var NumberFormat how numeric labels are written */
	private NumberFormat $format;

	/** @var null|string the date pattern of a time axis's labels; null chooses by interval */
	private ?string $timeFormat = null;

	/** @var string the time zone of a time axis */
	private string $timeZone = 'UTC';

	/** @var null|\Closure(float): string a callback that writes labels */
	private ?\Closure $formatter = null;

	/**
	 * @param Limits $limits the limits text and values must respect
	 */
	public function __construct(private Limits $limits = new Limits())
	{
		$this->format = new NumberFormat();
	}

	/**
	 * @return string the title
	 */
	public function getTitle(): string
	{
		return $this->title;
	}

	/**
	 * @param string $title the title drawn along the axis
	 * @return $this
	 */
	public function setTitle(string $title): static
	{
		$this->title = Text::clean($title, $this->limits);
		return $this;
	}

	/**
	 * @return ScaleType how values map to positions
	 */
	public function getScale(): ScaleType
	{
		return $this->scale;
	}

	/**
	 * @param ScaleType $scale how values map to positions
	 * @return $this
	 */
	public function setScale(ScaleType $scale): static
	{
		$this->scale = $scale;
		return $this;
	}

	/**
	 * @return null|float the value the axis starts at, or null when it fits the data
	 */
	public function getMin(): ?float
	{
		return $this->min;
	}

	/**
	 * @return null|float the value the axis ends at, or null when it fits the data
	 */
	public function getMax(): ?float
	{
		return $this->max;
	}

	/**
	 * Fixes one or both ends of the axis.
	 * @param mixed $min the value the axis starts at: a number, a moment on a time axis, or null to fit the data
	 * @param mixed $max the value the axis ends at, or null to fit the data
	 * @throws InvalidDataException if a value is not a number, or the start is not below the end
	 * @return $this
	 */
	public function setRange(mixed $min, mixed $max): static
	{
		$min = Number::positionOrNull($min, $this->limits);
		$max = Number::positionOrNull($max, $this->limits);
		if ($min !== null && $max !== null && $min >= $max) {
			throw new InvalidDataException('An axis must start below where it ends.');
		}
		$this->min = $min;
		$this->max = $max;
		return $this;
	}

	/**
	 * @return bool whether the axis line, ticks and labels are drawn
	 */
	public function getVisible(): bool
	{
		return $this->visible;
	}

	/**
	 * @param bool $visible whether the axis line, ticks and labels are drawn
	 * @return $this
	 */
	public function setVisible(bool $visible): static
	{
		$this->visible = $visible;
		return $this;
	}

	/**
	 * @return null|bool whether grid lines are drawn, or null when the chart decides
	 */
	public function getGrid(): ?bool
	{
		return $this->grid;
	}

	/**
	 * @param null|bool $grid whether grid lines are drawn from the ticks; null lets the chart decide
	 * @return $this
	 */
	public function setGrid(?bool $grid): static
	{
		$this->grid = $grid;
		return $this;
	}

	/**
	 * @return null|int about how many ticks are aimed for, or null to fit the space
	 */
	public function getTickCount(): ?int
	{
		return $this->tickCount;
	}

	/**
	 * @param null|int $count about how many ticks to aim for, from 2 up to the tick limit; null fits the space
	 * @throws InvalidDataException if the count is out of range
	 * @return $this
	 */
	public function setTickCount(?int $count): static
	{
		$this->tickCount = $count === null ? null : Number::int($count, 2, $this->limits->maxTicks, 'A tick count');
		return $this;
	}

	/**
	 * @return NumberFormat how numeric labels are written
	 */
	public function getFormat(): NumberFormat
	{
		return $this->format;
	}

	/**
	 * @param NumberFormat $format how numeric labels are written
	 * @return $this
	 */
	public function setFormat(NumberFormat $format): static
	{
		$this->format = $format;
		return $this;
	}

	/**
	 * @return null|string the date pattern of a time axis's labels, or null when chosen by interval
	 */
	public function getTimeFormat(): ?string
	{
		return $this->timeFormat;
	}

	/**
	 * @param null|string $pattern a {@see \DateTimeInterface::format()} pattern of up to 32 letters and plain separators, or null to choose by interval
	 * @throws InvalidDataException if the pattern holds anything else
	 * @return $this
	 */
	public function setTimeFormat(?string $pattern): static
	{
		if ($pattern !== null && !TimeScale::isPattern($pattern)) {
			throw new InvalidDataException('A time format is up to 32 date-format letters, spaces and the separators : / . , -');
		}
		$this->timeFormat = $pattern;
		return $this;
	}

	/**
	 * @return string the time zone of a time axis
	 */
	public function getTimeZone(): string
	{
		return $this->timeZone;
	}

	/**
	 * @param string $zone a time zone identifier such as `Europe/Paris`, or `UTC`
	 * @throws InvalidDataException if the identifier is not a time zone this PHP knows
	 * @return $this
	 */
	public function setTimeZone(string $zone): static
	{
		if (preg_match('/^[A-Za-z][A-Za-z0-9_+\-\/]{0,63}$/D', $zone) !== 1 || !in_array($zone, \DateTimeZone::listIdentifiers(), true)) {
			throw new InvalidDataException('A time zone must be an identifier such as Europe/Paris, or UTC.');
		}
		$this->timeZone = $zone;
		return $this;
	}

	/**
	 * @return null|\Closure(float): string the callback that writes labels, if any
	 */
	public function getFormatter(): ?\Closure
	{
		return $this->formatter;
	}

	/**
	 * Sets a callback that writes this axis's labels.
	 *
	 * Only a closure is accepted, so no string that arrived as data can ever
	 * be taken for the name of a function to call. What the callback returns
	 * is cleaned like any other text. A formatter is code and is not part of
	 * {@see toArray()}.
	 *
	 * @param null|\Closure(float): string $formatter the callback, or null to use the number format
	 * @return $this
	 */
	public function setFormatter(?\Closure $formatter): static
	{
		$this->formatter = $formatter;
		return $this;
	}

	/**
	 * @return array<string, mixed> this axis as the specification describes one
	 */
	public function toArray(): array
	{
		$format = $this->format->toArray();
		return array_filter([
			'title' => $this->title === '' ? null : $this->title,
			'scale' => $this->scale === ScaleType::Auto ? null : $this->scale->value,
			'min' => $this->min,
			'max' => $this->max,
			'visible' => $this->visible ? null : false,
			'grid' => $this->grid,
			'tickCount' => $this->tickCount,
			'format' => $format === [] ? null : $format,
			'timeFormat' => $this->timeFormat,
			'timeZone' => $this->timeZone === 'UTC' ? null : $this->timeZone,
		], static fn (mixed $value): bool => $value !== null);
	}
}
