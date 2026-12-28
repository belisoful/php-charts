# php-charts

Server-side charts for PHP. No runtime dependencies, no JavaScript, and built to be handed
data and chart descriptions that came from someone you do not trust.

<!-- examples:glance -->

| | | |
| :---: | :---: | :---: |
| <a href="#bars"><img src="docs/examples/bar.svg" width="260" alt="Bars"></a> | <a href="#stacked-bars"><img src="docs/examples/stacked.svg" width="260" alt="Stacked bars"></a> | <a href="#stacked-to-100--lying-down"><img src="docs/examples/percent.svg" width="260" alt="Stacked to 100 %, lying down"></a> |
| <a href="#lines"><img src="docs/examples/line.svg" width="260" alt="Lines"></a> | <a href="#stepped-lines"><img src="docs/examples/step.svg" width="260" alt="Stepped lines"></a> | <a href="#stacked-areas"><img src="docs/examples/area.svg" width="260" alt="Stacked areas"></a> |
| <a href="#bars-and-a-line-on-two-axes"><img src="docs/examples/combo.svg" width="260" alt="Bars and a line on two axes"></a> | <a href="#scatter"><img src="docs/examples/scatter.svg" width="260" alt="Scatter"></a> | <a href="#bubbles"><img src="docs/examples/bubble.svg" width="260" alt="Bubbles"></a> |
| <a href="#pie"><img src="docs/examples/pie.svg" width="260" alt="Pie"></a> | <a href="#donut"><img src="docs/examples/donut.svg" width="260" alt="Donut"></a> | <a href="#treemap"><img src="docs/examples/treemap.svg" width="260" alt="Treemap"></a> |
| <a href="#funnel"><img src="docs/examples/funnel.svg" width="260" alt="Funnel"></a> | <a href="#radar"><img src="docs/examples/radar.svg" width="260" alt="Radar"></a> | <a href="#polar-area"><img src="docs/examples/polar-area.svg" width="260" alt="Polar area"></a> |
| <a href="#gauge"><img src="docs/examples/gauge.svg" width="260" alt="Gauge"></a> | <a href="#histogram"><img src="docs/examples/histogram.svg" width="260" alt="Histogram"></a> | <a href="#box-plot"><img src="docs/examples/boxplot.svg" width="260" alt="Box plot"></a> |
| <a href="#candlestick"><img src="docs/examples/candlestick.svg" width="260" alt="Candlestick"></a> | <a href="#ohlc"><img src="docs/examples/ohlc.svg" width="260" alt="OHLC"></a> | <a href="#waterfall"><img src="docs/examples/waterfall.svg" width="260" alt="Waterfall"></a> |
| <a href="#heatmap"><img src="docs/examples/heatmap.svg" width="260" alt="Heatmap"></a> |  |  |

<!-- /examples:glance -->

Every picture on this page is the output of the code shown beside it: the examples are
files in [examples/charts](examples/charts), and the test suite fails if a picture or a
listing here is out of date.

- **Eighteen chart types**: line, area, bar, scatter, bubble, pie, donut, radar, polar area,
  candlestick, OHLC, box plot, histogram, waterfall, heatmap, gauge, funnel and treemap, plus
  sparklines and bar/line/area/scatter combinations on one or two value axes.
- **SVG first.** The output is a self-contained SVG document: no script, no event handlers,
  no links, nothing loaded from anywhere. It can be animated, with CSS only.
- **Raster when you need it**: PNG, JPEG, WebP, GIF and AVIF, drawn by whatever the PHP
  process has (the GD extension or ImageMagick), by a converter program you name, or by a
  rasterizer of your own behind one small interface.
- **Honest by default.** The well-known ways a chart misleads are corrected unless you turn
  the correction off, and the chart tells you what it left out.
- **Hostile input is the expected case.** Every size is bounded, every string is cleaned
  and escaped, every number is checked, and a chart specification from a request can
  describe a chart and nothing else.

Requires PHP 8.3 or later. Tested on PHP 8.3, 8.4, 8.5 and 8.6.

```bash
composer require belisoful/php-charts
```

**Contents:** [Drawing a chart](#drawing-a-chart) ·
[Chart types](#chart-types) ·
[Axes](#axes) ·
[Themes, palettes and animation](#themes-palettes-and-animation) ·
[Data](#data) ·
[Charts described by someone else](#charts-described-by-someone-else) ·
[Accuracy](#accuracy) ·
[Raster images](#raster-images) ·
[Security](#security) ·
[Development](#development)

## Drawing a chart

Build a chart with setters that chain, then ask for it in the form you need.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\ImageFormat;

$chart = Chart::of(ChartType::Bar)
	->setTitle('Revenue by month')
	->setCategories(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'])
	->addSeries('2025', [12, 15, 9, 22, 18, 25])
	->addSeries('2026', [14, 13, 16, 24, 21, 30]);

echo $chart->toSvg();                                     // inline, in a page
file_put_contents('revenue.svg', $chart->toSvg(true));    // a file, with the XML declaration
file_put_contents('revenue.png', $chart->toImage(ImageFormat::Png, scale: 2));
echo '<img src="' . $chart->toDataUri(ImageFormat::Png) . '" alt="Revenue by month">';
```

Served on its own, send the headers the format asks for. For SVG they include a content
security policy that confines the document:

```php
foreach (ImageFormat::Svg->headers() as $name => $value) {
	header("$name: $value");
}
echo $chart->toSvg(true);
```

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

Each example below is a whole file: it ends by returning the chart, which the page then
draws with `toSvg()`.

<!-- examples:types -->

### Bars, lines and areas

#### Bars

Two series side by side, with each value written on its bar.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Bar)
	->setTitle('Revenue by month')
	->setSubtitle('Thousands of dollars')
	->setCategories(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'])
	->addSeries('2025', [12, 15, 9, 22, 18, 25])
	->addSeries('2026', [14, 13, 16, 24, 21, 30])
	->setShowValues(true);
```

![Bars](docs/examples/bar.svg)

#### Stacked bars

Each bar is the sum of its series. A negative value stacks downward from zero.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Stacking;

return Chart::of(ChartType::Bar)
	->setTitle('Orders by channel')
	->setCategories(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'])
	->addSeries('Web', [12, 15, 9, 22, 18, 25])
	->addSeries('Stores', [14, 13, 11, 24, 21, 30])
	->addSeries('Returns', [-4, -3, -6, -4, -2, -3])
	->setStacking(Stacking::Stacked);
```

![Stacked bars](docs/examples/stacked.svg)

#### Stacked to 100 %, lying down

Every bar is the same length, so only the proportions are compared. The percentages on each bar add up to exactly 100.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Stacking;

return Chart::of(ChartType::Bar)
	->setTitle('Would you recommend us?')
	->setCategories(['North', 'South', 'East', 'West'])
	->addSeries('Yes', [42, 35, 29, 51])
	->addSeries('Not sure', [10, 12, 9, 7])
	->addSeries('No', [14, 23, 16, 8])
	->setStacking(Stacking::Percent)
	->setHorizontal(true)
	->setShowValues(true);
```

![Stacked to 100 %, lying down](docs/examples/percent.svg)

#### Lines

A missing value is a gap in the line, not a straight stroke across it. Reference lines and bands are annotations.

```php
use Belisoful\Charts\Annotation;
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Line)
	->setTitle('Response time')
	->setSubtitle('Milliseconds, weekly median')
	->setCategories(['W1', 'W2', 'W3', 'W4', 'W5', 'W6', 'W7', 'W8'])
	->addSeries('API', [310, 290, null, 420, 380, 300, 280, 260])
	->addSeries('Web', [450, 470, 440, 520, 610, 480, 430, 410])
	->setSmooth(true)
	->addAnnotation(Annotation::line('y', 500, 'Budget'))
	->addAnnotation(Annotation::band('y', 250, 350, 'Target'));
```

![Lines](docs/examples/line.svg)

#### Stepped lines

A value that holds until it changes is drawn as steps, not as a slope it never had.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Text\NumberFormat;

$chart = Chart::of(ChartType::Line)
	->setTitle('Interest rate')
	->setCategories(['2019', '2020', '2021', '2022', '2023', '2024', '2025', '2026'])
	->addSeries('Policy rate', [1.75, 0.25, 0.25, 4.25, 5.25, 4.5, 3.75, 3.5])
	->setStep(true)
	->setMarkers(false);
$chart->getYAxis()->setFormat(new NumberFormat(decimals: 2, suffix: '%'));

return $chart;
```

![Stepped lines](docs/examples/step.svg)

#### Stacked areas

Areas stacked on one another, smoothed without overshooting the data.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Stacking;

return Chart::of(ChartType::Area)
	->setTitle('Traffic by source')
	->setCategories(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug'])
	->addSeries('Search', [30, 34, 31, 42, 48, 45, 52, 60])
	->addSeries('Social', [12, 15, 22, 18, 25, 31, 28, 35])
	->addSeries('Direct', [8, 9, 9, 11, 10, 13, 15, 14])
	->setStacking(Stacking::Stacked)
	->setSmooth(true);
```

![Stacked areas](docs/examples/area.svg)

#### Bars and a line on two axes

A series can take a type of its own and be measured against a second value axis.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Series;
use Belisoful\Charts\Text\NumberFormat;

$chart = Chart::of(ChartType::Bar)
	->setTitle('Units sold and margin')
	->setCategories(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'])
	->addSeries('Units', [120, 150, 90, 220, 180, 250])
	->addSeries(Series::of('Margin', [12, 15, 9, 22, 18, 25])->setType(ChartType::Line)->setSecondaryAxis(true));
$chart->getYAxis()->setTitle('Units');
$chart->getY2Axis()->setTitle('Margin')->setFormat(new NumberFormat(suffix: '%'));

return $chart;
```

![Bars and a line on two axes](docs/examples/combo.svg)

### Points

#### Scatter

Points placed by two values. Each series gets its own marker shape as well as its own colour.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

$chart = Chart::of(ChartType::Scatter)
	->setTitle('Height and weight')
	->addSeries('Group A', [[152, 48], [158, 55], [161, 52], [165, 61], [168, 58], [171, 66], [174, 70], [178, 69], [181, 77], [185, 82]])
	->addSeries('Group B', [[150, 58], [155, 63], [160, 70], [163, 66], [167, 74], [170, 79], [173, 76], [177, 85], [180, 88], [184, 93]]);
$chart->getXAxis()->setTitle('Height (cm)');
$chart->getYAxis()->setTitle('Weight (kg)');

return $chart;
```

![Scatter](docs/examples/scatter.svg)

#### Bubbles

A third value sets the size of each point, by area.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

$chart = Chart::of(ChartType::Bubble)
	->setTitle('Markets')
	->setSubtitle('Bubble size is population')
	->addSeries('Countries', [[12, 62, 8], [24, 68, 31], [35, 74, 120], [48, 79, 45], [61, 82, 67], [75, 84, 9]]);
$chart->getXAxis()->setTitle('Income per person (thousands)');
$chart->getYAxis()->setTitle('Life expectancy');

return $chart;
```

![Bubbles](docs/examples/bubble.svg)

### Parts of a whole

#### Pie

Slices are labelled with percentages that add up to 100.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Pie)
	->setTitle('Browser share')
	->setCategories(['Chrome', 'Safari', 'Edge', 'Firefox', 'Other'])
	->addSeries('Share', [64.2, 18.9, 5.1, 3.4, 8.4])
	->setShowValues(true);
```

![Pie](docs/examples/pie.svg)

#### Donut

A pie with the middle taken out, where the total is written.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\LegendPosition;

return Chart::of(ChartType::Donut)
	->setTitle('Budget')
	->setCategories(['Rent', 'Food', 'Transport', 'Savings', 'Fun'])
	->addSeries('Spending', [1200, 600, 300, 500, 250])
	->setLegend(LegendPosition::Right);
```

![Donut](docs/examples/donut.svg)

#### Treemap

Parts of a whole as rectangles, each with an area in proportion to its value.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Treemap)
	->setTitle('Where the disk went')
	->setCategories(['Photos', 'Video', 'Music', 'Documents', 'Apps', 'System', 'Other'])
	->addSeries('Gigabytes', [120, 310, 45, 30, 85, 60, 18]);
```

![Treemap](docs/examples/treemap.svg)

#### Funnel

Stages of a process, each as wide as what is left.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Funnel)
	->setTitle('From visit to sale')
	->setCategories(['Visits', 'Sign-ups', 'Trials', 'Paid'])
	->addSeries('People', [5000, 1800, 600, 240]);
```

![Funnel](docs/examples/funnel.svg)

### Around a circle

#### Radar

Several measures of the same things, around a circle.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Radar)
	->setTitle('Two designs compared')
	->setCategories(['Speed', 'Power', 'Range', 'Agility', 'Armour', 'Cost'])
	->addSeries('Mark I', [6, 8, 5, 7, 4, 6])
	->addSeries('Mark II', [8, 6, 7, 5, 9, 4]);
```

![Radar](docs/examples/radar.svg)

#### Polar area

Equal angles, with the value in the area of each wedge.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::PolarArea)
	->setTitle('Wind by direction')
	->setCategories(['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'])
	->addSeries('Hours', [4, 2, 9, 6, 16, 12, 25, 8]);
```

![Polar area](docs/examples/polar-area.svg)

#### Gauge

One value against its range, with a band for the part of the range that matters.

```php
use Belisoful\Charts\Annotation;
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

$chart = Chart::of(ChartType::Gauge)
	->setTitle('Disk used')
	->addSeries('Percent', [72])
	->addAnnotation(Annotation::band('y', 85, 100, 'Nearly full', '#D55E00'));
$chart->getYAxis()->setRange(0, 100);

return $chart;
```

![Gauge](docs/examples/gauge.svg)

### Statistics and prices

#### Histogram

Given raw samples, the chart chooses the bins and counts what falls in each.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

// Three hundred made-up measurements, bunched around the middle.
$samples = array_map(fn (int $i): float => ($i * 37 % 101 + $i * 53 % 97 + $i * 71 % 89) / 3, range(1, 300));

$chart = Chart::of(ChartType::Histogram)
	->setTitle('Distribution of scores')
	->addSeries('Scores', $samples);
$chart->getYAxis()->setTitle('How many');

return $chart;
```

![Histogram](docs/examples/histogram.svg)

#### Box plot

Given raw samples, the chart works out the quartiles and the whiskers, and draws outliers as points.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Series;

return Chart::of(ChartType::BoxPlot)
	->setTitle('Build time by runner')
	->setCategories(['Linux', 'macOS', 'Windows'])
	->addSeries(Series::boxFromSamples('Minutes', [
		[4, 5, 5, 6, 6, 6, 7, 7, 8, 19],
		[6, 7, 8, 8, 9, 9, 10, 11, 12, 12],
		[9, 10, 12, 13, 13, 14, 15, 17, 18, 31],
	]));
```

![Box plot](docs/examples/boxplot.svg)

#### Candlestick

Open, high, low and close for each period. Rising and falling candles differ by fill as well as by colour.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Candlestick)
	->setTitle('ACME, daily')
	->setCategories(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Mon', 'Tue', 'Wed'])
	->addSeries('ACME', [
		[10, 14, 9, 13], [13, 15, 11, 12], [12, 13, 8, 9], [9, 12, 9, 11.5],
		[11.5, 16, 11, 15], [15, 17, 13.5, 14], [14, 14.5, 10, 11], [11, 15, 10.5, 14.5],
	]);
```

![Candlestick](docs/examples/candlestick.svg)

#### OHLC

The same prices as bars with a tick for the open and one for the close.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Ohlc)
	->setTitle('ACME, daily')
	->setCategories(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Mon', 'Tue', 'Wed'])
	->addSeries('ACME', [
		[10, 14, 9, 13], [13, 15, 11, 12], [12, 13, 8, 9], [9, 12, 9, 11.5],
		[11.5, 16, 11, 15], [15, 17, 13.5, 14], [14, 14.5, 10, 11], [11, 15, 10.5, 14.5],
	]);
```

![OHLC](docs/examples/ohlc.svg)

#### Waterfall

Each bar starts where the last one ended, and a total closes the run.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Waterfall)
	->setTitle('From revenue to profit')
	->setCategories(['Revenue', 'Services', 'Returns', 'Costs', 'Tax'])
	->addSeries('Change', [100, 60, -15, -70, -20])
	->setWaterfallTotal('Profit')
	->setShowValues(true);
```

![Waterfall](docs/examples/waterfall.svg)

### Grids and small charts

#### Heatmap

Each series is a row. A missing value is an empty cell, not a zero.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Heatmap)
	->setTitle('Visitors by hour')
	->setCategories(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])
	->addSeries('Morning', [12, 14, 16, 13, 18, 6, 4])
	->addSeries('Noon', [25, 29, 32, 27, 34, 16, 11])
	->addSeries('Evening', [13, 16, null, 15, 21, 29, 17])
	->setColorRamp('blues')
	->setShowValues(true);
```

![Heatmap](docs/examples/heatmap.svg)

#### Sparkline

A chart small enough to sit in a line of text or a table cell: no axes, no title, no legend.

```php
use Belisoful\Charts\Chart;

return Chart::sparkline([3, 5, 4, 8, 6, 9, 12, 10, 14, 13], 160, 40);
```

![Sparkline](docs/examples/sparkline.svg)

<!-- /examples:types -->

## Axes

Each chart has an x axis, a y axis and, when a series asks for it, a second y axis
(`getXAxis()`, `getYAxis()`, `getY2Axis()`). An axis has a title, a scale (linear,
logarithmic or time), a range, a grid, a tick count, a number format (decimals,
separators, prefix, suffix, compact K/M/B), a time format and time zone, and, from PHP
only, a formatter closure.

<!-- examples:axes -->

### A time axis

Points are placed by how far apart they really are, so the eleven days nobody measured show as a gap in the spacing.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\ScaleType;

$chart = Chart::of(ChartType::Line)
	->setTitle('Temperature')
	->addSeries('Outside', [
		['2026-01-01', 4.5], ['2026-01-02', 6.1], ['2026-01-03', 5.2], ['2026-01-05', 2.0],
		['2026-01-16', -3.5], ['2026-01-17', -1.0], ['2026-01-19', 3.4], [new DateTimeImmutable('2026-01-23'), 7.8],
	]);
$chart->getXAxis()->setScale(ScaleType::Time);
$chart->getYAxis()->setTitle('°C');

return $chart;
```

![A time axis](docs/examples/time.svg)

### A logarithmic axis

Each step up the axis is ten times the last. A log axis has no place for zero, so that point is left out and the chart says so.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\ScaleType;
use Belisoful\Charts\Text\NumberFormat;

$chart = Chart::of(ChartType::Line)
	->setTitle('Users')
	->setCategories(['2021', '2022', '2023', '2024', '2025', '2026'])
	->addSeries('Accounts', [0, 120, 1500, 9000, 85000, 640000]);
$chart->getYAxis()->setScale(ScaleType::Log)->setFormat(new NumberFormat(compact: true));

// $chart->getWarnings() after drawing:
// "1 value(s) are zero or negative and have no place on a logarithmic axis; they were left out."

return $chart;
```

![A logarithmic axis](docs/examples/log.svg)

<!-- /examples:axes -->

## Themes, palettes and animation

<!-- examples:look -->

### Themes and palettes

Three themes (`light`, `dark`, `print`) and five palettes (`okabe-ito`, `tableau`, `pastel`, `vivid`, `grayscale`), or colours of your own.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Line)
	->setTitle('Sessions')
	->setCategories(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])
	->addSeries('This week', [320, 410, 380, 460, 520, 300, 260])
	->addSeries('Last week', [300, 360, 400, 410, 470, 340, 250])
	->setSmooth(true)
	->setTheme('dark')
	->setPalette(['#56B4E9', '#F0E442']);
```

![Themes and palettes](docs/examples/theme-dark.svg)

### Animation

Bars grow, lines draw themselves, slices and points fade in. It is CSS inside the SVG: no script. Reload the page to see it play.

```php
use Belisoful\Charts\Animation;
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Series;

return Chart::of(ChartType::Bar)
	->setTitle('Sign-ups')
	->setCategories(['Mon', 'Tue', 'Wed', 'Thu', 'Fri'])
	->addSeries('New', [34, 41, 38, 52, 61])
	->addSeries(Series::of('Seven-day average', [36, 38, 40, 44, 49])->setType(ChartType::Line))
	->setAnimation(new Animation(duration: 900, stagger: 80));
```

![Animation](docs/examples/animation.svg)

<!-- /examples:look -->

An animated SVG carries one fixed stylesheet. It plays only for readers who have not asked
their system for reduced motion, and the resting state is the true chart, so a viewer that
ignores the stylesheet still shows the right picture. Raster output is always still.
`setAnimation(true)` uses the default timing.

If your page has a content security policy, the inline SVG's `<style>` element needs
`style-src 'unsafe-inline'` (or a hash); a chart that is not animated has no stylesheet at
all.

Also on `Chart`: `setSize()`, `setSubtitle()`, `setDescription()`, `setBackground()`,
`setFontFamily()`, `setFontSize()`, `setLegend()`, `setMarkers()`, `setLineWidth()`,
`setBarWidth()`, `setInnerRadius()`, `setStartAngle()`, `setMaxSlices()`, `setBins()`,
`setColorRamp()`, `setResponsive()` and `setTooltips()`. A `Series` can set its own type,
colour, axis, smoothing, steps, markers, line width and dashes.

## Data

Anything that can be looped over works; nothing in the library is tied to a framework.
Rows may be arrays, `ArrayAccess` or objects with public properties. Values may be
numbers, numeric strings, `null` (a gap) and, on a time axis, `DateTimeInterface` or
ISO 8601 text. Anything else is refused with an `InvalidDataException`.

<!-- examples:data -->

### Rows

Rows from a query, a generator or anything else that can be looped over: name the column of labels and the column of each series.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

// What $pdo->query('SELECT month, units, returns FROM sales') would give.
$rows = [
	['month' => 'Jan', 'units' => 120, 'returns' => 8],
	['month' => 'Feb', 'units' => 150, 'returns' => 11],
	['month' => 'Mar', 'units' => 90, 'returns' => 14],
	['month' => 'Apr', 'units' => 220, 'returns' => 9],
];

return Chart::of(ChartType::Bar)
	->setTitle('Sales')
	->bind($rows, 'month', ['Units' => 'units', 'Returns' => 'returns']);
```

![Rows](docs/examples/data-rows.svg)

### One row per observation

"Long" data, with one row for each measurement: a series is made for every name found in a column.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

$rows = [
	['month' => 'Jan', 'region' => 'North', 'units' => 40],
	['month' => 'Jan', 'region' => 'South', 'units' => 55],
	['month' => 'Feb', 'region' => 'North', 'units' => 62],
	['month' => 'Feb', 'region' => 'South', 'units' => 48],
	['month' => 'Mar', 'region' => 'North', 'units' => 71],
	['month' => 'Mar', 'region' => 'South', 'units' => 66],
];

return Chart::of(ChartType::Line)
	->setTitle('Units by region')
	->bindPivot($rows, category: 'month', series: 'region', value: 'units');
```

![One row per observation](docs/examples/data-pivot.svg)

### Points from rows

For scatter and bubble charts, name the columns that hold x, y and, for bubbles, the size.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

$rows = [
	['city' => 'Avon', 'rent' => 900, 'salary' => 31, 'people' => 40],
	['city' => 'Brill', 'rent' => 1400, 'salary' => 42, 'people' => 210],
	['city' => 'Corby', 'rent' => 1100, 'salary' => 36, 'people' => 95],
	['city' => 'Dale', 'rent' => 2100, 'salary' => 58, 'people' => 640],
	['city' => 'Esk', 'rent' => 1700, 'salary' => 47, 'people' => 330],
];

$chart = Chart::of(ChartType::Bubble)
	->setTitle('Rent, salary and size of five towns')
	->bindPoints('Towns', $rows, x: 'rent', y: 'salary', size: 'people');
$chart->getXAxis()->setTitle('Monthly rent');
$chart->getYAxis()->setTitle('Salary (thousands)');

return $chart;
```

![Points from rows](docs/examples/data-points.svg)

### CSV

CSV text is read into a table first, with the same limits as any other data.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Data\Table;

$csv = <<<CSV
	quarter,hardware,software,services
	Q1,210,340,120
	Q2,190,380,150
	Q3,240,410,170
	Q4,300,450,210
	CSV;

return Chart::of(ChartType::Area)
	->setTitle('Revenue by line of business')
	->bind(Table::fromCsv($csv), 'quarter', ['Hardware' => 'hardware', 'Software' => 'software', 'Services' => 'services']);
```

![CSV](docs/examples/data-csv.svg)

<!-- /examples:data -->

## Charts described by someone else

A chart can be built from a nested array or from JSON.

<!-- examples:spec -->

### A chart described in JSON

A saved dashboard or a request body. The reader refuses anything it does not know, and nothing in a description can name a file, a class, a function or an address.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\Limits;

$json = <<<JSON
	{
		"type": "bar",
		"title": "Revenue and margin",
		"categories": ["Jan", "Feb", "Mar", "Apr"],
		"series": [
			{"name": "Revenue", "data": [12000, 15000, 9000, 22000]},
			{"name": "Margin", "data": [3100, 4200, 1800, 6400], "type": "line", "color": "#d55e00"}
		],
		"yAxis": {"format": {"prefix": "$", "compact": true}},
		"options": {"showValues": true}
	}
	JSON;

return Chart::fromJson($json, Limits::strict());
```

![A chart described in JSON](docs/examples/spec-json.svg)

<!-- /examples:spec -->

In a request handler:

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

The keys of a chart are `type`, `width`, `height`, `title`, `subtitle`, `description`,
`theme`, `palette`, `background`, `fontFamily`, `fontSize`, `categories`, `series`,
`xAxis`, `yAxis`, `y2Axis`, `legend`, `annotations`, `options`, `animation`, `accuracy`
and `idPrefix`. `Chart::toArray()` writes the same form, and a chart read back from it
draws identically.

## Accuracy

Charting tools have defaults that make data look like something it is not. php-charts
corrects them unless you ask it not to, with one switch per correction:

```php
use Belisoful\Charts\Accuracy;

$chart->setAccuracy((new Accuracy())->with(zeroBaseline: false));   // one off
$chart->setAccuracy(Accuracy::none());                               // all off
```

Each correction is shown below as the library draws the chart, and beside it as the same
chart comes out with that one correction switched off.

<!-- examples:accuracy -->

### Bars start at zero

A bar that does not start at zero exaggerates every difference. Here an axis from 95 to 105 was asked for; the bars are measured from zero all the same, and the chart reports that it overrode the range.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

$chart = Chart::of(ChartType::Bar)
	->setSize(380, 266)
	->setTitle('Output per shift')
	->setCategories(['Early', 'Day', 'Late', 'Night'])
	->addSeries('Units', [98, 101, 97, 103]);
$chart->getYAxis()->setRange(95, 105);

return $chart;
```

| As drawn | With `zeroBaseline: false` |
| --- | --- |
| ![Bars start at zero](docs/examples/accuracy-zero-baseline.svg) | ![The same chart without the correction](docs/examples/accuracy-zero-baseline.off.svg) |

### Bubbles are sized by area

Scale a bubble's radius by its value and a value twice as large looks four times as large. The three bubbles here stand for 10, 20 and 40.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Bubble)
	->setSize(380, 266)
	->setTitle('10, 20 and 40')
	->addSeries('Size', [[1, 1, 10], [2, 1, 20], [3, 1, 40]]);
```

| As drawn | With `proportionalArea: false` |
| --- | --- |
| ![Bubbles are sized by area](docs/examples/accuracy-proportional-area.svg) | ![The same chart without the correction](docs/examples/accuracy-proportional-area.off.svg) |

### Lines break at gaps

A line drawn straight across a missing value invents a measurement nobody took.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Line)
	->setSize(380, 266)
	->setTitle('Sensor readings')
	->setCategories(['1', '2', '3', '4', '5', '6', '7', '8'])
	->addSeries('Reading', [4, 6, 5, null, null, 9, 8, 10]);
```

| As drawn | With `breakAtGaps: false` |
| --- | --- |
| ![Lines break at gaps](docs/examples/accuracy-break-at-gaps.svg) | ![The same chart without the correction](docs/examples/accuracy-break-at-gaps.off.svg) |

### Smooth lines stay within the data

An ordinary spline overshoots: it dips below and rises above values that were never measured. Monotone smoothing does not.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Line)
	->setSize(380, 266)
	->setTitle('Stock on hand')
	->setCategories(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])
	->addSeries('Items', [0, 0, 0, 90, 100, 100, 100])
	->setSmooth(true);
```

| As drawn | With `monotoneCurves: false` |
| --- | --- |
| ![Smooth lines stay within the data](docs/examples/accuracy-monotone-curves.svg) | ![The same chart without the correction](docs/examples/accuracy-monotone-curves.off.svg) |

### Percentages add up to 100

Three equal thirds, each rounded on its own, come to 99 %. The remainder is given to the slices that were rounded down the most.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Pie)
	->setSize(380, 266)
	->setTitle('Three equal shares')
	->setCategories(['One', 'Two', 'Three'])
	->addSeries('Share', [1, 1, 1])
	->setShowValues(true);
```

| As drawn | With `exactPercentages: false` |
| --- | --- |
| ![Percentages add up to 100](docs/examples/accuracy-exact-percentages.svg) | ![The same chart without the correction](docs/examples/accuracy-exact-percentages.off.svg) |

### Small slices are grouped

A pie with a dozen slivers cannot be read. The smallest slices fold into one, labelled "Other".

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Pie)
	->setSize(380, 266)
	->setTitle('Votes')
	->setCategories(['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'])
	->addSeries('Votes', [340, 280, 150, 90, 12, 11, 9, 8, 7, 6, 5, 4])
	->setMaxSlices(5);
```

| As drawn | With `groupSmallSlices: false` |
| --- | --- |
| ![Small slices are grouped](docs/examples/accuracy-group-small-slices.svg) | ![The same chart without the correction](docs/examples/accuracy-group-small-slices.off.svg) |

### Series differ by shape as well as colour

Series told apart by colour alone are lost in print and to colour-blind readers.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

return Chart::of(ChartType::Scatter)
	->setSize(380, 266)
	->setTitle('Three groups')
	->setPalette('grayscale')
	->addSeries('A', [[1, 2], [2, 3], [3, 2.5], [4, 4]])
	->addSeries('B', [[1, 4], [2, 4.5], [3, 5.5], [4, 6]])
	->addSeries('C', [[1, 6.5], [2, 7], [3, 7.5], [4, 9]]);
```

| As drawn | With `distinctMarkers: false` |
| --- | --- |
| ![Series differ by shape as well as colour](docs/examples/accuracy-distinct-markers.svg) | ![The same chart without the correction](docs/examples/accuracy-distinct-markers.off.svg) |

### Overlapping marks show through

Opaque marks hide what is underneath them. Marks that can overlap are drawn translucent, so a crowd looks like a crowd.

```php
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

// Two hundred points, most of them near the middle.
$points = array_map(fn (int $i): array => [($i * 37 % 101 + $i * 53 % 97) / 2, ($i * 71 % 89 + $i * 29 % 83) / 2], range(1, 200));

return Chart::of(ChartType::Scatter)
	->setSize(380, 266)
	->setTitle('Two hundred points')
	->addSeries('Points', $points);
```

| As drawn | With `translucentOverlap: false` |
| --- | --- |
| ![Overlapping marks show through](docs/examples/accuracy-translucent-overlap.svg) | ![The same chart without the correction](docs/examples/accuracy-translucent-overlap.off.svg) |

<!-- /examples:accuracy -->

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
	error_log($warning);   // "8 of the smallest slices were grouped into one."
}
```

## Raster images

`toImage()` and `toDataUri()` write PNG, JPEG, WebP, GIF and AVIF. The drawing is done by a
**rasterizer**, and the library picks one from what the PHP process has loaded: the GD
extension first, then ImageMagick (the Imagick extension). Nothing needs configuring.

```php
use Belisoful\Charts\ImageFormat;
use Belisoful\Charts\Raster\ImagickRasterizer;
use Belisoful\Charts\Raster\Rasterizers;

$png = $chart->toImage(ImageFormat::Png);                       // with whatever this PHP has
$png = $chart->toImage(ImageFormat::Png, scale: 2);             // twice the pixels, for dense screens
$webp = $chart->toImage(ImageFormat::Webp, quality: 80);
$png = $chart->toImage(ImageFormat::Png, '/srv/fonts/Inter.ttf');                   // in your own font
$png = $chart->toImage(ImageFormat::Png, rasterizer: new ImagickRasterizer());      // with one in particular

Rasterizers::prefer(new ImagickRasterizer());   // from now on, try ImageMagick first
ImageFormat::Avif->isSupported();               // can anything here write AVIF?
```

The same chart, the first of the examples above, drawn at twice its size by each:

| `GdRasterizer` | `ImagickRasterizer` |
| --- | --- |
| <img src="docs/examples/raster-gd.png" width="380" alt="The bar chart drawn by GD"> | <img src="docs/examples/raster-imagick.png" width="380" alt="The bar chart drawn by ImageMagick"> |

| Rasterizer | Needs | Writes | How it draws |
| --- | --- | --- | --- |
| `GdRasterizer` | ext-gd | what that GD was built with: PNG, JPEG, WebP, GIF, AVIF | Shapes on an enlarged canvas that is scaled down to smooth them; text at its true size. |
| `ImagickRasterizer` | ext-imagick | what that ImageMagick was built with | ImageMagick's vector drawing calls. It is never given a document to parse. |
| `CommandRasterizer` | `proc_open` and a converter program | what the program writes (`rsvg-convert`: PNG) | The chart's SVG goes to the program's standard input; the image is read from its output. |
| your own | | | Anything that implements `Rasterizer`. |

**Fonts.** A rasterizer draws text with the font file you pass. Without one, GD and
ImageMagick use a sans-serif font the operating system installed (DejaVu Sans, Liberation
Sans, Noto Sans or Arial, looked for in a fixed list of places); failing that, GD falls
back to its built-in fonts, which cover ASCII only, and ImageMagick to its default font.
Pass a font file that covers your script when labels are not in Latin letters. A converter
program chooses fonts itself, from the chart's font family.

**A converter program** is never used unless you say so, because starting a program is
yours to decide:

```php
use Belisoful\Charts\Raster\CommandRasterizer;

$png = $chart->toImage(ImageFormat::Png, rasterizer: CommandRasterizer::rsvgConvert());

// Or any program that reads SVG on standard input and writes an image on standard output:
$converter = new CommandRasterizer(
	'my-converter',
	['/opt/tools/svg2png', '--format={format}', '--width={width}', '--height={height}'],
	[ImageFormat::Png],
	timeout: 5.0,
);
```

The program must be an absolute path and is started directly, never through a shell. Its
arguments are fixed when the rasterizer is made; only `{format}`, `{width}` and `{height}`
vary, and they become the format's name and two whole numbers. It inherits no environment,
is stopped when its time is up, and its output is read only up to the output limit.

**Your own rasterizer** implements four methods. It is handed a `RasterJob`, and either
draws the chart on a canvas of its own (`$job->draw($canvas)`) or works from the still SVG
(`$job->svg()`). This one keeps finished images in a folder and leaves the drawing to
another:

```php
use Belisoful\Charts\ImageFormat;
use Belisoful\Charts\Raster\RasterJob;
use Belisoful\Charts\Raster\Rasterizer;

final class CachedRasterizer implements Rasterizer
{
	public function __construct(private Rasterizer $inner, private string $directory)
	{
	}

	public function name(): string
	{
		return 'cached-' . $this->inner->name();
	}

	public function isAvailable(): bool
	{
		return $this->inner->isAvailable() && is_writable($this->directory);
	}

	public function supports(ImageFormat $format): bool
	{
		return $this->isAvailable() && $this->inner->supports($format);
	}

	public function rasterize(RasterJob $job): string
	{
		$key = hash('sha256', $job->svg() . '|' . $job->scale . '|' . $job->quality . '|' . $job->fontFile);
		$file = $this->directory . '/' . $key . '.' . $job->format->value;
		if (!is_file($file)) {
			file_put_contents($file, $this->inner->rasterize($job));
		}
		return (string) file_get_contents($file);
	}
}

Rasterizers::prefer(new CachedRasterizer(Rasterizers::choose(ImageFormat::Png), '/var/cache/charts'));
```

Whatever drew it, the result is checked before you get it: it must carry the signature of
the format you asked for and fit the output limit, or `toImage()` throws a
`RenderException` or a `LimitExceededException`.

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
names a file, a class, a function or a URL. Closures (axis formatters), the font file and
the rasterizer can be given only through the PHP API.

**A rasterizer is a pen, not a reader.** GD and ImageMagick are given shapes as numbers,
colours from a parsed value and text to draw; neither is ever handed a document to parse
or a file name from a chart. Some releases of ImageMagick take a label that starts with
`@` to mean "the contents of this file" and read `%` as the start of an expression; labels
are made literal before ImageMagick sees them, and the test suite draws a chart whose
labels name a real file to prove nothing is read. A converter program is opt-in, gets no
shell, no chart text in its arguments and no environment, and has a time limit. What any
rasterizer returns must be an image of the format asked for.

**Errors are predictable.** Everything the library throws implements
`Belisoful\Charts\Exception\ChartException`: `InvalidDataException` for input that is not
acceptable, `LimitExceededException` for input over a limit, `RenderException` when a
drawing cannot be produced. Messages describe the problem without repeating the input, so
they can be logged and shown.

The test suite renders every chart type with a list of injection payloads in every text
field and with extreme numbers in every value, parses each result, and checks every
element, attribute and attribute value against an allowlist. It draws the same hostile
text through every rasterizer the PHP running the tests has. It also runs thousands of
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

After changing an example in [examples/charts](examples/charts), or anything that changes
how a chart is drawn, redraw the pictures and the listings on this page:

```bash
php examples/build.php
```

[examples/gallery.php](examples/gallery.php) draws one of everything into a folder, as SVG
and with each rasterizer this PHP has.

## Licence

BSD 3-Clause. See [LICENSE](LICENSE).
