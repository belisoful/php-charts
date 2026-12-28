<?php

/**
 * SpecReader class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Spec;

use Belisoful\Charts\Accuracy;
use Belisoful\Charts\Animation;
use Belisoful\Charts\Annotation;
use Belisoful\Charts\Axis;
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Data\Number;
use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\LegendPosition;
use Belisoful\Charts\Limits;
use Belisoful\Charts\ScaleType;
use Belisoful\Charts\Series;
use Belisoful\Charts\Stacking;
use Belisoful\Charts\Style\Color;
use Belisoful\Charts\Style\Palette;
use Belisoful\Charts\Style\Theme;
use Belisoful\Charts\Text\NumberFormat;

/**
 * SpecReader class.
 *
 * Builds a {@see Chart} from a declarative specification: a nested array, or
 * the JSON for one. This is the door for charts described by someone else (a
 * request body, a stored document, a user's saved dashboard), and it is built
 * for a hostile caller:
 *
 * - the size, depth and node count of the specification are checked before
 *   anything in it is read;
 * - every key must be one the reader knows, and every value must have the
 *   type its key calls for; nothing is coerced loosely and nothing is ignored;
 * - nothing in a specification names a file, a class, a function or a URL.
 *   A specification can describe a chart and cannot make the library open,
 *   load or call anything;
 * - all of it then goes through the same setters, and so the same checks and
 *   limits, as a chart built in code.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class SpecReader
{
	/** The keys of a chart. */
	private const array CHART_KEYS = [
		'type', 'width', 'height', 'title', 'subtitle', 'description', 'theme', 'palette', 'background', 'fontFamily',
		'fontSize', 'categories', 'series', 'xAxis', 'yAxis', 'y2Axis', 'legend', 'annotations', 'options', 'animation',
		'accuracy', 'idPrefix',
	];

	/**
	 * @param Limits $limits the limits specifications are held to
	 */
	public function __construct(private Limits $limits)
	{
	}

	/**
	 * @param string $json the specification as a JSON object
	 * @throws InvalidDataException if the text is not a JSON object or the specification is not valid
	 * @throws LimitExceededException if it is over the limits
	 * @return Chart the chart
	 */
	public function readJson(string $json): Chart
	{
		$this->limits->check('maxSpecBytes', strlen($json));
		try {
			$spec = json_decode($json, true, $this->limits->maxSpecDepth + 1, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
		} catch (\JsonException $e) {
			if ($e->getCode() === JSON_ERROR_DEPTH) {
				throw new LimitExceededException('maxSpecDepth', $this->limits->maxSpecDepth);
			}
			throw new InvalidDataException('The specification is not valid JSON.');
		}
		if (!is_array($spec) || ($spec !== [] && array_is_list($spec))) {
			throw new InvalidDataException('The specification must be a JSON object.');
		}
		return $this->read($spec);
	}

	/**
	 * @param array<array-key, mixed> $spec the specification
	 * @throws InvalidDataException if the specification is not valid
	 * @throws LimitExceededException if it is over the limits
	 * @return Chart the chart
	 */
	public function read(array $spec): Chart
	{
		$this->measure($spec);
		self::keys($spec, self::CHART_KEYS, 'the chart');
		$chart = new Chart(self::enum(ChartType::class, $spec['type'] ?? 'line', 'type'), $this->limits);
		if (isset($spec['width']) || isset($spec['height'])) {
			$chart->setSize(
				Number::int($spec['width'] ?? $chart->getWidth(), Chart::MIN_SIZE, $this->limits->maxWidth, 'width'),
				Number::int($spec['height'] ?? $chart->getHeight(), Chart::MIN_SIZE, $this->limits->maxHeight, 'height'),
			);
		}
		foreach (['title' => 'setTitle', 'subtitle' => 'setSubtitle', 'description' => 'setDescription', 'fontFamily' => 'setFontFamily', 'idPrefix' => 'setIdPrefix', 'background' => 'setBackground'] as $key => $setter) {
			if (isset($spec[$key])) {
				$chart->{$setter}(self::text($spec[$key], $key));
			}
		}
		if (isset($spec['theme'])) {
			$chart->setTheme(is_array($spec['theme']) ? self::theme($spec['theme']) : self::text($spec['theme'], 'theme'));
			// The theme resets these, so they are applied again over it.
			foreach (['fontFamily' => 'setFontFamily', 'background' => 'setBackground'] as $key => $setter) {
				if (isset($spec[$key])) {
					$chart->{$setter}(self::text($spec[$key], $key));
				}
			}
		}
		if (isset($spec['palette'])) {
			$chart->setPalette(is_array($spec['palette']) ? self::colors($spec['palette']) : self::text($spec['palette'], 'palette'));
		}
		if (isset($spec['fontSize'])) {
			$chart->setFontSize(Number::range($spec['fontSize'], 6, 48, 'fontSize'));
		}
		if (isset($spec['categories'])) {
			$chart->setCategories(array_map(static fn (mixed $label): string => self::text($label, 'a category'), self::list($spec['categories'], 'categories')));
		}
		$this->options($chart, $spec['options'] ?? []);
		foreach (self::list($spec['series'] ?? [], 'series') as $series) {
			$chart->addSeries($this->series($series, $chart->getType()));
		}
		foreach (['xAxis' => $chart->getXAxis(), 'yAxis' => $chart->getYAxis(), 'y2Axis' => $chart->getY2Axis()] as $key => $axis) {
			if (isset($spec[$key])) {
				$this->axis($axis, $spec[$key], $key);
			}
		}
		if (isset($spec['legend'])) {
			$legend = $spec['legend'];
			$chart->setLegend(is_bool($legend) ? ($legend ? LegendPosition::Bottom : LegendPosition::None) : self::enum(LegendPosition::class, $legend, 'legend'));
		}
		foreach (self::list($spec['annotations'] ?? [], 'annotations') as $annotation) {
			$chart->addAnnotation($this->annotation($annotation));
		}
		if (isset($spec['animation'])) {
			$animation = $spec['animation'];
			if (is_array($animation)) {
				self::keys($animation, ['duration', 'stagger'], 'animation');
				$animation = new Animation(Number::int($animation['duration'] ?? 700, 50, 10000, 'animation.duration'), Number::int($animation['stagger'] ?? 40, 0, 1000, 'animation.stagger'));
			} else {
				$animation = self::bool($animation, 'animation');
			}
			$chart->setAnimation($animation);
		}
		if (isset($spec['accuracy'])) {
			$settings = self::map($spec['accuracy'], 'accuracy');
			self::keys($settings, array_keys((new Accuracy())->toArray()), 'accuracy');
			$chart->setAccuracy((new Accuracy())->with(...array_map(static fn (mixed $on): bool => self::bool($on, 'an accuracy setting'), $settings)));
		}
		return $chart;
	}

	/**
	 * Refuses a specification that is too deep or holds too many values,
	 * without recursion, so a hostile nesting cannot exhaust the stack.
	 * @param array<array-key, mixed> $spec the specification
	 * @throws LimitExceededException if it is over the limits
	 */
	private function measure(array $spec): void
	{
		$budget = $this->limits->maxTotalPoints * 6 + 20_000;
		$nodes = 0;
		$stack = [[$spec, 1]];
		while ($stack !== []) {
			[$array, $depth] = array_pop($stack);
			if ($depth > $this->limits->maxSpecDepth) {
				throw new LimitExceededException('maxSpecDepth', $this->limits->maxSpecDepth);
			}
			$nodes += count($array);
			if ($nodes > $budget) {
				throw new LimitExceededException('maxTotalPoints', $this->limits->maxTotalPoints);
			}
			foreach ($array as $value) {
				if (is_array($value)) {
					$stack[] = [$value, $depth + 1];
				}
			}
		}
	}

	/**
	 * @param Chart $chart the chart to set
	 * @param mixed $options the `options` object
	 */
	private function options(Chart $chart, mixed $options): void
	{
		$options = self::map($options, 'options');
		self::keys($options, [
			'stacking', 'horizontal', 'smooth', 'step', 'markers', 'showValues', 'lineWidth', 'barWidth', 'innerRadius',
			'startAngle', 'maxSlices', 'otherLabel', 'bins', 'colorRamp', 'waterfallTotal', 'sparkline', 'responsive', 'tooltips',
		], 'options');
		foreach ($options as $key => $value) {
			if ($value === null) {
				continue;
			}
			match ($key) {
				'stacking' => $chart->setStacking(self::enum(Stacking::class, $value, $key)),
				'horizontal' => $chart->setHorizontal(self::bool($value, $key)),
				'smooth' => $chart->setSmooth(self::bool($value, $key)),
				'step' => $chart->setStep(self::bool($value, $key)),
				'markers' => $chart->setMarkers(self::bool($value, $key)),
				'showValues' => $chart->setShowValues(self::bool($value, $key)),
				'lineWidth' => $chart->setLineWidth(Number::range($value, 0.25, 20, $key)),
				'barWidth' => $chart->setBarWidth(Number::range($value, 0.05, 1, $key)),
				'innerRadius' => $chart->setInnerRadius(Number::range($value, 0, 0.95, $key)),
				'startAngle' => $chart->setStartAngle(Number::range($value, -360, 360, $key)),
				'maxSlices' => $chart->setMaxSlices(Number::int($value, 2, 100, $key)),
				'otherLabel' => $chart->setOtherLabel(self::text($value, $key)),
				'bins' => $chart->setBins(Number::int($value, 1, 500, $key)),
				'colorRamp' => $chart->setColorRamp(self::text($value, $key)),
				'waterfallTotal' => $chart->setWaterfallTotal($value === false ? null : self::text($value, $key)),
				'sparkline' => $chart->setSparkline(self::bool($value, $key)),
				'responsive' => $chart->setResponsive(self::bool($value, $key)),
				'tooltips' => $chart->setTooltips(self::bool($value, $key)),
				default => throw new InvalidDataException('Unknown key in options.'),
			};
		}
	}

	/**
	 * @param mixed $spec a series object
	 * @param ChartType $chartType the type of the chart it belongs to
	 * @return Series the series
	 */
	private function series(mixed $spec, ChartType $chartType): Series
	{
		$spec = self::map($spec, 'a series');
		self::keys($spec, ['name', 'data', 'type', 'color', 'axis', 'smooth', 'step', 'markers', 'lineWidth', 'dash', 'outliers'], 'a series');
		$name = self::text($spec['name'] ?? '', 'a series name');
		$type = isset($spec['type']) ? self::enum(ChartType::class, $spec['type'], 'a series type') : null;
		$data = self::list($spec['data'] ?? [], 'series data');
		$kind = ($type ?? $chartType)->dataKind();
		if ($kind === Series::Y) {
			foreach ($data as $point) {
				if (is_array($point)) {
					$kind = Series::XY;
					break;
				}
			}
		}
		$series = match ($kind) {
			Series::XY => Series::xy($name, $data, $this->limits),
			Series::XYZ => Series::bubble($name, $data, $this->limits),
			Series::OHLC => Series::ohlc($name, $data, $this->limits),
			Series::BOX => Series::box($name, $data, $this->limits),
			default => Series::of($name, $data, $this->limits),
		};
		$series->setType($type);
		if (isset($spec['color'])) {
			$series->setColor(self::text($spec['color'], 'a series colour'));
		}
		if (isset($spec['axis'])) {
			$axis = self::text($spec['axis'], 'a series axis');
			if ($axis !== 'primary' && $axis !== 'secondary') {
				throw new InvalidDataException("A series axis is 'primary' or 'secondary'.");
			}
			$series->setSecondaryAxis($axis === 'secondary');
		}
		foreach (['smooth' => 'setSmooth', 'step' => 'setStep', 'markers' => 'setMarkers'] as $key => $setter) {
			if (isset($spec[$key])) {
				$series->{$setter}(self::bool($spec[$key], $key));
			}
		}
		if (isset($spec['lineWidth'])) {
			$series->setLineWidth(Number::range($spec['lineWidth'], 0.25, 20, 'lineWidth'));
		}
		if (isset($spec['dash'])) {
			$series->setDash(self::list($spec['dash'], 'dash'));
		}
		if (isset($spec['outliers'])) {
			$outliers = [];
			$total = 0;
			foreach (self::list($spec['outliers'], 'outliers') as $entry) {
				$entry = self::map($entry, 'an outlier entry');
				self::keys($entry, ['at', 'values'], 'an outlier entry');
				$values = self::list($entry['values'] ?? [], 'outlier values');
				$total += count($values);
				$this->limits->check('maxPointsPerSeries', $total);
				$outliers[Number::int($entry['at'] ?? null, 0, $this->limits->maxPointsPerSeries, 'An outlier position')] = array_map(fn (mixed $value): float => Number::of($value, $this->limits), $values);
			}
			$series->withOutliers($outliers);
		}
		return $series;
	}

	/**
	 * @param Axis $axis the axis to set
	 * @param mixed $spec an axis object
	 * @param string $where the key the object is under
	 */
	private function axis(Axis $axis, mixed $spec, string $where): void
	{
		$spec = self::map($spec, $where);
		self::keys($spec, ['title', 'scale', 'min', 'max', 'visible', 'grid', 'tickCount', 'format', 'timeFormat', 'timeZone'], $where);
		if (isset($spec['title'])) {
			$axis->setTitle(self::text($spec['title'], 'an axis title'));
		}
		if (isset($spec['scale'])) {
			$axis->setScale(self::enum(ScaleType::class, $spec['scale'], 'an axis scale'));
		}
		if (isset($spec['min']) || isset($spec['max'])) {
			foreach (['min', 'max'] as $end) {
				if (isset($spec[$end]) && !is_int($spec[$end]) && !is_float($spec[$end]) && !is_string($spec[$end])) {
					throw new InvalidDataException('An axis minimum or maximum must be a number or a date.');
				}
			}
			$axis->setRange($spec['min'] ?? null, $spec['max'] ?? null);
		}
		if (isset($spec['visible'])) {
			$axis->setVisible(self::bool($spec['visible'], 'visible'));
		}
		if (isset($spec['grid'])) {
			$axis->setGrid(self::bool($spec['grid'], 'grid'));
		}
		if (isset($spec['tickCount'])) {
			$axis->setTickCount(Number::int($spec['tickCount'], 2, $this->limits->maxTicks, 'tickCount'));
		}
		if (isset($spec['format'])) {
			$format = self::map($spec['format'], 'an axis format');
			self::keys($format, ['decimals', 'thousands', 'decimal', 'prefix', 'suffix', 'compact'], 'an axis format');
			$axis->setFormat(new NumberFormat(
				isset($format['decimals']) ? Number::int($format['decimals'], 0, 10, 'decimals') : null,
				self::text($format['thousands'] ?? ',', 'thousands'),
				self::text($format['decimal'] ?? '.', 'decimal'),
				self::text($format['prefix'] ?? '', 'prefix'),
				self::text($format['suffix'] ?? '', 'suffix'),
				self::bool($format['compact'] ?? false, 'compact'),
			));
		}
		if (isset($spec['timeFormat'])) {
			$axis->setTimeFormat(self::text($spec['timeFormat'], 'timeFormat'));
		}
		if (isset($spec['timeZone'])) {
			$axis->setTimeZone(self::text($spec['timeZone'], 'timeZone'));
		}
	}

	/**
	 * @param mixed $spec an annotation object
	 * @return Annotation the annotation
	 */
	private function annotation(mixed $spec): Annotation
	{
		$spec = self::map($spec, 'an annotation');
		self::keys($spec, ['type', 'axis', 'value', 'from', 'to', 'label', 'color'], 'an annotation');
		$axis = self::text($spec['axis'] ?? 'y', 'an annotation axis');
		$label = self::text($spec['label'] ?? '', 'an annotation label');
		$color = isset($spec['color']) ? self::text($spec['color'], 'an annotation colour') : null;
		foreach (['value', 'from', 'to'] as $key) {
			if (isset($spec[$key]) && !is_int($spec[$key]) && !is_float($spec[$key]) && !is_string($spec[$key])) {
				throw new InvalidDataException('An annotation value must be a number or a date.');
			}
		}
		return match ($spec['type'] ?? Annotation::LINE) {
			Annotation::LINE => Annotation::line($axis, $spec['value'] ?? null, $label, $color, $this->limits),
			Annotation::BAND => Annotation::band($axis, $spec['from'] ?? null, $spec['to'] ?? null, $label, $color, $this->limits),
			default => throw new InvalidDataException("An annotation type is 'line' or 'band'."),
		};
	}

	/**
	 * @param array<array-key, mixed> $spec a theme object: any of its five colours
	 * @return Theme the light theme with those colours replaced
	 */
	private static function theme(array $spec): Theme
	{
		self::keys($spec, ['background', 'text', 'muted', 'axis', 'grid'], 'theme');
		$base = Theme::light();
		$color = static fn (string $key): Color => isset($spec[$key]) ? Color::parse(self::text($spec[$key], 'a theme colour')) : $base->{$key};
		return new Theme($color('background'), $color('text'), $color('muted'), $color('axis'), $color('grid'), $base->palette);
	}

	/**
	 * @param array<array-key, mixed> $colors a list of colour strings
	 * @return list<string> the colours, checked to be a short list of strings
	 */
	private static function colors(array $colors): array
	{
		$colors = self::list($colors, 'palette');
		if (count($colors) > Palette::MAX_COLORS) {
			throw new InvalidDataException('A palette holds at most ' . Palette::MAX_COLORS . ' colours.');
		}
		return array_map(static fn (mixed $color): string => self::text($color, 'a palette colour'), $colors);
	}

	/**
	 * Refuses any key that is not expected.
	 * @param array<array-key, mixed> $object the object
	 * @param list<string> $allowed the keys it may hold
	 * @param string $where what the object is, for the message
	 * @throws InvalidDataException if the object holds another key
	 */
	private static function keys(array $object, array $allowed, string $where): void
	{
		foreach ($object as $key => $unused) {
			if (!in_array($key, $allowed, true)) {
				// Only a key that is plainly an identifier is repeated in the message.
				$name = is_string($key) && preg_match('/^[A-Za-z][A-Za-z0-9_]{0,31}$/D', $key) === 1 ? " '{$key}'" : '';
				throw new InvalidDataException("Unknown key{$name} in {$where}.");
			}
		}
	}

	/**
	 * @param mixed $value a value that must be a JSON object
	 * @param string $where what it is, for the message
	 * @throws InvalidDataException if it is not an array
	 * @return array<array-key, mixed> the object
	 */
	private static function map(mixed $value, string $where): array
	{
		if (!is_array($value) || ($value !== [] && array_is_list($value))) {
			throw new InvalidDataException("An object is required for {$where}.");
		}
		return $value;
	}

	/**
	 * @param mixed $value a value that must be a JSON array
	 * @param string $where what it is, for the message
	 * @throws InvalidDataException if it is not a list
	 * @return list<mixed> the list
	 */
	private static function list(mixed $value, string $where): array
	{
		if (!is_array($value) || !array_is_list($value)) {
			throw new InvalidDataException("A list is required for {$where}.");
		}
		return $value;
	}

	/**
	 * @param mixed $value a value that must be text
	 * @param string $where what it is, for the message
	 * @throws InvalidDataException if it is not a string or a number
	 * @return string the text
	 */
	private static function text(mixed $value, string $where): string
	{
		if (is_int($value) || (is_float($value) && is_finite($value))) {
			return (string) $value;
		}
		if (!is_string($value)) {
			throw new InvalidDataException("Text is required for {$where}.");
		}
		return $value;
	}

	/**
	 * @param mixed $value a value that must be a boolean
	 * @param string $where what it is, for the message
	 * @throws InvalidDataException if it is not true or false
	 * @return bool the boolean
	 */
	private static function bool(mixed $value, string $where): bool
	{
		return match ($value) {
			true, 1, 'true' => true,
			false, 0, 'false' => false,
			default => throw new InvalidDataException("True or false is required for {$where}."),
		};
	}

	/**
	 * @template T of \BackedEnum
	 * @param class-string<T> $enum the enum
	 * @param mixed $value a value that must be the name of one of its cases
	 * @param string $where what it is, for the message
	 * @throws InvalidDataException if it is not
	 * @return T the case
	 */
	private static function enum(string $enum, mixed $value, string $where): \BackedEnum
	{
		$case = is_string($value) && strlen($value) <= 32 ? $enum::tryFrom($value) : null;
		if ($case === null) {
			throw new InvalidDataException("The value of {$where} is not one of those allowed.");
		}
		return $case;
	}
}
