<?php

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Exception\ChartException;
use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\LegendPosition;
use Belisoful\Charts\Limits;
use Belisoful\Charts\Series;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SpecReaderTest extends TestCase
{
	use ChartAssertions;

	public function testReadsAFullSpecification()
	{
		$json = <<<'JSON'
			{
				"type": "bar", "width": 500, "height": 300, "title": "Sales", "subtitle": 2026, "description": "By region",
				"theme": {"background": "#fafafa", "grid": "#ddd"}, "palette": ["#0072B2", "orange"], "fontFamily": "Georgia, serif", "fontSize": 11,
				"idPrefix": "sales", "categories": ["North", "South", 3],
				"series": [
					{"name": "Units", "data": [1, "2.5", null], "color": "navy"},
					{"name": "Trend", "type": "line", "data": [3, 2, 1], "axis": "secondary", "smooth": true, "step": 0, "markers": "true", "lineWidth": 1.5, "dash": [4, 2]}
				],
				"xAxis": {"title": "Region", "visible": true, "grid": false},
				"yAxis": {"title": "Units", "scale": "linear", "min": 0, "max": "10", "tickCount": 5, "format": {"decimals": 1, "thousands": " ", "decimal": ",", "prefix": "~", "suffix": " u", "compact": false}},
				"y2Axis": {"scale": "log", "timeFormat": "Y", "timeZone": "UTC"},
				"legend": "top",
				"annotations": [{"type": "line", "axis": "y", "value": 2, "label": "Goal", "color": "#f00"}, {"type": "band", "axis": "x", "from": 0, "to": 1}, {"value": 5}],
				"options": {"stacking": "stacked", "horizontal": false, "showValues": true, "barWidth": 0.5, "maxSlices": 6, "otherLabel": "Rest", "waterfallTotal": false, "colorRamp": "blues", "bins": 4, "lineWidth": 2, "innerRadius": 0.5, "startAngle": 10, "smooth": false, "step": false, "markers": null, "sparkline": false, "responsive": false, "tooltips": true},
				"animation": {"duration": 400, "stagger": 20},
				"accuracy": {"zeroBaseline": false, "monotoneCurves": true}
			}
			JSON;
		$chart = Chart::fromJson($json);
		$this->assertSame(ChartType::Bar, $chart->getType());
		$this->assertSame('2026', $chart->getSubtitle());
		$this->assertSame(['North', 'South', '3'], $chart->getCategories());
		$this->assertSame([1.0, 2.5, null], $chart->getSeries()[0]->getValues());
		$this->assertTrue($chart->getSeries()[1]->getSecondaryAxis());
		$this->assertTrue($chart->getSeries()[1]->getMarkers());
		$this->assertFalse($chart->getSeries()[1]->getStep());
		$this->assertSame(10.0, $chart->getYAxis()->getMax());
		$this->assertSame(' u', $chart->getYAxis()->getFormat()->suffix);
		$this->assertSame('#fafafa', $chart->getTheme()->background->hex());
		$this->assertSame('Georgia, serif', $chart->getTheme()->fontFamily);
		$this->assertSame('#ffa500', $chart->getTheme()->palette->color(1)->hex());
		$this->assertSame(LegendPosition::Top, $chart->getLegend());
		$this->assertCount(3, $chart->getAnnotations());
		$this->assertNull($chart->getWaterfallTotal());
		$this->assertSame(400, $chart->getAnimation()->duration);
		$this->assertFalse($chart->getAccuracy()->zeroBaseline);
		$this->assertTrue($chart->getAccuracy()->breakAtGaps);
		$this->assertSame(Limits::strict()->maxSeries, $chart->getLimits()->maxSeries);
		$this->assertSafeSvg($chart->toSvg());
	}

	public function testDefaultsAndShorthands()
	{
		$this->assertSame(ChartType::Line, Chart::fromArray([])->getType());
		$this->assertSame(LegendPosition::None, Chart::fromArray(['legend' => false])->getLegend());
		$this->assertSame(LegendPosition::Bottom, Chart::fromArray(['legend' => true])->getLegend());
		$this->assertSame(700, Chart::fromArray(['animation' => true])->getAnimation()->duration);
		$this->assertNull(Chart::fromArray(['animation' => false])->getAnimation());
		$this->assertSame('dark', Chart::fromArray(['theme' => 'dark', 'background' => '#123'])->toArray()['theme']);
		$this->assertSame('#112233', Chart::fromArray(['theme' => 'dark', 'background' => '#123'])->getTheme()->background->hex());
		$this->assertSame(Series::XY, Chart::fromArray(['series' => [['data' => [[1, 2], [3, 4]]]]])->getSeries()[0]->getKind());
		$this->assertSame(Series::XY, Chart::fromArray(['series' => [['data' => [null, ['x' => 1, 'y' => 2]]]]])->getSeries()[0]->getKind());
		$this->assertSame(Series::XYZ, Chart::fromArray(['type' => 'bubble', 'series' => [['data' => [[1, 2, 3]]]]])->getSeries()[0]->getKind());
		$this->assertSame(Series::OHLC, Chart::fromArray(['type' => 'ohlc', 'series' => [['data' => [[1, 2, 1, 2]]]]])->getSeries()[0]->getKind());
		$box = Chart::fromArray(['type' => 'boxplot', 'series' => [['data' => [[1, 2, 3, 4, 5]], 'outliers' => [['at' => 0, 'values' => [9, '10']]]]]]);
		$this->assertSame([0 => [9.0, 10.0]], $box->getSeries()[0]->getOutliers());
		$this->assertSame(1767225600.0, Chart::fromArray(['xAxis' => ['scale' => 'time', 'min' => '2026-01-01']])->getXAxis()->getMin());
		$this->assertSame(300, Chart::fromArray(['width' => 300])->getWidth());
		$this->assertSame(Limits::strict()->maxWidth, Chart::fromArray([], Limits::strict())->getLimits()->maxWidth);
	}

	#[DataProvider('badSpecs')]
	public function testRefusesInvalidSpecifications(array $spec)
	{
		$this->expectException(InvalidDataException::class);
		Chart::fromArray($spec);
	}

	public static function badSpecs(): array
	{
		return [
			'unknown key' => [['colour' => 'red']],
			'unknown markup key' => [['<script>' => 1]],
			'numeric key' => [[0 => 'bar']],
			'type' => [['type' => 'pie3d']],
			'type not text' => [['type' => ['bar']]],
			'type long' => [['type' => str_repeat('a', 100)]],
			'width text' => [['width' => 'wide']],
			'width float' => [['width' => 300.5]],
			'width small' => [['width' => 1]],
			'title array' => [['title' => ['x']]],
			'title bool' => [['title' => true]],
			'title inf' => [['title' => INF]],
			'theme' => [['theme' => 'neon']],
			'theme key' => [['theme' => ['accent' => '#fff']]],
			'theme colour' => [['theme' => ['text' => 'url(#a)']]],
			'palette' => [['palette' => ['red', 5 => 'blue']]],
			'palette colour' => [['palette' => [['red']]]],
			'palette long' => [['palette' => array_fill(0, 65, '#fff')]],
			'font' => [['fontFamily' => 'x;}']],
			'font size' => [['fontSize' => 500]],
			'id prefix' => [['idPrefix' => '"><svg onload=alert(1)>']],
			'categories map' => [['categories' => ['a' => 'b']]],
			'categories nested' => [['categories' => [['a']]]],
			'series map' => [['series' => ['name' => 'x']]],
			'series scalar' => [['series' => ['x']]],
			'series key' => [['series' => [['values' => [1]]]]],
			'series data map' => [['series' => [['data' => ['a' => 1]]]]],
			'series value' => [['series' => [['data' => ['one']]]]],
			'series bool value' => [['series' => [['data' => [true]]]]],
			'series type' => [['series' => [['type' => 'pie', 'data' => [1]]]]],
			'series colour' => [['series' => [['color' => 'javascript:alert(1)', 'data' => [1]]]]],
			'series axis' => [['series' => [['axis' => 'third', 'data' => [1]]]]],
			'series smooth' => [['series' => [['smooth' => 'yes', 'data' => [1]]]]],
			'series dash' => [['series' => [['dash' => 'dotted', 'data' => [1]]]]],
			'series line width' => [['series' => [['lineWidth' => 0, 'data' => [1]]]]],
			'series point' => [['type' => 'scatter', 'series' => [['data' => [5]]]]],
			'outliers' => [['type' => 'boxplot', 'series' => [['data' => [[1, 2, 3, 4, 5]], 'outliers' => [['at' => -1, 'values' => [1]]]]]]],
			'outlier key' => [['type' => 'boxplot', 'series' => [['data' => [], 'outliers' => [['index' => 0]]]]]],
			'axis list' => [['yAxis' => [1, 2]]],
			'axis key' => [['yAxis' => ['label' => 'x']]],
			'axis scale' => [['yAxis' => ['scale' => 'sqrt']]],
			'axis min' => [['yAxis' => ['min' => [1]]]],
			'axis min bool' => [['yAxis' => ['max' => true]]],
			'axis range' => [['yAxis' => ['min' => 5, 'max' => 1]]],
			'axis format' => [['yAxis' => ['format' => 'currency']]],
			'axis format key' => [['yAxis' => ['format' => ['pattern' => '#,##0']]]],
			'axis separator' => [['yAxis' => ['format' => ['thousands' => '<']]]],
			'axis time format' => [['xAxis' => ['timeFormat' => 'Y<br>']]],
			'axis zone' => [['xAxis' => ['timeZone' => 'Nowhere']]],
			'axis ticks' => [['xAxis' => ['tickCount' => 100000]]],
			'legend' => [['legend' => 'middle']],
			'annotations map' => [['annotations' => ['type' => 'line']]],
			'annotation type' => [['annotations' => [['type' => 'arrow', 'value' => 1]]]],
			'annotation axis' => [['annotations' => [['axis' => 'z', 'value' => 1]]]],
			'annotation value' => [['annotations' => [['value' => [1]]]]],
			'annotation missing value' => [['annotations' => [['type' => 'band', 'from' => 1]]]],
			'options list' => [['options' => ['stacked']]],
			'options key' => [['options' => ['threeD' => true]]],
			'options stacking' => [['options' => ['stacking' => 'yes']]],
			'options bool' => [['options' => ['horizontal' => 'on']]],
			'options bar width' => [['options' => ['barWidth' => 5]]],
			'options waterfall total' => [['options' => ['waterfallTotal' => true]]],
			'options ramp' => [['options' => ['colorRamp' => 'jet']]],
			'animation' => [['animation' => 'fast']],
			'animation key' => [['animation' => ['easing' => 'linear']]],
			'animation range' => [['animation' => ['duration' => 0]]],
			'accuracy list' => [['accuracy' => [true]]],
			'accuracy key' => [['accuracy' => ['lie' => true]]],
			'accuracy value' => [['accuracy' => ['zeroBaseline' => 'no']]],
			'callable-looking formatter' => [['yAxis' => ['formatter' => 'system']]],
			'file-looking font' => [['fontFile' => '/etc/passwd']],
		];
	}

	public function testUnknownKeyMessagesRepeatOnlyPlainNames()
	{
		try {
			Chart::fromArray(['colour' => 1]);
		} catch (InvalidDataException $e) {
			$this->assertSame("Unknown key 'colour' in the chart.", $e->getMessage());
		}
		foreach (['<script>alert(1)</script>', "a\nb", str_repeat('k', 40), 'a b', ''] as $key) {
			try {
				Chart::fromArray(['options' => [$key => 1]]);
				$this->fail('expected an InvalidDataException');
			} catch (InvalidDataException $e) {
				$this->assertSame('Unknown key in options.', $e->getMessage());
			}
		}
	}

	#[DataProvider('overLimit')]
	public function testHoldsSpecificationsToTheLimits(string $limit, array $spec)
	{
		$limits = new Limits(maxWidth: 800, maxHeight: 800, maxSeries: 2, maxPointsPerSeries: 5, maxTotalPoints: 8, maxCategories: 3, maxTextLength: 12, maxAnnotations: 1, maxTicks: 10, maxSpecDepth: 6, maxAbsValue: 1000);
		try {
			Chart::fromArray($spec, $limits);
			$this->fail("expected {$limit}");
		} catch (LimitExceededException $e) {
			$this->assertSame($limit, $e->getLimit());
		}
	}

	public static function overLimit(): array
	{
		return [
			['maxSeries', ['series' => [['data' => [1]], ['data' => [1]], ['data' => [1]]]]],
			['maxPointsPerSeries', ['series' => [['data' => [1, 2, 3, 4, 5, 6]]]]],
			['maxTotalPoints', ['series' => [['data' => [1, 2, 3, 4, 5]], ['data' => [1, 2, 3, 4]]]]],
			['maxCategories', ['categories' => ['a', 'b', 'c', 'd']]],
			['maxTextLength', ['title' => 'thirteen char']],
			['maxTextLength', ['series' => [['name' => 'thirteen char', 'data' => [1]]]]],
			['maxTextLength', ['categories' => ['thirteen char']]],
			['maxAnnotations', ['annotations' => [['value' => 1], ['value' => 2]]]],
			['maxAbsValue', ['series' => [['data' => [1001]]]]],
			['maxAbsValue', ['series' => [['data' => ['1e999']]]]],
			['maxAbsValue', ['annotations' => [['value' => 1.0e9]]]],
			['maxSpecDepth', ['series' => [['data' => [[[[[[1]]]]]]]]]],
			['maxPointsPerSeries', ['type' => 'boxplot', 'series' => [['data' => [], 'outliers' => [['at' => 0, 'values' => [1, 2, 3, 4, 5, 6]]]]]]],
		];
	}

	public function testWidthOverTheLimitIsRefused()
	{
		$this->expectException(ChartException::class);
		Chart::fromArray(['width' => 100000]);
	}

	public function testASpecificationThatContainsItselfIsRefused()
	{
		$spec = ['series' => []];
		$spec['options'] = &$spec;
		$this->expectException(LimitExceededException::class);
		Chart::fromArray($spec);
	}

	public function testAVeryLargeSpecificationIsRefusedBeforeItIsRead()
	{
		$limits = Limits::strict();
		$spec = ['categories' => array_fill(0, $limits->maxTotalPoints * 6 + 20_001, 'x')];
		try {
			Chart::fromArray($spec, $limits);
			$this->fail('expected a LimitExceededException');
		} catch (LimitExceededException $e) {
			$this->assertSame('maxTotalPoints', $e->getLimit());
		}
	}

	#[DataProvider('badJson')]
	public function testRefusesBadJson(string $exception, string $json)
	{
		$this->expectException($exception);
		Chart::fromJson($json, new Limits(maxSpecBytes: 200, maxSpecDepth: 4));
	}

	public static function badJson(): array
	{
		return [
			'not json' => [InvalidDataException::class, '{type: bar}'],
			'empty' => [InvalidDataException::class, ''],
			'list' => [InvalidDataException::class, '["bar"]'],
			'scalar' => [InvalidDataException::class, '"bar"'],
			'null' => [InvalidDataException::class, 'null'],
			'invalid utf-8' => [InvalidDataException::class, "{\"title\": \"\xFF\"}"],
			'too long' => [LimitExceededException::class, '{"title": "' . str_repeat('a', 200) . '"}'],
			'too deep' => [LimitExceededException::class, '{"series": [{"data": [[[[1]]]]}]}'],
			'deep bomb' => [LimitExceededException::class, str_repeat('[', 90) . str_repeat(']', 90)],
			'big number' => [LimitExceededException::class, '{"series": [{"data": [1e999]}]}'],
		];
	}

	public function testJsonEdgeCases()
	{
		$this->assertSame(ChartType::Line, Chart::fromJson('{}')->getType());
		// A number too large for an integer arrives as a digit string and is read as a number.
		$this->assertSame([9.223372036854776e19], Chart::fromJson('{"series": [{"data": [92233720368547758070]}]}')->getSeries()[0]->getValues());
		// The last of duplicate keys wins, as in every JSON parser PHP has.
		$this->assertSame('b', Chart::fromJson('{"title": "a", "title": "b"}')->getTitle());
	}
}
