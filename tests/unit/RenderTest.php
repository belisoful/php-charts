<?php

use Belisoful\Charts\Accuracy;
use Belisoful\Charts\Annotation;
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\LegendPosition;
use Belisoful\Charts\Limits;
use Belisoful\Charts\ScaleType;
use Belisoful\Charts\Series;
use Belisoful\Charts\Stacking;
use Belisoful\Charts\Text\NumberFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RenderTest extends TestCase
{
	use ChartAssertions;

	/**
	 * @return array<string, array{0: Chart}> one representative chart of every type
	 */
	public static function charts(): array
	{
		$months = ['Jan', 'Feb', 'Mar', 'Apr'];
		$ohlc = [[10, 14, 9, 13], [13, 15, 11, 12], null, [9, 12, 9, 11.5]];
		$make = static fn (ChartType $type): Chart => Chart::of($type)->setTitle($type->value)->setCategories($months);
		return [
			'line' => [$make(ChartType::Line)->addSeries('a', [3, null, 5, 2])->addSeries('b', [1, 4, 2, 6])],
			'line over x' => [Chart::of(ChartType::Line)->addSeries('a', [[0, 1], [2.5, 3], [10, 2]])],
			'area' => [$make(ChartType::Area)->addSeries('a', [3, 4, 5, 2])->addSeries('b', [1, null, 2, 6])],
			'bar' => [$make(ChartType::Bar)->addSeries('a', [3, -4, 5, 2])->addSeries('b', [1, 4, null, 6])],
			'scatter' => [Chart::of(ChartType::Scatter)->addSeries('a', [[1, 2], [3, 4], [5, 1]])->addSeries('b', [[2, 2], [4, 3]])],
			'bubble' => [Chart::of(ChartType::Bubble)->addSeries('a', [[1, 2, 10], [3, 4, 40], [5, 1, 0]])],
			'pie' => [$make(ChartType::Pie)->addSeries('a', [30, 20, 40, 10])],
			'donut' => [$make(ChartType::Donut)->addSeries('a', [30, 20, 40, 10])],
			'radar' => [$make(ChartType::Radar)->addSeries('a', [3, 4, 5, 2])->addSeries('b', [1, 4, null, 6])],
			'polar-area' => [$make(ChartType::PolarArea)->addSeries('a', [3, 4, 5, 2])],
			'candlestick' => [$make(ChartType::Candlestick)->addSeries('a', $ohlc)],
			'ohlc' => [$make(ChartType::Ohlc)->addSeries('a', $ohlc)],
			'boxplot' => [$make(ChartType::BoxPlot)->addSeries(Series::boxFromSamples('a', [[1, 2, 3, 4, 30], [2, 3, 4], [], [5, 6, 7, 8]]))->addSeries('b', [[1, 2, 3, 4, 5]])],
			'histogram' => [Chart::of(ChartType::Histogram)->addSeries('a', [1, 2, 2, 3, 3, 3, 4, 4, 5, 9])->addSeries('b', [2, 2, 6, 7])],
			'waterfall' => [$make(ChartType::Waterfall)->addSeries('a', [100, -30, null, 20])],
			'heatmap' => [$make(ChartType::Heatmap)->addSeries('r1', [1, 2, 3, 4])->addSeries('r2', [4, null, 2, 1])],
			'gauge' => [Chart::of(ChartType::Gauge)->addSeries('load', [72])->addAnnotation(Annotation::band('y', 80, 100, 'High', 'red'))],
			'funnel' => [$make(ChartType::Funnel)->addSeries('a', [100, 60, 30, 0])],
			'treemap' => [$make(ChartType::Treemap)->addSeries('a', [50, 30, 15, 5])],
		];
	}

	#[DataProvider('charts')]
	public function testEveryTypeRendersSafely(Chart $chart)
	{
		$document = $this->assertSafeSvg($chart->toSvg(true));
		$this->assertGreaterThan(3, $document->getElementsByTagName('*')->length);
		// The same chart, in every arrangement that changes how it is laid out.
		foreach ([LegendPosition::Top, LegendPosition::Left, LegendPosition::Right, LegendPosition::None] as $position) {
			$this->assertSafeSvg($chart->setLegend($position)->toSvg());
		}
		$chart->setLegend(LegendPosition::Bottom)->setShowValues(true)->setSmooth(true)->setAnimation(true)->setSubtitle('with everything on')->setTheme('dark');
		$chart->getXAxis()->setTitle('x axis');
		$chart->getYAxis()->setTitle('y axis');
		$document = $this->assertSafeSvg($chart->toSvg());
		$this->assertSame(1, $this->svgCount($document, 'style'));
		$this->assertSafeSvg($chart->setHorizontal(true)->setStacking(Stacking::Stacked)->setStep(true)->toSvg());
		$this->assertSafeSvg($chart->setStacking(Stacking::Percent)->setAccuracy(Accuracy::none())->toSvg());
		$this->assertSafeSvg($chart->setSparkline(true)->toSvg());
		// And at sizes with no room for anything.
		foreach ([[16, 16], [40, 300], [300, 40], [2000, 60]] as [$width, $height]) {
			$this->assertSafeSvg($chart->setSparkline(false)->setSize($width, $height)->toSvg());
		}
	}

	#[DataProvider('charts')]
	public function testEveryTypeRendersWithNoData(Chart $chart)
	{
		$empty = Chart::of($chart->getType())->setTitle('empty');
		$this->assertSafeSvg($empty->toSvg());
		$kind = $chart->getType()->dataKind();
		$nothing = match ($kind) {
			Series::Y => [null, null],
			default => [null],
		};
		$this->assertSafeSvg(Chart::of($chart->getType())->setCategories(['a', 'b', 'c'])->addSeries('gaps', $nothing)->toSvg());
		$this->assertSafeSvg(Chart::of($chart->getType())->setCategories(['a', 'b', 'c'])->addSeries('none', [])->toSvg());
		if ($kind === Series::Y) {
			$this->assertSafeSvg(Chart::of($chart->getType())->setCategories(['a', 'b', 'c'])->addSeries('zeros', [0, 0, 0])->toSvg());
			$this->assertSafeSvg(Chart::of($chart->getType())->setCategories(['a', 'b', 'c'])->addSeries('one', [5])->toSvg());
			$this->assertSafeSvg(Chart::of($chart->getType())->addSeries('negative', [-1, -2, -3])->toSvg());
		}
	}

	#[DataProvider('mismatches')]
	public function testDataThatDoesNotFitTheTypeIsRefused(Chart $chart)
	{
		$this->expectException(InvalidDataException::class);
		$chart->toSvg();
	}

	public static function mismatches(): array
	{
		$points = Series::xy('p', [[1, 2]]);
		$cases = [];
		foreach ([ChartType::Bar, ChartType::Pie, ChartType::Radar, ChartType::PolarArea, ChartType::Heatmap, ChartType::Gauge, ChartType::Funnel, ChartType::Treemap, ChartType::Histogram, ChartType::Waterfall, ChartType::Candlestick, ChartType::BoxPlot, ChartType::Bubble] as $type) {
			$cases[$type->value] = [Chart::of($type)->addSeries($points)];
		}
		$cases['scatter of prices'] = [Chart::of(ChartType::Scatter)->addSeries(Series::ohlc('o', [[1, 2, 1, 2]]))];
		$cases['mixed'] = [Chart::of(ChartType::Line)->addSeries($points)->addSeries(Series::of('c', [1, 2]))];
		$cases['radar of two'] = [Chart::of(ChartType::Radar)->addSeries('a', [1, 2])];
		return $cases;
	}

	public function testBarsAreMeasuredFromZero()
	{
		$chart = Chart::of(ChartType::Bar)->setCategories(['a', 'b'])->addSeries('s', [100, 104])->setIdPrefix('z');
		$texts = $this->svgTexts($this->assertSafeSvg($chart->toSvg()));
		$this->assertContains('0', $texts);
		$this->assertSame([], $chart->getWarnings());
		// A range that would cut the bars is not applied, and the chart says so.
		$chart->getYAxis()->setRange(98, null);
		$this->assertContains('0', $this->svgTexts($this->assertSafeSvg($chart->toSvg())));
		$this->assertStringContainsString('would cut bars', $chart->getWarnings()[0]);
		// Unless the correction is turned off; then the chart still says what that means.
		$chart->setAccuracy((new Accuracy())->with(zeroBaseline: false));
		$texts = $this->svgTexts($this->assertSafeSvg($chart->toSvg()));
		$this->assertNotContains('0', $texts);
		$this->assertContains('98', $texts);
		$this->assertStringContainsString('does not include zero', $chart->getWarnings()[0]);
		// A line is not a length, and may start wherever its data does.
		$line = Chart::of(ChartType::Line)->setCategories(['a', 'b'])->addSeries('s', [100, 104]);
		$this->assertNotContains('0', $this->svgTexts($this->assertSafeSvg($line->toSvg())));
		$this->assertSame([], $line->getWarnings());
	}

	public function testBubbleAreaIsProportionalToValue()
	{
		$radii = function (Chart $chart): array {
			$found = [];
			foreach ($this->assertSafeSvg($chart->toSvg())->getElementsByTagName('circle') as $circle) {
				$found[] = (float) $circle->getAttribute('r');
			}
			sort($found);
			return $found;
		};
		$chart = Chart::of(ChartType::Bubble)->addSeries('s', [[1, 1, 100], [2, 2, 400]]);
		[$small, $large] = $radii($chart);
		$this->assertEqualsWithDelta(2.0, $large / $small, 0.01, 'four times the value is twice the radius: four times the area');
		[$small, $large] = $radii($chart->setAccuracy((new Accuracy())->with(proportionalArea: false)));
		$this->assertEqualsWithDelta(4.0, $large / $small, 0.01);
		$negative = Chart::of(ChartType::Bubble)->addSeries('s', [[1, 1, 100], [2, 2, -5]]);
		$this->assertCount(1, $radii($negative));
		$this->assertStringContainsString('negative size', $negative->getWarnings()[0]);
	}

	public function testLinesBreakAtMissingValues()
	{
		$chart = Chart::of(ChartType::Line)->setCategories(['a', 'b', 'c', 'd', 'e', 'f'])->addSeries('s', [1, 2, null, 4, null, 6])->setMarkers(false);
		$document = $this->assertSafeSvg($chart->toSvg());
		$this->assertSame(1, $this->svgCount($document, 'path'), 'one line before the gap');
		$this->assertSame(2, $this->svgCount($document, 'circle'), 'the points cut off on both sides are marked, or they would vanish');
		$joined = $this->assertSafeSvg($chart->setAccuracy((new Accuracy())->with(breakAtGaps: false))->toSvg());
		$this->assertSame(1, $this->svgCount($joined, 'path'));
		$this->assertSame(0, $this->svgCount($joined, 'circle'));
		$this->assertSame(3, substr_count($joined->getElementsByTagName('path')->item(0)->getAttribute('d'), 'C'));
	}

	public function testSmoothLinesDoNotOvershootTheData()
	{
		$extent = function (Chart $chart): array {
			$document = $this->assertSafeSvg($chart->toSvg());
			preg_match_all('/-?\d+(?:\.\d+)?/', $document->getElementsByTagName('path')->item(0)->getAttribute('d'), $m);
			$ys = [];
			foreach (array_chunk(array_map(floatval(...), $m[0]), 2) as $pair) {
				$ys[] = $pair[1];
			}
			return [min($ys), max($ys)];
		};
		// A flat run, a jump, and another flat run: the classic case a spline rings on.
		$chart = Chart::of(ChartType::Line)->setCategories(['a', 'b', 'c', 'd', 'e', 'f'])->addSeries('s', [0, 0, 0, 10, 10, 10])->setMarkers(false)->setSmooth(true);
		$chart->getYAxis()->setRange(-5, 15);
		[$top, $bottom] = $extent($chart);
		$straight = $extent(Chart::fromArray($chart->toArray())->setSmooth(false));
		$this->assertEqualsWithDelta($straight[0], $top, 0.01, 'the curve never rises above the largest value');
		$this->assertEqualsWithDelta($straight[1], $bottom, 0.01, 'nor dips below the smallest');
		[$top, $bottom] = $extent($chart->setAccuracy((new Accuracy())->with(monotoneCurves: false)));
		$this->assertLessThan($straight[0] - 1, $top, 'a cardinal spline overshoots');
		$this->assertGreaterThan($straight[1] + 1, $bottom);
	}

	public function testPercentagesAddUpToOneHundred()
	{
		$percentages = function (Chart $chart): array {
			preg_match_all('/\((\d+)%\)/', implode(' ', $this->svgTexts($this->assertSafeSvg($chart->toSvg()))), $m);
			return array_map(intval(...), array_slice($m[1], 0, 3));
		};
		$chart = Chart::of(ChartType::Pie)->setCategories(['a', 'b', 'c'])->addSeries('s', [1, 1, 1])->setTooltips(false);
		$this->assertSame([34, 33, 33], $percentages($chart));
		$this->assertSame([33, 33, 33], $percentages($chart->setAccuracy((new Accuracy())->with(exactPercentages: false))));
		$stacked = Chart::of(ChartType::Bar)->setCategories(['a'])->addSeries('x', [1])->addSeries('y', [1])->addSeries('z', [1])->setStacking(Stacking::Percent)->setShowValues(true)->setTooltips(false);
		$this->assertSame(['34%', '33%', '33%'], array_values(array_filter($this->svgTexts($this->assertSafeSvg($stacked->toSvg())), fn (string $t) => str_ends_with($t, '%'))));
	}

	public function testSmallSlicesAreGrouped()
	{
		$chart = Chart::of(ChartType::Pie)->addSeries('s', range(1, 30))->setMaxSlices(5)->setTooltips(false)->setLegend(LegendPosition::None);
		$this->assertSame(5, $this->svgCount($this->assertSafeSvg($chart->toSvg()), 'path'));
		$this->assertStringContainsString('26 of the smallest slices were grouped', $chart->getWarnings()[0]);
		$this->assertSame(30, $this->svgCount($this->assertSafeSvg($chart->setAccuracy((new Accuracy())->with(groupSmallSlices: false))->toSvg()), 'path'));
		$negative = Chart::of(ChartType::Pie)->addSeries('s', [5, -3, 0, null, 2])->addSeries('ignored', [1]);
		$this->assertSame(2, $this->svgCount($this->assertSafeSvg($negative->setLegend(LegendPosition::None)->toSvg()), 'path'));
		$this->assertCount(2, $negative->getWarnings());
		$none = Chart::of(ChartType::Pie)->addSeries('s', [-1, 0]);
		$this->assertSafeSvg($none->toSvg());
		$this->assertContains('The chart has no positive values to show.', $none->getWarnings());
	}

	public function testALogarithmicAxisLeavesOutWhatItCannotPlace()
	{
		$chart = Chart::of(ChartType::Line)->addSeries('s', [1, 10, 0, -5, 1000]);
		$chart->getYAxis()->setScale(ScaleType::Log)->setRange(0, null);
		$document = $this->assertSafeSvg($chart->toSvg());
		$this->assertContains('1,000', $this->svgTexts($document));
		$warnings = implode(' ', $chart->getWarnings());
		$this->assertStringContainsString('2 value(s) are zero or negative', $warnings);
		$this->assertStringContainsString('cannot start at zero', $warnings);
		$bars = Chart::of(ChartType::Bar)->addSeries('s', [1, 10, 100]);
		$bars->getYAxis()->setScale(ScaleType::Log);
		$this->assertSafeSvg($bars->toSvg());
		$this->assertStringContainsString('no zero to be measured from', $bars->getWarnings()[0]);
		$points = Chart::of(ChartType::Scatter)->addSeries('s', [[0, 1], [10, 2], [100, 3]]);
		$points->getXAxis()->setScale(ScaleType::Log)->setRange(-1, null);
		$this->assertSafeSvg($points->toSvg());
		$this->assertCount(2, $points->getWarnings());
	}

	public function testTimeIsPlacedByItsTrueDistance()
	{
		$chart = Chart::of(ChartType::Scatter)->addSeries('s', [['2026-01-01', 1], ['2026-01-02', 2], ['2026-01-31', 3]])->setTooltips(false);
		$chart->getXAxis()->setScale(ScaleType::Time);
		$xs = [];
		foreach ($this->assertSafeSvg($chart->toSvg())->getElementsByTagName('circle') as $circle) {
			$xs[] = (float) $circle->getAttribute('cx');
		}
		$this->assertEqualsWithDelta(29.0, ($xs[2] - $xs[1]) / ($xs[1] - $xs[0]), 0.2, 'twenty-nine days is twenty-nine times as far as one');
		$far = Chart::of(ChartType::Line)->addSeries('s', [[1.0e15, 1], [2.0e15, 2]]);
		$far->getXAxis()->setScale(ScaleType::Time);
		$this->assertSafeSvg($far->toSvg());
		$this->assertStringContainsString('cannot be shown as dates', $far->getWarnings()[0]);
	}

	public function testSeriesOfPointsTakeDistinctMarkers()
	{
		$chart = Chart::of(ChartType::Scatter)->addSeries('a', [[1, 1]])->addSeries('b', [[2, 2]])->addSeries('c', [[3, 3]])->setLegend(LegendPosition::None);
		$document = $this->assertSafeSvg($chart->toSvg());
		$this->assertSame([1, 1, 1], [$this->svgCount($document, 'circle'), $this->svgCount($document, 'polygon'), $this->svgCount($document, 'rect') - 2], 'a circle, a diamond and, besides the background and the clip, a square');
		$same = $this->assertSafeSvg($chart->setAccuracy((new Accuracy())->with(distinctMarkers: false, translucentOverlap: false))->toSvg());
		$this->assertSame(3, $this->svgCount($same, 'circle'));
		$this->assertStringNotContainsString('fill-opacity', $chart->toSvg());
	}

	public function testOtherWarnings()
	{
		$two = Chart::of(ChartType::Line)->addSeries('a', [1, 2])->addSeries(Series::of('b', [100, 200])->setSecondaryAxis(true));
		$two->toSvg();
		$this->assertStringContainsString('two value axes', $two->getWarnings()[0]);
		$two->setHorizontal(true)->toSvg();
		$this->assertStringContainsString('one value axis', $two->getWarnings()[0]);
		$stack = Chart::of(ChartType::Area)->addSeries('a', [1, -2])->addSeries('b', [1, 2])->setStacking(Stacking::Stacked);
		$stack->toSvg();
		$this->assertStringContainsString('negative values', $stack->getWarnings()[0]);
		$gauge = Chart::of(ChartType::Gauge)->addSeries('g', [150, 3]);
		$gauge->toSvg();
		$this->assertCount(2, $gauge->getWarnings());
		$polar = Chart::of(ChartType::PolarArea)->addSeries('a', [1, -2, 3])->addSeries('b', [1]);
		$polar->toSvg();
		$this->assertCount(2, $polar->getWarnings());
		$waterfall = Chart::of(ChartType::Waterfall)->addSeries('a', [1])->addSeries('b', [1]);
		$waterfall->toSvg();
		$this->assertStringContainsString('first series', $waterfall->getWarnings()[0]);
		$annotated = Chart::of(ChartType::Line)->addSeries('a', [1, 2])->addAnnotation(Annotation::line('y', -5, 'below'))->addAnnotation(Annotation::line('y', 0));
		$annotated->getYAxis()->setScale(ScaleType::Log);
		$annotated->toSvg();
		$this->assertContains('An annotation has no place on its axis and was left out.', $annotated->getWarnings());
	}

	public function testHistogramBins()
	{
		$chart = Chart::of(ChartType::Histogram)->addSeries('s', [1, 1, 2, 2, 2, 3, 9])->setBins(4)->setShowValues(true)->setTooltips(false);
		$texts = $this->svgTexts($this->assertSafeSvg($chart->toSvg()));
		// Bins of width two from one to nine: 1 to 3 holds five, 3 to 5 one, and the last, which includes its upper edge, one.
		$this->assertSame(['5', '1', '1'], array_slice($texts, -3));
		$this->assertSafeSvg(Chart::of(ChartType::Histogram)->addSeries('s', [5, 5, 5])->toSvg());
		$this->assertSafeSvg(Chart::of(ChartType::Histogram)->addSeries('s', array_map(fn ($i) => sin($i) * 100, range(1, 2000)))->toSvg());
		$this->assertSafeSvg(Chart::of(ChartType::Histogram)->addSeries('s', [1.0e99, -1.0e99, 0])->toSvg());
	}

	public function testWaterfallRunsATotal()
	{
		$chart = Chart::of(ChartType::Waterfall)->setCategories(['Open', 'In', 'Out'])->addSeries('s', [100, 50, -30])->setShowValues(true)->setTooltips(false);
		$texts = $this->svgTexts($this->assertSafeSvg($chart->toSvg()));
		foreach (['+100', '+50', '-30', '120', 'Total', 'Increase', 'Decrease'] as $expected) {
			$this->assertContains($expected, $texts);
		}
		$this->assertNotContains('Total', $this->svgTexts($this->assertSafeSvg($chart->setWaterfallTotal(null)->toSvg())));
	}

	public function testFormattersAndFormats()
	{
		$chart = Chart::of(ChartType::Bar)->setCategories(['a'])->addSeries('s', [1500])->setShowValues(true);
		$chart->getYAxis()->setFormat(new NumberFormat(0, ',', '.', '$'));
		$this->assertContains('$1,500', $this->svgTexts($this->assertSafeSvg($chart->toSvg())));
		// What a formatter returns is text like any other: cleaned, cut to the limit and escaped.
		$chart->getYAxis()->setFormatter(fn (float $v): string => "<b>{$v}</b>\u{202E}\n" . str_repeat('x', 5000));
		$svg = $chart->toSvg();
		$document = $this->assertSafeSvg($svg);
		$this->assertStringNotContainsString('<b>', $svg);
		$this->assertStringNotContainsString("\u{202E}", $svg);
		foreach ($document->getElementsByTagName('text') as $text) {
			$this->assertLessThanOrEqual($chart->getLimits()->maxTextLength + 1, mb_strlen($text->textContent));
		}
		foreach ([ChartType::Radar, ChartType::Gauge, ChartType::PolarArea] as $type) {
			$other = Chart::of($type)->setCategories(['a', 'b', 'c'])->addSeries('s', [1, 2, 3]);
			$other->getYAxis()->setFormatter(fn (float $v): string => '<i>')->setVisible(false);
			$this->assertSafeSvg($other->toSvg());
		}
		$time = Chart::of(ChartType::Line)->addSeries('s', [[0, 1], [86400, 2]]);
		$time->getXAxis()->setScale(ScaleType::Time)->setFormatter(fn (float $v): string => 'T' . $v);
		$this->assertContains('T0', $this->svgTexts($this->assertSafeSvg($time->toSvg())));
	}

	public function testManyCategoriesAndLongLabelsStillFit()
	{
		$limits = new Limits();
		$labels = array_map(fn (int $i): string => "A rather long category label number {$i}", range(1, 400));
		foreach ([ChartType::Bar, ChartType::Line, ChartType::Heatmap, ChartType::Radar, ChartType::Pie, ChartType::Funnel, ChartType::Treemap, ChartType::Waterfall] as $type) {
			$chart = Chart::of($type, $limits)->setCategories($labels)->addSeries(str_repeat('n', 200), range(1, 400))->setTitle(str_repeat('Long title ', 20))->setSubtitle(str_repeat('s', 250));
			$document = $this->assertSafeSvg($chart->toSvg());
			$this->assertLessThan(2500, $this->svgCount($document, 'text'), 'labels are thinned, not all drawn');
			$this->assertSafeSvg($chart->setHorizontal(true)->setLegend(LegendPosition::Right)->toSvg());
		}
		$many = Chart::of(ChartType::Line);
		foreach (range(1, 60) as $i) {
			$many->addSeries("Series number {$i}", [$i, $i + 1]);
		}
		$this->assertContains('+', array_map(fn (string $t) => $t[0] ?? '', $this->svgTexts($this->assertSafeSvg($many->toSvg()))), 'the legend says how many entries it left out');
		$this->assertSafeSvg($many->setLegend(LegendPosition::Left)->toSvg());
	}

	public function testTooltipsAreDroppedFromVeryLargeCharts()
	{
		$chart = Chart::of(ChartType::Scatter)->addSeries('s', array_map(fn (int $i) => [$i, $i % 7], range(1, 2001)));
		$document = $this->assertSafeSvg($chart->toSvg());
		$this->assertSame(0, $this->svgCount($document, 'title'));
		$this->assertSame(2001, $this->svgCount($document, 'circle'));
	}
}
