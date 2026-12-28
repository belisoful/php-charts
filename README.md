# php-charts

Server-side charts for PHP. No runtime dependencies, no JavaScript, and built to be handed
data and chart descriptions that came from someone you do not trust.

- **Eighteen chart types**: line, area, bar, scatter, bubble, pie, donut, radar, polar area,
  candlestick, OHLC, box plot, histogram, waterfall, heatmap, gauge, funnel and treemap, plus
  sparklines and bar/line/area/scatter combinations on one or two value axes.
- **SVG first.** The output is a self-contained SVG document: no script, no event handlers,
  no links, nothing loaded from anywhere. It can be animated, with CSS only.
- **Raster when you need it**: PNG, JPEG, WebP and GIF through ext-gd, anti-aliased.
- **Honest by default.** The well-known ways a chart misleads are corrected unless you turn
  the correction off, and the chart tells you what it left out.
- **Hostile input is the expected case.** Every size is bounded, every string is cleaned
  and escaped, every number is checked, and a chart specification from a request can
  describe a chart and nothing else.

Requires PHP 8.3 or later. Tested on PHP 8.3, 8.4, 8.5 and 8.6.

```bash
composer require belisoful/php-charts
```

## A chart

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

$chart = Chart::of(ChartType::Bar)
	->setTitle('Revenue by month')
	->setCategories(['Jan', 'Feb', 'Mar', 'Apr'])
	->addSeries('2025', [12, 15, 9, 22])
	->addSeries('2026', [14, 13, 16, 24])
	->setShowValues(true);

echo $chart->toSvg();                          // inline in a page
file_put_contents('revenue.svg', $chart->toSvg(true));   // a file, with the XML declaration
```

Served on its own, send the headers the format asks for. For SVG they include a content
security policy that confines the document:

```php
use Belisoful\Charts\ImageFormat;

foreach (ImageFormat::Svg->headers() as $name => $value) {
	header("$name: $value");
}
echo $chart->toSvg(true);
```

A raster image, or a data URI for an `<img>`:

```php
$png = $chart->toImage(ImageFormat::Png, '/path/to/Inter.ttf', scale: 2);
$uri = $chart->toDataUri(ImageFormat::Png);
```

GD's built-in fonts cover ASCII only. Pass a TrueType or OpenType font file for anything
else; the path is yours to give and never comes from a chart specification.

## Chart types

| Type | `ChartType` | A series holds |
| --- | --- | --- |
| Line, area, bar | `Line`, `Area`, `Bar` | one value per category, or `[x, y]` points |
| Scatter | `Scatter` | `[x, y]` points |
| Bubble | `Bubble` | `[x, y, size]` points |
| Pie, donut | `Pie`, `Donut` | one value per category |
| Radar, polar area | `Radar`, `PolarArea` | one value per category |
| Candlestick, OHLC | `Candlestick`, `Ohlc` | `[open, high, low, close]` per category |
| Box plot | `BoxPlot` | `[min, q1, median, q3, max]` per category, or raw samples |
| Histogram | `Histogram` | raw samples; the chart bins them |
| Waterfall | `Waterfall` | one change per category |
| Heatmap | `Heatmap` | one value per category; each series is a row |
| Gauge | `Gauge` | one value |
| Funnel | `Funnel` | one value per stage |
| Treemap | `Treemap` | one value per category |

```php
use Belisoful\Charts\Annotation;
use Belisoful\Charts\ScaleType;
use Belisoful\Charts\Series;
use Belisoful\Charts\Stacking;

// Bars and a line on two axes
$chart = Chart::of(ChartType::Bar)
	->setCategories($months)
	->addSeries('Units', $units)
	->addSeries(Series::of('Margin %', $margin)->setType(ChartType::Line)->setSecondaryAxis(true));
$chart->getY2Axis()->setTitle('Margin');

// Stacked to 100 %, lying down
Chart::of(ChartType::Bar)->setStacking(Stacking::Percent)->setHorizontal(true);

// A time axis: points are placed by their true distance apart
$chart = Chart::of(ChartType::Line)->addSeries('Temperature', [
	['2026-01-01', 4.5], ['2026-01-02', 6.1], [new DateTimeImmutable('2026-01-09'), 2.0],
]);
$chart->getXAxis()->setScale(ScaleType::Time);

// Box plots from raw samples: quartiles, Tukey whiskers, outliers drawn as points
Chart::of(ChartType::BoxPlot)
	->setCategories(['A', 'B'])
	->addSeries(Series::boxFromSamples('Run 1', [[1, 2, 3, 4, 30], [4, 5, 6, 7, 8]]));

// Reference lines and bands
$chart->addAnnotation(Annotation::line('y', 10, 'Target'))
	->addAnnotation(Annotation::band('y', 4, 6, 'Normal range'));

// A sparkline
echo Chart::sparkline([3, 5, 4, 8, 6, 9])->toSvg();
```

Also on `Chart`: `setTheme('light' | 'dark' | 'print')`, `setPalette()`, `setBackground()`,
`setFontFamily()`, `setFontSize()`, `setLegend()`, `setSmooth()`, `setStep()`,
`setMarkers()`, `setLineWidth()`, `setBarWidth()`, `setInnerRadius()`, `setStartAngle()`,
`setMaxSlices()`, `setBins()`, `setColorRamp()`, `setWaterfallTotal()`, `setResponsive()`,
`setTooltips()`. On each `Axis` (`getXAxis()`, `getYAxis()`, `getY2Axis()`): title, scale
(linear, log, time), range, grid, tick count, number format (decimals, separators, prefix,
suffix, compact K/M/B), time format and time zone, and a formatter closure.

## Data sources

Anything iterable works; nothing in the library is tied to a framework.

```php
use Belisoful\Charts\Data\Table;

// Rows from a query, a generator, a CSV file: one column of labels, one per series
$chart->bind($pdo->query('SELECT month, units, returns FROM sales'), 'month', [
	'Units' => 'units',
	'Returns' => 'returns',
]);

// "Long" rows, one observation each: a series for every name found
$chart->bindPivot($rows, category: 'month', series: 'region', value: 'units');

// Points
$chart->bindPoints('Countries', $rows, x: 'gdp', y: 'life_expectancy', size: 'population');

// CSV text
$chart->bind(Table::fromCsv($csv), 'month', ['Units' => 'units']);
```

Rows may be arrays, `ArrayAccess` or objects with public properties. Values may be
numbers, numeric strings, `null` (a gap), and, on a time axis, `DateTimeInterface` or
ISO 8601 text. Anything else is refused with an `InvalidDataException`.

## Accuracy

Charting tools have defaults that make data look like something it is not. php-charts
corrects them unless you ask it not to, with one switch per correction:

| Correction | What goes wrong without it |
| --- | --- |
| `zeroBaseline` | A bar or area that does not start at zero exaggerates every difference. Bars and areas always measure from zero, whatever axis minimum was asked for. |
| `proportionalArea` | Sizing a bubble's radius by its value makes a value twice as large look four times as large. Bubbles and polar wedges are sized by area. |
| `breakAtGaps` | A line drawn straight across a missing value invents data. Lines stop at a gap. |
| `monotoneCurves` | An ordinary smooth curve overshoots: it rises above and dips below values that were never measured. Smoothing is monotone (Fritsch–Carlson) and stays within the data. |
| `exactPercentages` | Rounded percentages add up to 99 or 101. They are adjusted by the largest-remainder method to total 100. |
| `groupSmallSlices` | A pie with dozens of slivers cannot be read. The smallest slices fold into one "Other". |
| `distinctMarkers` | Series told apart by colour alone are lost to colour-blind readers and in print. Each series of points gets its own marker shape. |
| `translucentOverlap` | Opaque points and areas hide what is underneath. Marks that can overlap are drawn translucent. |

```php
use Belisoful\Charts\Accuracy;

$chart->setAccuracy((new Accuracy())->with(zeroBaseline: false));   // one off
$chart->setAccuracy(Accuracy::none());                               // all off
```

Some things are not optional, because the alternative is simply wrong. A log scale cannot
show zero or a negative value, so those points are left out. The default palette
(Okabe–Ito) is distinguishable under the common forms of colour blindness. Heatmap colour
ramps are perceptually ordered, and the diverging ramp is centred on zero. Rising and
falling candles differ by fill as well as colour. Time is placed by true distance, so an
irregular series does not look regular. Bubbles are drawn largest first so small ones are
not buried.

Whenever the chart leaves data out or overrides a setting to stay honest, it says so:

```php
$svg = $chart->toSvg();
foreach ($chart->getWarnings() as $warning) {
	error_log($warning);   // "2 value(s) are zero or negative and have no place on a logarithmic axis; they were left out."
}
```

## Animation

```php
use Belisoful\Charts\Animation;

$chart->setAnimation(true);                                   // default timing
$chart->setAnimation(new Animation(duration: 900, stagger: 60));
```

An animated SVG carries one fixed stylesheet: bars grow, lines draw, slices and points
fade in. It is CSS only (no script, no SMIL), it plays only for readers who have not asked
their system for reduced motion, and the resting state is the true chart, so a viewer that
ignores the stylesheet still shows the right picture. Raster output is always still.

If your page has a content security policy, the inline SVG's `<style>` element needs
`style-src 'unsafe-inline'` (or a hash); a chart that is not animated has no stylesheet at
all.

## Charts described by someone else

A chart can be built from a nested array or JSON: a saved dashboard, a request body.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\Exception\ChartException;

try {
	$chart = Chart::fromJson(file_get_contents('php://input'));   // strict limits by default
	echo $chart->toSvg();
} catch (ChartException $e) {
	http_response_code(422);
	echo $e->getMessage();   // safe to show: messages never repeat the input
}
```

```json
{
	"type": "bar",
	"title": "Revenue by month",
	"categories": ["Jan", "Feb", "Mar"],
	"series": [
		{"name": "2025", "data": [12, 15, 9]},
		{"name": "Margin", "data": [3, 4, 2], "type": "line", "axis": "secondary", "color": "#d55e00"}
	],
	"yAxis": {"title": "Revenue", "format": {"prefix": "$", "compact": true}},
	"options": {"stacking": "stacked", "showValues": true},
	"animation": true
}
```

The keys of a chart are `type`, `width`, `height`, `title`, `subtitle`, `description`,
`theme`, `palette`, `background`, `fontFamily`, `fontSize`, `categories`, `series`,
`xAxis`, `yAxis`, `y2Axis`, `legend`, `annotations`, `options`, `animation`, `accuracy`
and `idPrefix`. `Chart::toArray()` writes the same form, and a chart read back from it
draws identically.

## Security

The library assumes that the data, the labels and, through `fromArray()`/`fromJson()`,
the whole chart description may be written by an attacker.

**What comes out is inert.** SVG is built from a fixed vocabulary of twelve elements
(`svg`, `title`, `desc`, `style`, `g`, `rect`, `line`, `circle`, `polygon`, `path`, `text`,
`clipPath`). There is no `script`, no `foreignObject`, no event-handler attribute, no
`href`, no `style` attribute, no entity declaration and no reference to anything outside
the document. The only stylesheet is a constant the library wrote; nothing from the input
reaches it.

**Text is cleaned, then escaped.** Every title, label and name is made valid UTF-8, has
control characters, XML-illegal characters and bidirectional-override characters removed,
and is escaped where it is written.

**Colours, fonts and numbers are parsed, not passed through.** A colour is parsed to red,
green, blue and opacity and written back as `#rrggbb`; a font stack must match a strict
pattern; every coordinate is a finite number, clamped and formatted independently of the
locale. Values must be finite and within a magnitude limit; `NAN`, `INF` and numeric
strings in odd notations are refused.

**Everything is bounded.** `Limits` caps the canvas size, raster pixels, series, points,
categories, text length, annotations, ticks, specification depth and size, and output
size. Limits are checked while data is being read, so an endless iterator is stopped, not
exhausted.

```php
use Belisoful\Charts\Limits;

Chart::of(ChartType::Line, Limits::strict());                       // for data from a request
Chart::fromJson($json, Limits::strict()->with(maxSeries: 8));       // tighter still
```

| | Default | `Limits::strict()` |
| --- | --- | --- |
| Canvas | 4096 × 4096 | 2000 × 2000 |
| Raster pixels | 16 M | 4 M |
| Series | 64 | 24 |
| Points per series / in all | 20 000 / 100 000 | 2 000 / 10 000 |
| Categories | 5 000 | 500 |
| Text length | 256 | 120 |
| Specification size / depth | 8 MiB / 8 | 1 MiB / 6 |
| Output size | 32 MiB | 8 MiB |

**A specification is data.** The reader refuses unknown keys and wrong types, and no key
names a file, a class, a function or a URL. Closures (axis formatters) and the font file
for raster output can be given only through the PHP API.

**Errors are predictable.** Everything the library throws implements
`Belisoful\Charts\Exception\ChartException`: `InvalidDataException` for input that is not
acceptable, `LimitExceededException` for input over a limit, `RenderException` when a
drawing cannot be produced. Messages describe the problem without repeating the input, so
they can be logged and shown.

The test suite renders every chart type with a list of injection payloads in every text
field and with extreme numbers in every value, parses each result, and checks every
element, attribute and attribute value against an allowlist. It also runs thousands of
random and mutated specifications, with every PHP warning treated as a failure.

To report a vulnerability, see [SECURITY.md](.github/SECURITY.md).

## Development

```bash
composer install
```

```bash
composer unittest
```

```bash
vendor/bin/phpstan analyse
```

```bash
vendor/bin/php-cs-fixer fix
```

[examples/gallery.php](examples/gallery.php) draws one of everything into a folder.

## Licence

BSD 3-Clause. See [LICENSE](LICENSE).
