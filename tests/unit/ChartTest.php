<?php

use Belisoful\Charts\Accuracy;
use Belisoful\Charts\Animation;
use Belisoful\Charts\Annotation;
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Data\Table;
use Belisoful\Charts\Exception\ChartException;
use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\ImageFormat;
use Belisoful\Charts\LegendPosition;
use Belisoful\Charts\Limits;
use Belisoful\Charts\ScaleType;
use Belisoful\Charts\Series;
use Belisoful\Charts\Stacking;
use Belisoful\Charts\Style\ColorRamp;
use Belisoful\Charts\Style\Palette;
use Belisoful\Charts\Style\Theme;
use Belisoful\Charts\Text\NumberFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ChartTest extends TestCase
{
	use ChartAssertions;

	public function testDefaults()
	{
		$chart = new Chart();
		$this->assertSame(ChartType::Line, $chart->getType());
		$this->assertSame([640, 400], [$chart->getWidth(), $chart->getHeight()]);
		$this->assertSame('', $chart->getTitle());
		$this->assertSame([], $chart->getSeries());
		$this->assertSame(LegendPosition::Bottom, $chart->getLegend());
		$this->assertNull($chart->getAnimation());
		$this->assertTrue($chart->getAccuracy()->zeroBaseline);
		$this->assertSame([], $chart->getWarnings());
		$this->assertSame(['type' => 'line', 'width' => 640, 'height' => 400, 'series' => []], $chart->toArray());
		$this->assertMatchesRegularExpression('/^chart\d+$/', $chart->getIdPrefix());
		$this->assertNotSame($chart->getIdPrefix(), (new Chart())->getIdPrefix());
		$small = new Chart(ChartType::Bar, new Limits(maxWidth: 100, maxHeight: 50));
		$this->assertSame([100, 50], [$small->getWidth(), $small->getHeight()]);
	}

	public function testSettersCleanAndKeepWhatTheyAreGiven()
	{
		$chart = Chart::of(ChartType::Bar)
			->setType(ChartType::Area)->setSize(800, 300)->setTitle(" A\ttitle ")->setSubtitle('sub')->setDescription('desc')
			->setTheme('dark')->setPalette(['#111', '#222'])->setBackground('#000')->setFontFamily('Inter, sans-serif')->setFontSize(11)
			->setCategories(['a', 2, 3.5, new \DateTimeImmutable('2026-01-02')])->setLegend(LegendPosition::Right)
			->setStacking(Stacking::Stacked)->setHorizontal(true)->setSmooth(true)->setStep(true)->setMarkers(false)->setShowValues(true)
			->setLineWidth(3)->setBarWidth(0.5)->setInnerRadius(0.4)->setStartAngle(45)->setMaxSlices(5)->setOtherLabel('Rest')->setBins(12)
			->setColorRamp('blues')->setWaterfallTotal(null)->setSparkline(true)->setResponsive(true)->setTooltips(false)->setIdPrefix('c-1')
			->setAnimation(new Animation(300, 10))->setAccuracy(Accuracy::none());
		$this->assertSame(ChartType::Area, $chart->getType());
		$this->assertSame('A title', $chart->getTitle());
		$this->assertSame('sub', $chart->getSubtitle());
		$this->assertSame('desc', $chart->getDescription());
		$this->assertSame('#000000', $chart->getTheme()->background->hex());
		$this->assertSame('#111111', $chart->getTheme()->palette->color(0)->hex());
		$this->assertSame('Inter, sans-serif', $chart->getTheme()->fontFamily);
		$this->assertSame(['a', '2', '3.5', '2026-01-02'], $chart->getCategories());
		$this->assertSame(Stacking::Stacked, $chart->getStacking());
		$this->assertTrue($chart->getHorizontal() && $chart->getSmooth() && $chart->getStep() && $chart->getShowValues() && $chart->getSparkline() && $chart->getResponsive());
		$this->assertFalse($chart->getMarkers());
		$this->assertFalse($chart->getTooltips());
		$this->assertSame([3.0, 0.5, 0.4, 45.0, 5, 'Rest', 12], [$chart->getLineWidth(), $chart->getBarWidth(), $chart->getInnerRadius(), $chart->getStartAngle(), $chart->getMaxSlices(), $chart->getOtherLabel(), $chart->getBins()]);
		$this->assertInstanceOf(ColorRamp::class, $chart->getColorRamp());
		$this->assertNull($chart->getWaterfallTotal());
		$this->assertSame('c-1', $chart->getIdPrefix());
		$this->assertSame(300, $chart->getAnimation()->duration);
		$this->assertFalse($chart->getAccuracy()->zeroBaseline);
		$this->assertNull($chart->setAnimation(false)->getAnimation());
		$this->assertSame(700, $chart->setAnimation(true)->getAnimation()->duration);
		$this->assertNull($chart->setColorRamp(null)->getColorRamp());
		$chart->setTheme(Theme::print())->setPalette(Palette::named('vivid'))->setPalette('pastel');
		$this->assertSame('#a1c9f4', $chart->getTheme()->palette->color(0)->hex());
		$this->assertInstanceOf(Limits::class, $chart->getLimits());
	}

	#[DataProvider('badSettings')]
	public function testSettersRefuseBadValues(\Closure $set)
	{
		$this->expectException(ChartException::class);
		$set(new Chart(ChartType::Bar, new Limits(maxWidth: 1000, maxHeight: 1000, maxCategories: 3, maxSeries: 2, maxPointsPerSeries: 4, maxTotalPoints: 6, maxTextLength: 10, maxAnnotations: 1)));
	}

	public static function badSettings(): array
	{
		return [
			'small' => [fn (Chart $c) => $c->setSize(10, 100)],
			'wide' => [fn (Chart $c) => $c->setSize(1001, 100)],
			'tall' => [fn (Chart $c) => $c->setSize(100, 1001)],
			'long title' => [fn (Chart $c) => $c->setTitle('a title too long')],
			'long description' => [fn (Chart $c) => $c->setDescription(str_repeat('x', 41))],
			'theme' => [fn (Chart $c) => $c->setTheme('nope')],
			'palette' => [fn (Chart $c) => $c->setPalette('nope')],
			'palette colours' => [fn (Chart $c) => $c->setPalette(['url(#x)'])],
			'background' => [fn (Chart $c) => $c->setBackground('javascript:alert(1)')],
			'font' => [fn (Chart $c) => $c->setFontFamily('a;b')],
			'font size' => [fn (Chart $c) => $c->setFontSize(100)],
			'categories' => [fn (Chart $c) => $c->setCategories(['a', 'b', 'c', 'd'])],
			'category type' => [fn (Chart $c) => $c->setCategories([['a']])],
			'category bool' => [fn (Chart $c) => $c->setCategories([true])],
			'category length' => [fn (Chart $c) => $c->setCategories(['a category too long'])],
			'series count' => [fn (Chart $c) => $c->addSeries('a', [1])->addSeries('b', [1])->addSeries('c', [1])],
			'series points' => [fn (Chart $c) => $c->addSeries('a', [1, 2, 3, 4, 5])],
			'series points from a generator' => [fn (Chart $c) => $c->addSeries('a', (fn () => yield from [1, 2, 3, 4, 5])())],
			'total points' => [fn (Chart $c) => $c->addSeries('a', [1, 2, 3, 4])->addSeries('b', [1, 2, 3])],
			'series built under looser limits' => [fn (Chart $c) => $c->addSeries(Series::of('a', [1, 2, 3, 4, 5]))],
			'series name built under looser limits' => [fn (Chart $c) => $c->addSeries(Series::of('a name too long', [1]))],
			'annotations' => [fn (Chart $c) => $c->addAnnotation(Annotation::line('y', 1))->addAnnotation(Annotation::line('y', 2))],
			'line width' => [fn (Chart $c) => $c->setLineWidth(0)],
			'bar width' => [fn (Chart $c) => $c->setBarWidth(2)],
			'inner radius' => [fn (Chart $c) => $c->setInnerRadius(1)],
			'start angle' => [fn (Chart $c) => $c->setStartAngle(NAN)],
			'max slices' => [fn (Chart $c) => $c->setMaxSlices(1)],
			'bins' => [fn (Chart $c) => $c->setBins(0)],
			'ramp' => [fn (Chart $c) => $c->setColorRamp('rainbow')],
			'id prefix' => [fn (Chart $c) => $c->setIdPrefix('1x')],
			'id prefix markup' => [fn (Chart $c) => $c->setIdPrefix('a"><script>')],
			'bind field' => [fn (Chart $c) => $c->bind([['a' => 1]], null, ['s' => ['a']])],
			'animation' => [fn (Chart $c) => $c->setAnimation(new Animation(1))],
			'axis range' => [fn (Chart $c) => $c->getYAxis()->setRange(5, 5)],
			'axis range type' => [fn (Chart $c) => $c->getYAxis()->setRange('abc', null)],
			'axis ticks' => [fn (Chart $c) => $c->getYAxis()->setTickCount(1)],
			'axis time format' => [fn (Chart $c) => $c->getXAxis()->setTimeFormat('<Y>')],
			'axis zone' => [fn (Chart $c) => $c->getXAxis()->setTimeZone('Mars/Olympus')],
			'axis zone path' => [fn (Chart $c) => $c->getXAxis()->setTimeZone('../../etc/passwd')],
			'axis title' => [fn (Chart $c) => $c->getXAxis()->setTitle('an axis title too long')],
			'annotation axis' => [fn (Chart $c) => Annotation::line('z', 1)],
			'annotation value' => [fn (Chart $c) => Annotation::line('y', null)],
			'annotation colour' => [fn (Chart $c) => Annotation::band('y', 1, 2, '', 'nope')],
			'accuracy name' => [fn (Chart $c) => (new Accuracy())->with(nope: true)],
			'scale' => [fn (Chart $c) => $c->toImage(ImageFormat::Png, null, 90, 9)],
		];
	}

	public function testAxis()
	{
		$axis = (new Chart())->getYAxis();
		$axis->setTitle('Y')->setScale(ScaleType::Log)->setRange('1', 100)->setVisible(false)->setGrid(false)->setTickCount(4)
			->setFormat(new NumberFormat(1))->setTimeFormat('Y')->setTimeZone('Europe/Paris')->setFormatter(fn (float $v): string => 'v');
		$this->assertSame(['Y', ScaleType::Log, 1.0, 100.0, false, false, 4, 'Y', 'Europe/Paris'], [$axis->getTitle(), $axis->getScale(), $axis->getMin(), $axis->getMax(), $axis->getVisible(), $axis->getGrid(), $axis->getTickCount(), $axis->getTimeFormat(), $axis->getTimeZone()]);
		$this->assertSame(1, $axis->getFormat()->decimals);
		$this->assertInstanceOf(\Closure::class, $axis->getFormatter());
		$this->assertSame(['title' => 'Y', 'scale' => 'log', 'min' => 1.0, 'max' => 100.0, 'visible' => false, 'grid' => false, 'tickCount' => 4, 'format' => ['decimals' => 1], 'timeFormat' => 'Y', 'timeZone' => 'Europe/Paris'], $axis->toArray());
		$axis->setRange(null, null)->setTickCount(null)->setTimeFormat(null)->setFormatter(null)->setRange('2026-01-01', new \DateTimeImmutable('2026-02-01'));
		$this->assertSame(1767225600.0, $axis->getMin());
		$this->assertNull($axis->getFormatter());
	}

	public function testAnnotations()
	{
		$line = Annotation::line('x', '2026-01-01', ' Launch ', 'red');
		$this->assertSame(['type' => 'line', 'axis' => 'x', 'value' => 1767225600.0, 'label' => 'Launch', 'color' => '#ff0000'], $line->toArray());
		$band = Annotation::band('y', 9, 3);
		$this->assertSame(['type' => 'band', 'axis' => 'y', 'from' => 3.0, 'to' => 9.0], $band->toArray());
		$this->assertSame([$line, $band], (new Chart())->addAnnotation($line)->addAnnotation($band)->getAnnotations());
	}

	public function testAddSeriesBuildsTheKindTheTypeTakes()
	{
		$kinds = [];
		foreach ([[ChartType::Bar, [1, 2]], [ChartType::Line, [[1, 2], [3, 4]]], [ChartType::Scatter, [[1, 2]]], [ChartType::Bubble, [[1, 2, 3]]], [ChartType::Candlestick, [[1, 2, 1, 2]]], [ChartType::BoxPlot, [[1, 2, 3, 4, 5]]]] as [$type, $data]) {
			$kinds[] = Chart::of($type)->addSeries('s', $data)->getSeries()[0]->getKind();
		}
		$this->assertSame([Series::Y, Series::XY, Series::XY, Series::XYZ, Series::OHLC, Series::BOX], $kinds);
		$this->assertSame([], Chart::of(ChartType::Bar)->addSeries('s')->getSeries()[0]->getPoints());
		$this->assertSame([], Chart::of(ChartType::Bar)->addSeries('s', [1])->clearSeries()->getSeries());
		$this->assertSame([1.0, 2.0], Chart::of(ChartType::Bar)->addSeries('s', new \ArrayIterator([1, 2]))->getSeries()[0]->getValues());
	}

	public function testBind()
	{
		$rows = [['m' => 'Jan', 'a' => 1, 'b' => 4], ['m' => 'Feb', 'a' => 2, 'b' => 5]];
		$chart = Chart::of(ChartType::Bar)->bind($rows, 'm', ['Alpha' => 'a', 'b']);
		$this->assertSame(['Jan', 'Feb'], $chart->getCategories());
		$this->assertSame(['Alpha', 'b'], array_map(fn (Series $s) => $s->getName(), $chart->getSeries()));
		$this->assertSame([4.0, 5.0], $chart->getSeries()[1]->getValues());
		$chart = Chart::of(ChartType::Bar)->setCategories(['x'])->bind(Table::fromRows($rows), null, ['a']);
		$this->assertSame(['x'], $chart->getCategories());
		$pivot = Chart::of(ChartType::Bar)->bindPivot([['q' => 'Q1', 'r' => 'N', 'v' => 1], ['q' => 'Q2', 'r' => 'S', 'v' => 2]], 'q', 'r', 'v');
		$this->assertSame(['Q1', 'Q2'], $pivot->getCategories());
		$this->assertCount(2, $pivot->getSeries());
		$points = Chart::of(ChartType::Scatter)->bindPoints('p', [['x' => 1, 'y' => 2, 's' => 3]], 'x', 'y')->bindPoints('q', [['x' => 1, 'y' => 2, 's' => 3]], 'x', 'y', 's');
		$this->assertSame([Series::XY, Series::XYZ], array_map(fn (Series $s) => $s->getKind(), $points->getSeries()));
	}

	public function testSparkline()
	{
		$chart = Chart::sparkline([1, 3, 2]);
		$this->assertTrue($chart->getSparkline());
		$this->assertSame([120, 32], [$chart->getWidth(), $chart->getHeight()]);
		$document = $this->assertSafeSvg($chart->toSvg());
		$this->assertSame(0, $this->svgCount($document, 'text'));
		$this->assertSame(1, $this->svgCount($document, 'path'));
	}

	public function testToArrayRoundTrips()
	{
		$chart = Chart::of(ChartType::Bar)->setSize(700, 350)->setTitle('T')->setSubtitle('S')->setDescription('D')->setTheme('dark')->setPalette(['#111', '#222'])
			->setBackground('#00000080')->setFontFamily('Inter')->setFontSize(10)->setCategories(['a', 'b'])->setLegend(LegendPosition::Top)
			->addSeries(Series::of('one', [1, null])->setType(ChartType::Line)->setColor('#f00')->setSecondaryAxis(true)->setDash([2, 2]))
			->addSeries('two', [3, 4])->addAnnotation(Annotation::line('y', 2, 'L', '#0f0'))->addAnnotation(Annotation::band('x', 0, 1))
			->setStacking(Stacking::Percent)->setHorizontal(true)->setSmooth(true)->setStep(true)->setMarkers(true)->setShowValues(true)->setLineWidth(1)
			->setBarWidth(0.4)->setInnerRadius(0.2)->setStartAngle(-30)->setMaxSlices(4)->setOtherLabel('O')->setBins(3)->setColorRamp('grays')
			->setWaterfallTotal(null)->setSparkline(true)->setResponsive(true)->setTooltips(false)->setAnimation(new Animation(200, 5))
			->setAccuracy((new Accuracy())->with(zeroBaseline: false, breakAtGaps: false));
		$chart->getXAxis()->setTitle('X')->setScale(ScaleType::Time)->setTimeZone('Asia/Tokyo')->setTimeFormat('H:i');
		$chart->getYAxis()->setRange(0, 10)->setFormat(new NumberFormat(1, ' ', ',', '$', 'k', true))->setGrid(false)->setTickCount(3);
		$chart->getY2Axis()->setVisible(false);
		$spec = $chart->toArray();
		$this->assertSame($spec, json_decode(json_encode($chart, JSON_PRESERVE_ZERO_FRACTION), true));
		$again = Chart::fromArray($spec, new Limits());
		$this->assertSame($spec, $again->toArray());
		$this->assertSame($chart->toSvg(), $again->setIdPrefix($chart->getIdPrefix())->toSvg());
		$custom = Chart::of(ChartType::Pie)->setTheme(Theme::print()->withFontSize(9))->addSeries('s', [1, 2]);
		$this->assertSame($custom->toArray(), Chart::fromArray($custom->toArray())->toArray());
		$this->assertSame('#00000000', $custom->toArray()['theme']['background']);
		$waterfall = Chart::of(ChartType::Waterfall)->setWaterfallTotal('Net')->addSeries('s', [1]);
		$this->assertSame('Net', Chart::fromArray($waterfall->toArray())->getWaterfallTotal());
		$box = Chart::of(ChartType::BoxPlot)->addSeries(Series::boxFromSamples('b', [[1, 2, 3, 4, 50]]));
		$this->assertSame([0 => [50.0]], Chart::fromArray($box->toArray())->getSeries()[0]->getOutliers());
	}

	public function testOutputFormats()
	{
		$chart = Chart::of(ChartType::Bar)->setTitle('Formats')->setDescription('A chart')->setCategories(['a', 'b'])->addSeries('s', [1, 2])->setIdPrefix('f');
		$svg = $chart->toSvg();
		$this->assertStringStartsWith('<svg xmlns="http://www.w3.org/2000/svg" width="640" height="400" viewBox="0 0 640 400" role="img"', $svg);
		$this->assertStringContainsString('aria-labelledby="f-title f-desc"', $svg);
		$this->assertStringContainsString('<title id="f-title">Formats</title><desc id="f-desc">A chart</desc>', $svg);
		$this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $chart->toSvg(true));
		$this->assertSame($chart->toSvg(true), $chart->toImage(ImageFormat::Svg));
		$this->assertStringStartsWith('data:image/svg+xml;base64,', $chart->toDataUri());
		$this->assertSame($chart->toSvg(true), base64_decode(substr($chart->toDataUri(), 26)));
		$responsive = $chart->setResponsive(true)->toSvg();
		$this->assertStringContainsString('width="100%" preserveAspectRatio="xMidYMid meet" viewBox="0 0 640 400"', $responsive);
		$this->assertSafeSvg($responsive);
		$untitled = Chart::of(ChartType::Bar)->setDescription('Only described')->addSeries('s', [1])->toSvg();
		$this->assertStringContainsString('>Only described</title>', $untitled);
		$this->assertStringNotContainsString('<desc', $untitled);
		$this->assertStringNotContainsString('aria-labelledby', Chart::of(ChartType::Bar)->toSvg());
	}

	public function testResponseHeaders()
	{
		$headers = ImageFormat::Svg->headers();
		$this->assertSame('image/svg+xml; charset=utf-8', $headers['Content-Type']);
		$this->assertSame('nosniff', $headers['X-Content-Type-Options']);
		$this->assertStringContainsString("default-src 'none'", $headers['Content-Security-Policy']);
		$this->assertSame(['Content-Type' => 'image/png', 'X-Content-Type-Options' => 'nosniff'], ImageFormat::Png->headers());
		$this->assertSame(['image/jpeg', 'image/webp', 'image/gif'], [ImageFormat::Jpeg->mimeType(), ImageFormat::Webp->mimeType(), ImageFormat::Gif->mimeType()]);
		$this->assertTrue(ImageFormat::Svg->isSupported());
	}

	public function testRenderRechecksTheLimits()
	{
		$chart = Chart::of(ChartType::Bar, new Limits(maxOutputBytes: 600))->setCategories(['a', 'b', 'c'])->addSeries('s', [1, 2, 3]);
		try {
			$chart->toSvg();
			$this->fail('expected a LimitExceededException');
		} catch (LimitExceededException $e) {
			$this->assertSame('maxOutputBytes', $e->getLimit());
		}
		$this->expectException(InvalidDataException::class);
		Chart::of(ChartType::Bar)->addSeries(Series::xy('p', [[1, 2]]))->toSvg();
	}
}
