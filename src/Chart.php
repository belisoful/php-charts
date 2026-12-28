<?php

/**
 * Chart class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts;

use Belisoful\Charts\Data\Number;
use Belisoful\Charts\Data\Table;
use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\Exception\RenderException;
use Belisoful\Charts\Render\Canvas;
use Belisoful\Charts\Raster\RasterJob;
use Belisoful\Charts\Raster\Rasterizer;
use Belisoful\Charts\Raster\Rasterizers;
use Belisoful\Charts\Render\Renderer;
use Belisoful\Charts\Render\SvgCanvas;
use Belisoful\Charts\Spec\SpecReader;
use Belisoful\Charts\Style\Color;
use Belisoful\Charts\Style\ColorRamp;
use Belisoful\Charts\Style\Palette;
use Belisoful\Charts\Style\Theme;
use Belisoful\Charts\Text\Text;

/**
 * Chart class.
 *
 * A chart: its type, its data and how it is to be drawn. Build one with the
 * setters, which return the chart so calls can be chained, then write it with
 * {@see toSvg()} or {@see toImage()}:
 *
 * ```php
 * echo Chart::of(ChartType::Bar)
 *     ->setTitle('Revenue by quarter')
 *     ->setCategories(['Q1', 'Q2', 'Q3', 'Q4'])
 *     ->addSeries('2026', [12.4, 15.1, 14.8, 19.2])
 *     ->toSvg();
 * ```
 *
 * A chart is safe to build from input that is not trusted. Every setter checks
 * what it is given and throws a {@see Exception\ChartException}; text is
 * cleaned on the way in and escaped on the way out; sizes and counts are held
 * to the chart's {@see Limits}. {@see fromArray()} and {@see fromJson()} build
 * a whole chart from a declarative specification under the same rules, and
 * {@see toArray()} writes one back.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Chart implements \JsonSerializable
{
	/** The smallest width or height of a chart. */
	public const int MIN_SIZE = 16;

	/** @var int the number of charts made in this process, for default identifier prefixes */
	private static int $made = 0;

	private Limits $limits;
	private int $width = 640;
	private int $height = 400;
	private string $title = '';
	private string $subtitle = '';
	private string $description = '';
	private Theme $theme;
	private ?string $themeName = 'light';
	/** @var array<string, mixed> the theme settings changed since the theme was chosen, as the specification names them */
	private array $themeChanges = [];
	/** @var list<string> */
	private array $categories = [];
	/** @var list<Series> */
	private array $series = [];
	private Axis $xAxis;
	private Axis $yAxis;
	private Axis $y2Axis;
	private LegendPosition $legend = LegendPosition::Bottom;
	/** @var list<Annotation> */
	private array $annotations = [];
	private Stacking $stacking = Stacking::None;
	private bool $horizontal = false;
	private bool $smooth = false;
	private bool $step = false;
	private ?bool $markers = null;
	private bool $showValues = false;
	private float $lineWidth = 2.0;
	private float $barWidth = 0.7;
	private ?float $innerRadius = null;
	private float $startAngle = 0.0;
	private int $maxSlices = 10;
	private string $otherLabel = 'Other';
	private ?int $bins = null;
	private ?string $colorRampName = null;
	private ?ColorRamp $colorRamp = null;
	private ?string $waterfallTotal = 'Total';
	private bool $sparkline = false;
	private bool $responsive = false;
	private bool $tooltips = true;
	private string $idPrefix;
	private ?Animation $animation = null;
	private Accuracy $accuracy;
	/** @var list<string> what the last rendering left out or overrode */
	private array $warnings = [];

	/**
	 * @param ChartType $type the kind of chart
	 * @param null|Limits $limits the limits the chart is held to; null uses the defaults
	 */
	public function __construct(private ChartType $type = ChartType::Line, ?Limits $limits = null)
	{
		$this->limits = $limits ?? new Limits();
		$this->theme = Theme::light();
		$this->xAxis = new Axis($this->limits);
		$this->yAxis = new Axis($this->limits);
		$this->y2Axis = new Axis($this->limits);
		$this->accuracy = new Accuracy();
		self::$made = self::$made % 1_000_000_000 + 1;
		$this->idPrefix = 'chart' . self::$made;
		$this->width = min($this->width, $this->limits->maxWidth);
		$this->height = min($this->height, $this->limits->maxHeight);
	}

	/**
	 * @param ChartType $type the kind of chart
	 * @param null|Limits $limits the limits the chart is held to; null uses the defaults
	 * @return self a new chart
	 */
	public static function of(ChartType $type, ?Limits $limits = null): self
	{
		return new self($type, $limits);
	}

	/**
	 * A sparkline: a small line with no axes, title or legend, to sit in a
	 * table cell or a sentence.
	 * @param iterable<mixed> $values the values, in order
	 * @param int $width the width
	 * @param int $height the height
	 * @param null|Limits $limits the limits the chart is held to; null uses the defaults
	 * @return self the chart
	 */
	public static function sparkline(iterable $values, int $width = 120, int $height = 32, ?Limits $limits = null): self
	{
		return (new self(ChartType::Line, $limits))->setSparkline(true)->setSize($width, $height)->addSeries('', $values);
	}

	/**
	 * Builds a chart from a specification that need not be trusted.
	 *
	 * The specification is the array {@see toArray()} writes; see the README
	 * for its keys. It is read strictly: a key that is not known, a value of
	 * the wrong type and anything over the limits are refused, not ignored.
	 *
	 * @param array<array-key, mixed> $spec the specification
	 * @param null|Limits $limits the limits to hold it to; null uses {@see Limits::strict()}
	 * @throws InvalidDataException if the specification is not valid
	 * @throws LimitExceededException if it is over the limits
	 * @return self the chart
	 */
	public static function fromArray(array $spec, ?Limits $limits = null): self
	{
		return (new SpecReader($limits ?? Limits::strict()))->read($spec);
	}

	/**
	 * Builds a chart from a JSON specification that need not be trusted.
	 * @param string $json the specification as a JSON object
	 * @param null|Limits $limits the limits to hold it to; null uses {@see Limits::strict()}
	 * @throws InvalidDataException if the text is not a JSON object or the specification is not valid
	 * @throws LimitExceededException if it is over the limits
	 * @return self the chart
	 */
	public static function fromJson(string $json, ?Limits $limits = null): self
	{
		return (new SpecReader($limits ?? Limits::strict()))->readJson($json);
	}

	/**
	 * @return ChartType the kind of chart
	 */
	public function getType(): ChartType
	{
		return $this->type;
	}

	/**
	 * @param ChartType $type the kind of chart
	 * @return $this
	 */
	public function setType(ChartType $type): static
	{
		$this->type = $type;
		return $this;
	}

	/**
	 * @return Limits the limits the chart is held to
	 */
	public function getLimits(): Limits
	{
		return $this->limits;
	}

	/**
	 * @return int the width
	 */
	public function getWidth(): int
	{
		return $this->width;
	}

	/**
	 * @return int the height
	 */
	public function getHeight(): int
	{
		return $this->height;
	}

	/**
	 * @param int $width the width, in pixels (user units for SVG)
	 * @param int $height the height
	 * @throws InvalidDataException if either is under {@see MIN_SIZE}
	 * @throws LimitExceededException if either is over the limits
	 * @return $this
	 */
	public function setSize(int $width, int $height): static
	{
		if ($width < self::MIN_SIZE || $height < self::MIN_SIZE) {
			throw new InvalidDataException('A chart is at least ' . self::MIN_SIZE . ' units wide and high.');
		}
		$this->limits->check('maxWidth', $width);
		$this->limits->check('maxHeight', $height);
		$this->width = $width;
		$this->height = $height;
		return $this;
	}

	/**
	 * @return string the title
	 */
	public function getTitle(): string
	{
		return $this->title;
	}

	/**
	 * @param string $title the title drawn above the chart
	 * @return $this
	 */
	public function setTitle(string $title): static
	{
		$this->title = Text::clean($title, $this->limits);
		return $this;
	}

	/**
	 * @return string the subtitle
	 */
	public function getSubtitle(): string
	{
		return $this->subtitle;
	}

	/**
	 * @param string $subtitle the smaller line under the title
	 * @return $this
	 */
	public function setSubtitle(string $subtitle): static
	{
		$this->subtitle = Text::clean($subtitle, $this->limits);
		return $this;
	}

	/**
	 * @return string the description
	 */
	public function getDescription(): string
	{
		return $this->description;
	}

	/**
	 * @param string $description what the chart shows, for a reader who cannot see it; written as the SVG's `<desc>`
	 * @return $this
	 */
	public function setDescription(string $description): static
	{
		$this->description = Text::clean($description, $this->limits->with(maxTextLength: $this->limits->maxTextLength * 4));
		return $this;
	}

	/**
	 * @return Theme the colours and type the chart is drawn in
	 */
	public function getTheme(): Theme
	{
		return $this->theme;
	}

	/**
	 * @param string|Theme $theme a theme, or the name of one of {@see Theme::NAMES}
	 * @throws InvalidDataException if the name is not a known theme
	 * @return $this
	 */
	public function setTheme(Theme|string $theme): static
	{
		$this->themeName = is_string($theme) ? $theme : null;
		$this->theme = is_string($theme) ? Theme::named($theme) : $theme;
		$this->themeChanges = [];
		return $this;
	}

	/**
	 * @param array<array-key, Color|string>|Palette|string $palette a palette, a list of colours, or the name of one of {@see Palette::NAMES}
	 * @throws InvalidDataException if the name is not known or a colour does not parse
	 * @return $this
	 */
	public function setPalette(Palette|array|string $palette): static
	{
		$palette = is_string($palette) ? Palette::named($palette) : (is_array($palette) ? new Palette($palette) : $palette);
		$this->theme = $this->theme->withPalette($palette);
		$this->themeChanges['palette'] = array_map(strval(...), $palette->colors());
		return $this;
	}

	/**
	 * @param Color|string $color the colour behind the chart; `transparent` draws none
	 * @throws InvalidDataException if colour text does not parse
	 * @return $this
	 */
	public function setBackground(Color|string $color): static
	{
		$color = is_string($color) ? Color::parse($color) : $color;
		$this->theme = $this->theme->withBackground($color);
		$this->themeChanges['background'] = (string) $color;
		return $this;
	}

	/**
	 * @param string $family a font stack of up to six family names of letters, digits, spaces, hyphens and underscores
	 * @throws InvalidDataException if the stack is not acceptable
	 * @return $this
	 */
	public function setFontFamily(string $family): static
	{
		$this->theme = $this->theme->withFontFamily($family);
		$this->themeChanges['fontFamily'] = $this->theme->fontFamily;
		return $this;
	}

	/**
	 * @param float $size the size of labels, from 6 to 48; titles scale from it
	 * @throws InvalidDataException if the size is out of range
	 * @return $this
	 */
	public function setFontSize(float $size): static
	{
		$this->theme = $this->theme->withFontSize($size);
		$this->themeChanges['fontSize'] = $size;
		return $this;
	}

	/**
	 * @return list<string> the category labels
	 */
	public function getCategories(): array
	{
		return $this->categories;
	}

	/**
	 * @param iterable<mixed> $categories the label of each category: text, numbers or dates
	 * @throws InvalidDataException if a label cannot be written as text
	 * @throws LimitExceededException if there are too many or one is too long
	 * @return $this
	 */
	public function setCategories(iterable $categories): static
	{
		$labels = [];
		foreach ($categories as $label) {
			$this->limits->check('maxCategories', count($labels) + 1);
			if ($label instanceof \DateTimeInterface) {
				$label = $label->format('Y-m-d');
			} elseif (!is_string($label) && !is_int($label) && !is_float($label) && !$label instanceof \Stringable) {
				throw new InvalidDataException('A category label must be text or a number.');
			}
			$labels[] = Text::clean((string) $label, $this->limits);
		}
		$this->categories = $labels;
		return $this;
	}

	/**
	 * @return list<Series> the series
	 */
	public function getSeries(): array
	{
		return $this->series;
	}

	/**
	 * Adds a series.
	 * @param Series|string $series a series, or the name of one to build from $values
	 * @param null|iterable<mixed> $values with a name: the data, in the shape the chart's type takes (one value per category, or points for a scatter, bubble, candlestick or box chart)
	 * @throws InvalidDataException if the data is not valid
	 * @throws LimitExceededException if the chart would hold too many series or points
	 * @return $this
	 */
	public function addSeries(Series|string $series, ?iterable $values = null): static
	{
		if (is_string($series)) {
			$values = $this->take($values ?? []);
			$kind = $this->type->dataKind();
			if ($kind === Series::Y) {
				// A line or area chart given points is a chart over x, not over categories.
				foreach ($values as $point) {
					if (is_array($point)) {
						$kind = Series::XY;
						break;
					}
				}
			}
			$series = match ($kind) {
				Series::XY => Series::xy($series, $values, $this->limits),
				Series::XYZ => Series::bubble($series, $values, $this->limits),
				Series::OHLC => Series::ohlc($series, $values, $this->limits),
				Series::BOX => Series::box($series, $values, $this->limits),
				default => Series::of($series, $values, $this->limits),
			};
		}
		$this->limits->check('maxSeries', count($this->series) + 1);
		$this->limits->check('maxPointsPerSeries', $series->count());
		$this->limits->check('maxTextLength', Text::length($series->getName()));
		$this->limits->check('maxTotalPoints', $this->pointCount() + $series->count());
		$this->series[] = $series;
		return $this;
	}

	/**
	 * Removes every series.
	 * @return $this
	 */
	public function clearSeries(): static
	{
		$this->series = [];
		return $this;
	}

	/**
	 * Fills the chart from a data source of rows: one field for the category
	 * labels and one field for each series.
	 * @param iterable<mixed>|Table $data a table, or rows as {@see Table::fromRows()} takes them
	 * @param null|int|string $category the field holding each row's category label; null leaves the categories as they are
	 * @param array<array-key, mixed> $series the field of each series by series name; a list uses the field name as the series name
	 * @throws InvalidDataException if a row or a value is not valid
	 * @throws LimitExceededException if the data is over the limits
	 * @return $this
	 */
	public function bind(Table|iterable $data, int|string|null $category, array $series): static
	{
		$table = $data instanceof Table ? $data : Table::fromRows($data, $this->limits);
		if ($category !== null) {
			$this->setCategories($table->labels($category));
		}
		foreach ($series as $name => $field) {
			if (!is_int($field) && !is_string($field)) {
				throw new InvalidDataException('A series field is named by text or a number.');
			}
			$this->addSeries($table->series(is_int($name) ? (string) $field : $name, $field));
		}
		return $this;
	}

	/**
	 * Fills the chart from "long" rows: one row per observation, naming its
	 * category, its series and its value.
	 * @param iterable<mixed>|Table $data a table, or rows as {@see Table::fromRows()} takes them
	 * @param int|string $category the field naming each row's category
	 * @param int|string $series the field naming each row's series
	 * @param int|string $value the field holding each row's value
	 * @throws InvalidDataException if a row or a value is not valid
	 * @throws LimitExceededException if the data is over the limits
	 * @return $this
	 */
	public function bindPivot(Table|iterable $data, int|string $category, int|string $series, int|string $value): static
	{
		$table = $data instanceof Table ? $data : Table::fromRows($data, $this->limits);
		$pivot = $table->pivot($category, $series, $value);
		$this->setCategories($pivot['categories']);
		foreach ($pivot['series'] as $built) {
			$this->addSeries($built);
		}
		return $this;
	}

	/**
	 * Adds a series of points from a data source of rows.
	 * @param string $name the name of the series
	 * @param iterable<mixed>|Table $data a table, or rows as {@see Table::fromRows()} takes them
	 * @param int|string $x the field holding x
	 * @param int|string $y the field holding y
	 * @param null|int|string $size the field holding a bubble's size, or null for plain points
	 * @throws InvalidDataException if a row or a value is not valid
	 * @throws LimitExceededException if the data is over the limits
	 * @return $this
	 */
	public function bindPoints(string $name, Table|iterable $data, int|string $x, int|string $y, int|string|null $size = null): static
	{
		$table = $data instanceof Table ? $data : Table::fromRows($data, $this->limits);
		return $this->addSeries($table->points($name, $x, $y, $size));
	}

	/**
	 * @return Axis the horizontal axis (the category axis of a horizontal bar chart)
	 */
	public function getXAxis(): Axis
	{
		return $this->xAxis;
	}

	/**
	 * @return Axis the value axis
	 */
	public function getYAxis(): Axis
	{
		return $this->yAxis;
	}

	/**
	 * @return Axis the secondary value axis, used by series set to it
	 */
	public function getY2Axis(): Axis
	{
		return $this->y2Axis;
	}

	/**
	 * @return LegendPosition where the legend is drawn
	 */
	public function getLegend(): LegendPosition
	{
		return $this->legend;
	}

	/**
	 * @param LegendPosition $position where the legend is drawn, or {@see LegendPosition::None}
	 * @return $this
	 */
	public function setLegend(LegendPosition $position): static
	{
		$this->legend = $position;
		return $this;
	}

	/**
	 * @return list<Annotation> the reference lines and bands
	 */
	public function getAnnotations(): array
	{
		return $this->annotations;
	}

	/**
	 * @param Annotation $annotation a reference line or band
	 * @throws LimitExceededException if the chart would hold too many
	 * @return $this
	 */
	public function addAnnotation(Annotation $annotation): static
	{
		$this->limits->check('maxAnnotations', count($this->annotations) + 1);
		$this->annotations[] = $annotation;
		return $this;
	}

	/**
	 * @return Stacking how bar and area series share a category
	 */
	public function getStacking(): Stacking
	{
		return $this->stacking;
	}

	/**
	 * @param Stacking $stacking how bar and area series share a category
	 * @return $this
	 */
	public function setStacking(Stacking $stacking): static
	{
		$this->stacking = $stacking;
		return $this;
	}

	/**
	 * @return bool whether a chart by category is drawn with its categories down the side
	 */
	public function getHorizontal(): bool
	{
		return $this->horizontal;
	}

	/**
	 * @param bool $horizontal whether a chart by category is drawn with its categories down the side and its values across
	 * @return $this
	 */
	public function setHorizontal(bool $horizontal): static
	{
		$this->horizontal = $horizontal;
		return $this;
	}

	/**
	 * @return bool whether lines are smoothed
	 */
	public function getSmooth(): bool
	{
		return $this->smooth;
	}

	/**
	 * @param bool $smooth whether lines are drawn as curves through their points
	 * @return $this
	 */
	public function setSmooth(bool $smooth): static
	{
		$this->smooth = $smooth;
		return $this;
	}

	/**
	 * @return bool whether lines are stepped
	 */
	public function getStep(): bool
	{
		return $this->step;
	}

	/**
	 * @param bool $step whether lines hold each value until the next point, for quantities that change at once
	 * @return $this
	 */
	public function setStep(bool $step): static
	{
		$this->step = $step;
		return $this;
	}

	/**
	 * @return null|bool whether points on lines are marked, or null when the chart decides by how many there are
	 */
	public function getMarkers(): ?bool
	{
		return $this->markers;
	}

	/**
	 * @param null|bool $markers whether points on lines are marked; null marks them when there are few
	 * @return $this
	 */
	public function setMarkers(?bool $markers): static
	{
		$this->markers = $markers;
		return $this;
	}

	/**
	 * @return bool whether values are written beside their marks
	 */
	public function getShowValues(): bool
	{
		return $this->showValues;
	}

	/**
	 * @param bool $show whether values are written beside their marks
	 * @return $this
	 */
	public function setShowValues(bool $show): static
	{
		$this->showValues = $show;
		return $this;
	}

	/**
	 * @return float the width of lines
	 */
	public function getLineWidth(): float
	{
		return $this->lineWidth;
	}

	/**
	 * @param float $width the width of lines, from 0.25 to 20
	 * @throws InvalidDataException if the width is out of range
	 * @return $this
	 */
	public function setLineWidth(float $width): static
	{
		$this->lineWidth = Number::range($width, 0.25, 20, 'A line width');
		return $this;
	}

	/**
	 * @return float the share of each category's band its bars fill
	 */
	public function getBarWidth(): float
	{
		return $this->barWidth;
	}

	/**
	 * @param float $ratio the share of each category's band its bars fill, from 0.05 to 1
	 * @throws InvalidDataException if the ratio is out of range
	 * @return $this
	 */
	public function setBarWidth(float $ratio): static
	{
		$this->barWidth = Number::range($ratio, 0.05, 1, 'A bar width');
		return $this;
	}

	/**
	 * @return null|float the radius of a donut's hole as a share of its radius, or null for the type's default
	 */
	public function getInnerRadius(): ?float
	{
		return $this->innerRadius;
	}

	/**
	 * @param null|float $ratio the radius of the hole of a donut or gauge as a share of its radius, from 0 to 0.95; null uses the type's default
	 * @throws InvalidDataException if the ratio is out of range
	 * @return $this
	 */
	public function setInnerRadius(?float $ratio): static
	{
		$this->innerRadius = $ratio === null ? null : Number::range($ratio, 0, 0.95, 'An inner radius');
		return $this;
	}

	/**
	 * @return float the angle the first slice starts at, in degrees clockwise from the top
	 */
	public function getStartAngle(): float
	{
		return $this->startAngle;
	}

	/**
	 * @param float $degrees the angle the first slice of a pie, donut, polar-area or radar chart starts at, in degrees clockwise from the top, from -360 to 360
	 * @throws InvalidDataException if the angle is out of range
	 * @return $this
	 */
	public function setStartAngle(float $degrees): static
	{
		$this->startAngle = Number::range($degrees, -360, 360, 'A start angle');
		return $this;
	}

	/**
	 * @return int the most slices a pie or donut shows before the smallest are grouped
	 */
	public function getMaxSlices(): int
	{
		return $this->maxSlices;
	}

	/**
	 * @param int $slices the most slices a pie or donut shows before the smallest are grouped into one, from 2 to 100
	 * @throws InvalidDataException if the count is out of range
	 * @return $this
	 */
	public function setMaxSlices(int $slices): static
	{
		$this->maxSlices = Number::int($slices, 2, 100, 'A slice count');
		return $this;
	}

	/**
	 * @return string the label of the slice the smallest are grouped into
	 */
	public function getOtherLabel(): string
	{
		return $this->otherLabel;
	}

	/**
	 * @param string $label the label of the slice the smallest are grouped into
	 * @return $this
	 */
	public function setOtherLabel(string $label): static
	{
		$this->otherLabel = Text::clean($label, $this->limits);
		return $this;
	}

	/**
	 * @return null|int the number of bins of a histogram, or null when it is chosen from the data
	 */
	public function getBins(): ?int
	{
		return $this->bins;
	}

	/**
	 * @param null|int $bins the number of bins of a histogram, from 1 to 500; null chooses by the Freedman–Diaconis rule
	 * @throws InvalidDataException if the count is out of range
	 * @return $this
	 */
	public function setBins(?int $bins): static
	{
		$this->bins = $bins === null ? null : Number::int($bins, 1, 500, 'A bin count');
		return $this;
	}

	/**
	 * @return null|ColorRamp the colours of a heatmap, or null when chosen from the data
	 */
	public function getColorRamp(): ?ColorRamp
	{
		return $this->colorRamp;
	}

	/**
	 * @param null|ColorRamp|string $ramp the colours of a heatmap: a ramp, the name of one of {@see ColorRamp::NAMES}, or null to choose from the data
	 * @throws InvalidDataException if the name is not a known ramp
	 * @return $this
	 */
	public function setColorRamp(ColorRamp|string|null $ramp): static
	{
		$this->colorRampName = is_string($ramp) ? $ramp : null;
		$this->colorRamp = is_string($ramp) ? ColorRamp::named($ramp) : $ramp;
		return $this;
	}

	/**
	 * @return null|string the label of a waterfall's closing total bar, or null when there is none
	 */
	public function getWaterfallTotal(): ?string
	{
		return $this->waterfallTotal;
	}

	/**
	 * @param null|string $label the label of the bar a waterfall chart closes with, showing the running total; null draws none
	 * @return $this
	 */
	public function setWaterfallTotal(?string $label): static
	{
		$this->waterfallTotal = $label === null ? null : Text::clean($label, $this->limits);
		return $this;
	}

	/**
	 * @return bool whether the chart is drawn as a sparkline
	 */
	public function getSparkline(): bool
	{
		return $this->sparkline;
	}

	/**
	 * @param bool $sparkline whether the chart is drawn bare: no title, axes, grid or legend, and no margin
	 * @return $this
	 */
	public function setSparkline(bool $sparkline): static
	{
		$this->sparkline = $sparkline;
		return $this;
	}

	/**
	 * @return bool whether the SVG scales to its container
	 */
	public function getResponsive(): bool
	{
		return $this->responsive;
	}

	/**
	 * @param bool $responsive whether the SVG scales to the width of its container, keeping its proportions, instead of stating a fixed size
	 * @return $this
	 */
	public function setResponsive(bool $responsive): static
	{
		$this->responsive = $responsive;
		return $this;
	}

	/**
	 * @return bool whether marks carry a tooltip
	 */
	public function getTooltips(): bool
	{
		return $this->tooltips;
	}

	/**
	 * @param bool $tooltips whether each mark of an SVG chart carries its series, category and value as a `<title>`, which browsers show on hover and screen readers read
	 * @return $this
	 */
	public function setTooltips(bool $tooltips): static
	{
		$this->tooltips = $tooltips;
		return $this;
	}

	/**
	 * @return string the prefix of the identifiers in the SVG
	 */
	public function getIdPrefix(): string
	{
		return $this->idPrefix;
	}

	/**
	 * Sets the prefix of the identifiers in the SVG. Charts on one page need
	 * different prefixes; by default each chart made in a process gets its own.
	 * @param string $prefix a letter followed by up to 39 letters, digits, hyphens or underscores
	 * @throws InvalidDataException if the prefix is anything else
	 * @return $this
	 */
	public function setIdPrefix(string $prefix): static
	{
		if (preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,39}$/D', $prefix) !== 1) {
			throw new InvalidDataException('An identifier prefix is a letter followed by up to 39 letters, digits, hyphens or underscores.');
		}
		$this->idPrefix = $prefix;
		return $this;
	}

	/**
	 * @return null|Animation the entrance animation, or null for a still chart
	 */
	public function getAnimation(): ?Animation
	{
		return $this->animation;
	}

	/**
	 * @param null|Animation|bool $animation the entrance animation of an SVG chart; true uses the default timing, false or null draws a still chart
	 * @return $this
	 */
	public function setAnimation(Animation|bool|null $animation): static
	{
		$this->animation = is_bool($animation) ? ($animation ? new Animation() : null) : $animation;
		return $this;
	}

	/**
	 * @return Accuracy the corrections applied for the ways charts mislead
	 */
	public function getAccuracy(): Accuracy
	{
		return $this->accuracy;
	}

	/**
	 * @param Accuracy $accuracy the corrections to apply
	 * @return $this
	 */
	public function setAccuracy(Accuracy $accuracy): static
	{
		$this->accuracy = $accuracy;
		return $this;
	}

	/**
	 * Tells what the last rendering had to leave out or override to draw the
	 * data honestly: values with no place on a logarithmic axis, negative
	 * slices, an axis range that would have cut bars, and the like.
	 * @return list<string> the notes, empty when there was nothing to report or the chart has not been drawn
	 */
	public function getWarnings(): array
	{
		return $this->warnings;
	}

	/**
	 * Draws the chart as an SVG document.
	 * @param bool $xmlDeclaration whether the document starts with an XML declaration, as a stand-alone file does; leave it off to place the SVG inside HTML
	 * @throws InvalidDataException if the data does not fit the chart's type
	 * @throws LimitExceededException if the chart or the document is over the limits
	 * @return string the SVG document
	 */
	public function toSvg(bool $xmlDeclaration = false): string
	{
		return $this->svg($this->animation, $this->tooltips && $this->pointCount() <= 2000, $xmlDeclaration, $this->responsive);
	}

	/**
	 * Draws the chart in any format.
	 *
	 * A raster format is drawn by a {@see Rasterizer}: the one passed, or else
	 * the first in {@see Rasterizers} that can write the format in this
	 * process, which out of the box is the GD extension and then Imagick.
	 *
	 * @param ImageFormat $format the format
	 * @param null|string $fontFile for a raster format, the path of a TrueType or OpenType font to draw text with; null leaves the choice to the rasterizer, which looks for a font the operating system installed. Never pass a path that came from a request.
	 * @param int $quality the quality of a JPEG, WebP or AVIF image, from 1 to 100
	 * @param int $scale for a raster format, how many pixels each unit of the chart's size becomes, from 1 to 4, for high-density displays
	 * @param null|Rasterizer $rasterizer for a raster format, what draws it; null chooses from {@see Rasterizers}
	 * @throws InvalidDataException if the data does not fit the chart's type
	 * @throws LimitExceededException if the chart or the image is over the limits
	 * @throws RenderException if nothing here can write the format, or the rasterizer fails or returns something that is not an image of that format
	 * @return string the document or the encoded image
	 */
	public function toImage(ImageFormat $format = ImageFormat::Png, ?string $fontFile = null, int $quality = 90, int $scale = 1, ?Rasterizer $rasterizer = null): string
	{
		if ($format === ImageFormat::Svg) {
			return $this->toSvg(true);
		}
		// The arguments are checked before the environment, so a bad call fails the
		// same way whether or not this PHP has an extension to draw with.
		$scale = Number::int($scale, 1, 4, 'An image scale');
		$rasterizer ??= Rasterizers::choose($format);
		if (!$rasterizer->supports($format)) {
			throw new RenderException('The rasterizer cannot write the ' . $format->value . ' format in this PHP.');
		}
		$limits = $this->limits->with(maxWidth: $this->limits->maxWidth * $scale, maxHeight: $this->limits->maxHeight * $scale);
		$limits->check('maxRasterPixels', $this->width * $scale * $this->height * $scale);
		$bytes = $rasterizer->rasterize(new RasterJob(
			$this->width,
			$this->height,
			$scale,
			$format,
			max(1, min(100, $quality)),
			$limits,
			$fontFile,
			$this->render(...),
			fn (): string => $this->svg(null, false, true, false, $scale),
		));
		// Whatever drew it, the caller gets an image of the format it asked for
		// and of a bounded size, or an exception.
		$this->limits->check('maxOutputBytes', strlen($bytes));
		if (!$format->matches($bytes)) {
			throw new RenderException('The rasterizer did not return an image in the ' . $format->value . ' format.');
		}
		return $bytes;
	}

	/**
	 * Draws the chart as a `data:` URI, to use as the source of an image.
	 * @param ImageFormat $format the format
	 * @param null|string $fontFile for a raster format, the path of a font file; see {@see toImage()}
	 * @param int $quality the quality of a JPEG, WebP or AVIF image, from 1 to 100
	 * @param int $scale for a raster format, how many pixels each unit of the chart's size becomes, from 1 to 4
	 * @param null|Rasterizer $rasterizer for a raster format, what draws it; null chooses from {@see Rasterizers}
	 * @throws InvalidDataException if the data does not fit the chart's type
	 * @throws LimitExceededException if the chart or the image is over the limits
	 * @throws RenderException if the format cannot be written here
	 * @return string the URI
	 */
	public function toDataUri(ImageFormat $format = ImageFormat::Svg, ?string $fontFile = null, int $quality = 90, int $scale = 1, ?Rasterizer $rasterizer = null): string
	{
		return 'data:' . $format->mimeType() . ';base64,' . base64_encode($this->toImage($format, $fontFile, $quality, $scale, $rasterizer));
	}

	/**
	 * @param null|Animation $animation the entrance animation, or null for a still document
	 * @param bool $tooltips whether marks carry their values as tooltips
	 * @param bool $xmlDeclaration whether the document starts with an XML declaration
	 * @param bool $responsive whether the document scales to its container
	 * @param int $scale how many times the chart's own size the document says it is
	 * @return string the SVG document
	 */
	private function svg(?Animation $animation, bool $tooltips, bool $xmlDeclaration, bool $responsive, int $scale = 1): string
	{
		$canvas = new SvgCanvas($this->width, $this->height, $this->limits, $this->idPrefix, $animation, $tooltips);
		$this->render($canvas);
		$title = $this->title !== '' ? $this->title : $this->description;
		return $canvas->finish($title, $this->title !== '' ? $this->description : '', $this->theme->fontFamily, $xmlDeclaration, $responsive, $scale);
	}

	/**
	 * Draws the chart on a canvas.
	 * @param Canvas $canvas the surface to draw on, {@see getWidth()} by {@see getHeight()} in size
	 * @throws InvalidDataException if the data does not fit the chart's type
	 * @throws LimitExceededException if the chart is over the limits
	 * @throws RenderException if the chart cannot be drawn
	 */
	public function render(Canvas $canvas): void
	{
		$this->limits->check('maxSeries', count($this->series));
		$this->limits->check('maxTotalPoints', $this->pointCount());
		try {
			$this->warnings = (new Renderer($this, $canvas))->render();
		} catch (\ArithmeticError $e) {
			// A last line of defence: arithmetic the data broke reaches the caller as the
			// library's own exception, never as an Error a caller had no reason to expect.
			throw new RenderException('The chart could not be drawn from this data.', 0, $e);
		}
	}

	/**
	 * Writes the chart as a specification {@see fromArray()} reads back.
	 * Axis formatters, being code, are not part of it.
	 * @return array<string, mixed> the specification
	 */
	public function toArray(): array
	{
		$spec = ['type' => $this->type->value, 'width' => $this->width, 'height' => $this->height];
		$defaults = new self($this->type, $this->limits);
		self::$made--;
		$changes = [];
		foreach (['palette', 'background', 'fontFamily', 'fontSize'] as $key) {
			if (isset($this->themeChanges[$key])) {
				$changes[$key] = $this->themeChanges[$key];
			}
		}
		$theme = $this->themeName !== null ? ['theme' => $this->themeName] + $changes : [
			'theme' => [
				'background' => (string) $this->theme->background,
				'text' => (string) $this->theme->text,
				'muted' => (string) $this->theme->muted,
				'axis' => (string) $this->theme->axis,
				'grid' => (string) $this->theme->grid,
			],
			'palette' => array_map(strval(...), $this->theme->palette->colors()),
			'fontFamily' => $this->theme->fontFamily,
			'fontSize' => $this->theme->fontSize,
		];
		if ($theme['theme'] === 'light') {
			unset($theme['theme']);
		}
		$options = array_filter([
			'stacking' => $this->stacking === Stacking::None ? null : $this->stacking->value,
			'horizontal' => $this->horizontal ?: null,
			'smooth' => $this->smooth ?: null,
			'step' => $this->step ?: null,
			'markers' => $this->markers,
			'showValues' => $this->showValues ?: null,
			'lineWidth' => $this->lineWidth === $defaults->lineWidth ? null : $this->lineWidth,
			'barWidth' => $this->barWidth === $defaults->barWidth ? null : $this->barWidth,
			'innerRadius' => $this->innerRadius,
			'startAngle' => $this->startAngle === 0.0 ? null : $this->startAngle,
			'maxSlices' => $this->maxSlices === $defaults->maxSlices ? null : $this->maxSlices,
			'otherLabel' => $this->otherLabel === $defaults->otherLabel ? null : $this->otherLabel,
			'bins' => $this->bins,
			'colorRamp' => $this->colorRampName,
			'waterfallTotal' => $this->waterfallTotal === $defaults->waterfallTotal ? null : ($this->waterfallTotal ?? false),
			'sparkline' => $this->sparkline ?: null,
			'responsive' => $this->responsive ?: null,
			'tooltips' => $this->tooltips ? null : false,
		], static fn (mixed $value): bool => $value !== null);
		$accuracy = array_filter($this->accuracy->toArray(), static fn (bool $on): bool => !$on);
		$spec += array_filter([
			'title' => $this->title === '' ? null : $this->title,
			'subtitle' => $this->subtitle === '' ? null : $this->subtitle,
			'description' => $this->description === '' ? null : $this->description,
		], static fn (mixed $value): bool => $value !== null);
		$spec += $theme;
		$spec += array_filter([
			'categories' => $this->categories === [] ? null : $this->categories,
			'series' => array_map(static fn (Series $series): array => $series->toArray(), $this->series),
			'xAxis' => $this->xAxis->toArray() ?: null,
			'yAxis' => $this->yAxis->toArray() ?: null,
			'y2Axis' => $this->y2Axis->toArray() ?: null,
			'legend' => $this->legend === LegendPosition::Bottom ? null : $this->legend->value,
			'annotations' => $this->annotations === [] ? null : array_map(static fn (Annotation $annotation): array => $annotation->toArray(), $this->annotations),
			'options' => $options ?: null,
			'animation' => $this->animation === null ? null : ['duration' => $this->animation->duration, 'stagger' => $this->animation->stagger],
			'accuracy' => $accuracy ?: null,
		], static fn (mixed $value): bool => $value !== null);
		return $spec;
	}

	/**
	 * @return array<string, mixed> the specification, for `json_encode()`
	 */
	public function jsonSerialize(): array
	{
		return $this->toArray();
	}

	/**
	 * Reads an iterable into an array, stopping at the point limit.
	 * @param iterable<mixed> $values the values
	 * @throws LimitExceededException if there are more than `maxPointsPerSeries`
	 * @return list<mixed> the values
	 */
	private function take(iterable $values): array
	{
		if (is_array($values)) {
			$this->limits->check('maxPointsPerSeries', count($values));
			return array_values($values);
		}
		$taken = [];
		foreach ($values as $value) {
			$this->limits->check('maxPointsPerSeries', count($taken) + 1);
			$taken[] = $value;
		}
		return $taken;
	}

	/**
	 * @return int the number of points in all series
	 */
	private function pointCount(): int
	{
		$count = 0;
		foreach ($this->series as $series) {
			$count += $series->count();
		}
		return $count;
	}
}
