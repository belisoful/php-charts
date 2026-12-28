<?php

/**
 * Series class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts;

use Belisoful\Charts\Data\Number;
use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\Style\Color;
use Belisoful\Charts\Text\Text;

/**
 * Series class.
 *
 * One named set of data in a chart. A series is built by the constructor that
 * matches the shape of its data, and every value is read and checked as it is
 * taken in, so a series that exists holds only finite numbers and gaps:
 *
 * - {@see of()}: one value per category;
 * - {@see xy()}: points with an x and a y, where x may be a moment in time;
 * - {@see bubble()}: points with an x, a y and a size;
 * - {@see ohlc()}: an open, high, low and close per category;
 * - {@see box()}: a minimum, first quartile, median, third quartile and
 *   maximum per category, or {@see boxFromSamples()} to compute them.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Series
{
	/** One value per category. */
	public const string Y = 'y';
	/** An x and a y per point. */
	public const string XY = 'xy';
	/** An x, a y and a size per point. */
	public const string XYZ = 'xyz';
	/** An open, high, low and close per category. */
	public const string OHLC = 'ohlc';
	/** A five-number summary per category. */
	public const string BOX = 'box';

	/** How many numbers a point of each kind holds. */
	private const array ARITY = [self::Y => 1, self::XY => 2, self::XYZ => 3, self::OHLC => 4, self::BOX => 5];

	/** The keys a point of each kind may be given by, in the order of its numbers. */
	private const array KEYS = [
		self::Y => ['y'],
		self::XY => ['x', 'y'],
		self::XYZ => ['x', 'y', 'z'],
		self::OHLC => ['open', 'high', 'low', 'close'],
		self::BOX => ['min', 'q1', 'median', 'q3', 'max'],
	];

	/** @var string the cleaned name */
	private string $name;

	/** @var list<null|list<float>> the points; null is a gap */
	private array $points = [];

	/** @var array<int, list<float>> for a box series, the outliers of each box by position */
	private array $outliers = [];

	/** @var null|ChartType the type this series is drawn as, when it differs from the chart's */
	private ?ChartType $type = null;

	/** @var null|Color the colour, or null to take the palette's */
	private ?Color $color = null;

	/** @var bool whether the series is measured on the secondary value axis */
	private bool $secondary = false;

	/** @var null|bool whether the line is smoothed; null takes the chart's setting */
	private ?bool $smooth = null;

	/** @var null|bool whether the line is stepped; null takes the chart's setting */
	private ?bool $step = null;

	/** @var null|bool whether points are marked; null takes the chart's setting */
	private ?bool $markers = null;

	/** @var null|float the line width; null takes the chart's setting */
	private ?float $lineWidth = null;

	/** @var list<float> the dash pattern of the line, or empty for solid */
	private array $dash = [];

	/**
	 * @param string $kind the shape of the data, one of the kind constants
	 * @param string $name the name, shown in the legend and tooltips
	 * @param iterable<mixed> $data the points
	 * @param Limits $limits the limits the name and data must respect
	 */
	private function __construct(private string $kind, string $name, iterable $data, Limits $limits)
	{
		$this->name = Text::clean($name, $limits);
		$arity = self::ARITY[$kind];
		$count = 0;
		foreach ($data as $point) {
			if (++$count > $limits->maxPointsPerSeries) {
				throw new LimitExceededException('maxPointsPerSeries', $limits->maxPointsPerSeries);
			}
			$this->points[] = $arity === 1 && !is_array($point) ? self::scalar($point, $limits) : self::tuple($point, $kind, $limits);
		}
	}

	/**
	 * A series with one value per category.
	 * @param string $name the name
	 * @param iterable<mixed> $values the values, in category order; null, '' or NAN is a gap
	 * @param null|Limits $limits the limits to respect; null uses the defaults
	 * @throws InvalidDataException if a value is not a number
	 * @throws LimitExceededException if there are too many values or one is too large
	 * @return self the series
	 */
	public static function of(string $name, iterable $values, ?Limits $limits = null): self
	{
		return new self(self::Y, $name, $values, $limits ?? new Limits());
	}

	/**
	 * A series of points.
	 * @param string $name the name
	 * @param iterable<mixed> $points the points, each `[x, y]` or `['x' => …, 'y' => …]`; x may be a number, a {@see \DateTimeInterface} or an ISO 8601 date; a point with a missing coordinate is a gap
	 * @param null|Limits $limits the limits to respect; null uses the defaults
	 * @throws InvalidDataException if a point is not a pair of numbers
	 * @throws LimitExceededException if there are too many points or a value is too large
	 * @return self the series
	 */
	public static function xy(string $name, iterable $points, ?Limits $limits = null): self
	{
		return new self(self::XY, $name, $points, $limits ?? new Limits());
	}

	/**
	 * A series of sized points.
	 * @param string $name the name
	 * @param iterable<mixed> $points the points, each `[x, y, size]` or `['x' => …, 'y' => …, 'z' => …]`
	 * @param null|Limits $limits the limits to respect; null uses the defaults
	 * @throws InvalidDataException if a point is not three numbers
	 * @throws LimitExceededException if there are too many points or a value is too large
	 * @return self the series
	 */
	public static function bubble(string $name, iterable $points, ?Limits $limits = null): self
	{
		return new self(self::XYZ, $name, $points, $limits ?? new Limits());
	}

	/**
	 * A series of price ranges.
	 * @param string $name the name
	 * @param iterable<mixed> $rows one row per category, each `[open, high, low, close]` or keyed by those names
	 * @param null|Limits $limits the limits to respect; null uses the defaults
	 * @throws InvalidDataException if a row is not four numbers
	 * @throws LimitExceededException if there are too many rows or a value is too large
	 * @return self the series
	 */
	public static function ohlc(string $name, iterable $rows, ?Limits $limits = null): self
	{
		return new self(self::OHLC, $name, $rows, $limits ?? new Limits());
	}

	/**
	 * A series of five-number summaries.
	 * @param string $name the name
	 * @param iterable<mixed> $rows one row per category, each `[min, q1, median, q3, max]` or keyed by those names
	 * @param null|Limits $limits the limits to respect; null uses the defaults
	 * @throws InvalidDataException if a row is not five numbers in ascending order
	 * @throws LimitExceededException if there are too many rows or a value is too large
	 * @return self the series
	 */
	public static function box(string $name, iterable $rows, ?Limits $limits = null): self
	{
		return new self(self::BOX, $name, $rows, $limits ?? new Limits());
	}

	/**
	 * A series of box plots computed from the observations themselves.
	 *
	 * Quartiles are interpolated linearly. Whiskers reach the furthest
	 * observation within one and a half interquartile ranges of the box
	 * (Tukey's rule); anything beyond is kept as an outlier and drawn as a
	 * point, where whiskers stretched to the extremes would hide it.
	 *
	 * @param string $name the name
	 * @param iterable<mixed> $groups one list of observations per category
	 * @param null|Limits $limits the limits to respect; null uses the defaults
	 * @throws InvalidDataException if a group is not a list of numbers
	 * @throws LimitExceededException if there are too many groups or observations, or a value is too large
	 * @return self the series
	 */
	public static function boxFromSamples(string $name, iterable $groups, ?Limits $limits = null): self
	{
		$limits ??= new Limits();
		$rows = [];
		$outliers = [];
		$total = 0;
		foreach ($groups as $group) {
			if (!is_iterable($group)) {
				throw new InvalidDataException('Each box needs a list of observations.');
			}
			if (count($rows) >= $limits->maxPointsPerSeries) {
				throw new LimitExceededException('maxPointsPerSeries', $limits->maxPointsPerSeries);
			}
			$sample = [];
			foreach ($group as $value) {
				if (++$total > $limits->maxTotalPoints) {
					throw new LimitExceededException('maxTotalPoints', $limits->maxTotalPoints);
				}
				$number = Number::orNull($value, $limits);
				if ($number !== null) {
					$sample[] = $number;
				}
			}
			if ($sample === []) {
				$rows[] = null;
				continue;
			}
			sort($sample);
			[$q1, $median, $q3] = [self::quantile($sample, 0.25), self::quantile($sample, 0.5), self::quantile($sample, 0.75)];
			$fence = 1.5 * ($q3 - $q1);
			$inside = array_values(array_filter($sample, static fn (float $v): bool => $v >= $q1 - $fence && $v <= $q3 + $fence));
			$beyond = array_values(array_filter($sample, static fn (float $v): bool => $v < $q1 - $fence || $v > $q3 + $fence));
			if ($beyond !== []) {
				$outliers[count($rows)] = array_slice($beyond, 0, 200);
			}
			$rows[] = [min($inside[0] ?? $q1, $q1), $q1, $median, $q3, max($inside[count($inside) - 1] ?? $q3, $q3)];
		}
		$series = new self(self::BOX, $name, $rows, $limits);
		$series->outliers = $outliers;
		return $series;
	}

	/**
	 * @param list<float> $sorted observations in ascending order, at least one
	 * @param float $p the quantile, 0 to 1
	 * @return float the value at that quantile, interpolated linearly
	 */
	public static function quantile(array $sorted, float $p): float
	{
		$position = (count($sorted) - 1) * $p;
		$below = (int) floor($position);
		$above = min(count($sorted) - 1, $below + 1);
		return $sorted[$below] + ($sorted[$above] - $sorted[$below]) * ($position - $below);
	}

	/**
	 * @return string the name
	 */
	public function getName(): string
	{
		return $this->name;
	}

	/**
	 * @return string the shape of the data, one of the kind constants
	 */
	public function getKind(): string
	{
		return $this->kind;
	}

	/**
	 * @return list<null|list<float>> the points; each is the numbers of its kind in order, or null for a gap
	 */
	public function getPoints(): array
	{
		return $this->points;
	}

	/**
	 * @return int the number of points, gaps included
	 */
	public function count(): int
	{
		return count($this->points);
	}

	/**
	 * @return list<null|float> the last number of each point: the value of a category, the y of a point
	 */
	public function getValues(): array
	{
		$last = self::ARITY[$this->kind] - 1;
		return array_map(static fn (?array $point): ?float => $point === null ? null : $point[min($last, 1)], $this->points);
	}

	/**
	 * @return array<int, list<float>> for a box series, the outliers of each box by position
	 */
	public function getOutliers(): array
	{
		return $this->outliers;
	}

	/**
	 * @return null|ChartType the type this series is drawn as, or null for the chart's
	 */
	public function getType(): ?ChartType
	{
		return $this->type;
	}

	/**
	 * Draws this series as a type other than the chart's, to combine bars with
	 * lines, lines with areas, and so on.
	 * @param null|ChartType $type a line, area, bar or scatter type, or null for the chart's
	 * @throws InvalidDataException if the type cannot be combined
	 * @return $this
	 */
	public function setType(?ChartType $type): static
	{
		if ($type !== null && !$type->isMixable()) {
			throw new InvalidDataException('Only line, area, bar and scatter series can be combined in one chart.');
		}
		$this->type = $type;
		return $this;
	}

	/**
	 * @return null|Color the colour, or null when the palette decides
	 */
	public function getColor(): ?Color
	{
		return $this->color;
	}

	/**
	 * @param null|Color|string $color the colour, colour text, or null for the palette's
	 * @throws InvalidDataException if colour text does not parse
	 * @return $this
	 */
	public function setColor(Color|string|null $color): static
	{
		$this->color = is_string($color) ? Color::parse($color) : $color;
		return $this;
	}

	/**
	 * @return bool whether the series is measured on the secondary value axis
	 */
	public function getSecondaryAxis(): bool
	{
		return $this->secondary;
	}

	/**
	 * @param bool $secondary whether the series is measured on the secondary value axis
	 * @return $this
	 */
	public function setSecondaryAxis(bool $secondary): static
	{
		$this->secondary = $secondary;
		return $this;
	}

	/**
	 * @return null|bool whether the line is smoothed, or null for the chart's setting
	 */
	public function getSmooth(): ?bool
	{
		return $this->smooth;
	}

	/**
	 * @param null|bool $smooth whether the line is smoothed, or null for the chart's setting
	 * @return $this
	 */
	public function setSmooth(?bool $smooth): static
	{
		$this->smooth = $smooth;
		return $this;
	}

	/**
	 * @return null|bool whether the line is stepped, or null for the chart's setting
	 */
	public function getStep(): ?bool
	{
		return $this->step;
	}

	/**
	 * @param null|bool $step whether the line is stepped, or null for the chart's setting
	 * @return $this
	 */
	public function setStep(?bool $step): static
	{
		$this->step = $step;
		return $this;
	}

	/**
	 * @return null|bool whether points are marked, or null for the chart's setting
	 */
	public function getMarkers(): ?bool
	{
		return $this->markers;
	}

	/**
	 * @param null|bool $markers whether points are marked, or null for the chart's setting
	 * @return $this
	 */
	public function setMarkers(?bool $markers): static
	{
		$this->markers = $markers;
		return $this;
	}

	/**
	 * @return null|float the line width, or null for the chart's setting
	 */
	public function getLineWidth(): ?float
	{
		return $this->lineWidth;
	}

	/**
	 * @param null|float $width the line width, from 0.25 to 20, or null for the chart's setting
	 * @throws InvalidDataException if the width is out of range
	 * @return $this
	 */
	public function setLineWidth(?float $width): static
	{
		$this->lineWidth = $width === null ? null : Number::range($width, 0.25, 20, 'A line width');
		return $this;
	}

	/**
	 * @return list<float> the dash pattern, or empty for a solid line
	 */
	public function getDash(): array
	{
		return $this->dash;
	}

	/**
	 * @param array<mixed> $dash up to eight lengths of dashes and gaps, each from 0.5 to 100; empty for a solid line
	 * @throws InvalidDataException if the pattern is too long or a length is out of range
	 * @return $this
	 */
	public function setDash(array $dash): static
	{
		if (count($dash) > 8) {
			throw new InvalidDataException('A dash pattern has at most eight lengths.');
		}
		$this->dash = array_values(array_map(static fn (mixed $length): float => Number::range($length, 0.5, 100, 'A dash length'), $dash));
		return $this;
	}

	/**
	 * @return array<string, mixed> this series as the specification describes one
	 */
	public function toArray(): array
	{
		$spec = ['name' => $this->name];
		if ($this->kind === self::Y) {
			$spec['data'] = $this->getValues();
		} else {
			$spec['data'] = $this->points;
		}
		if ($this->outliers !== []) {
			$spec['outliers'] = array_map(static fn (int $at, array $values): array => ['at' => $at, 'values' => $values], array_keys($this->outliers), $this->outliers);
		}
		$spec += array_filter([
			'type' => $this->type?->value,
			'color' => $this->color === null ? null : (string) $this->color,
			'axis' => $this->secondary ? 'secondary' : null,
			'smooth' => $this->smooth,
			'step' => $this->step,
			'markers' => $this->markers,
			'lineWidth' => $this->lineWidth,
			'dash' => $this->dash === [] ? null : $this->dash,
		], static fn (mixed $value): bool => $value !== null);
		return $spec;
	}

	/**
	 * Attaches outliers to the boxes of a box series.
	 * @param array<int, list<float>> $outliers the outliers of each box, by position
	 * @return $this
	 * @internal used when a specification is read
	 */
	public function withOutliers(array $outliers): static
	{
		$this->outliers = $this->kind === self::BOX ? $outliers : [];
		return $this;
	}

	/**
	 * @param mixed $value the value of a category
	 * @param Limits $limits the limits in force
	 * @return null|list<float> the point, or null for a gap
	 */
	private static function scalar(mixed $value, Limits $limits): ?array
	{
		$number = Number::orNull($value, $limits);
		return $number === null ? null : [$number];
	}

	/**
	 * @param mixed $point a point as supplied: null, or an array holding its numbers by position or by key
	 * @param string $kind the kind of the series
	 * @param Limits $limits the limits in force
	 * @throws InvalidDataException if the point is not an array of the right numbers
	 * @return null|list<float> the point, or null for a gap
	 */
	private static function tuple(mixed $point, string $kind, Limits $limits): ?array
	{
		if ($point === null) {
			return null;
		}
		$keys = self::KEYS[$kind];
		if (!is_array($point) || count($point) > count($keys)) {
			throw new InvalidDataException('A point of this series is ' . count($keys) . ' numbers: ' . implode(', ', $keys) . '.');
		}
		$numbers = [];
		foreach ($keys as $position => $key) {
			$raw = array_key_exists($key, $point) ? $point[$key] : ($point[$position] ?? null);
			$number = $position === 0 && ($kind === self::XY || $kind === self::XYZ) ? Number::positionOrNull($raw, $limits) : Number::orNull($raw, $limits);
			if ($number === null) {
				return null;
			}
			$numbers[] = $number;
		}
		if ($kind === self::BOX && ($numbers[0] > $numbers[1] || $numbers[1] > $numbers[2] || $numbers[2] > $numbers[3] || $numbers[3] > $numbers[4])) {
			throw new InvalidDataException('The five numbers of a box must be in ascending order.');
		}
		if ($kind === self::OHLC && ($numbers[1] < max($numbers[0], $numbers[2], $numbers[3]) || $numbers[2] > min($numbers[0], $numbers[1], $numbers[3]))) {
			throw new InvalidDataException('The high of a price range must be its largest number and the low its smallest.');
		}
		return $numbers;
	}
}
