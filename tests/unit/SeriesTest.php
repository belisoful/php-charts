<?php

use Belisoful\Charts\ChartType;
use Belisoful\Charts\Data\Table;
use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\Limits;
use Belisoful\Charts\Series;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SeriesTest extends TestCase
{
	public function testValuesByCategory()
	{
		$series = Series::of(" Sales\n", [1, '2.5', null, '', NAN, ['y' => 4], [5]]);
		$this->assertSame('Sales', $series->getName());
		$this->assertSame(Series::Y, $series->getKind());
		$this->assertSame([1.0, 2.5, null, null, null, 4.0, 5.0], $series->getValues());
		$this->assertSame(7, $series->count());
		$this->assertSame(['name' => 'Sales', 'data' => [1.0, 2.5, null, null, null, 4.0, 5.0]], $series->toArray());
	}

	public function testPoints()
	{
		$series = Series::xy('p', [[1, 2], ['x' => 3, 'y' => 4], [null, 5], [6, null], null, ['2026-01-02', 7], [new \DateTimeImmutable('@60'), 8]]);
		$this->assertSame([[1.0, 2.0], [3.0, 4.0], null, null, null, [1767312000.0, 7.0], [60.0, 8.0]], $series->getPoints());
		$this->assertSame([2.0, 4.0, null, null, null, 7.0, 8.0], $series->getValues());
		$bubble = Series::bubble('b', [[1, 2, 3], ['x' => 1, 'y' => 2, 'z' => 9]]);
		$this->assertSame(Series::XYZ, $bubble->getKind());
		$this->assertSame([[1.0, 2.0, 3.0], [1.0, 2.0, 9.0]], $bubble->getPoints());
		$ohlc = Series::ohlc('o', [[10, 14, 9, 13], ['open' => 1, 'high' => 2, 'low' => 0.5, 'close' => 1.5]]);
		$this->assertSame([10.0, 14.0, 9.0, 13.0], $ohlc->getPoints()[0]);
		$box = Series::box('x', [[1, 2, 3, 4, 5], ['min' => 1, 'q1' => 1, 'median' => 1, 'q3' => 1, 'max' => 1]]);
		$this->assertSame(Series::BOX, $box->getKind());
	}

	#[DataProvider('badData')]
	public function testRefusesBadData(\Closure $make)
	{
		$this->expectException(InvalidDataException::class);
		$make();
	}

	public static function badData(): array
	{
		return [
			'text value' => [fn () => Series::of('s', ['abc'])],
			'bool value' => [fn () => Series::of('s', [true])],
			'object value' => [fn () => Series::of('s', [new \stdClass()])],
			'two numbers for one' => [fn () => Series::of('s', [[1, 2]])],
			'scalar point' => [fn () => Series::xy('s', [5])],
			'three numbers for two' => [fn () => Series::xy('s', [[1, 2, 3]])],
			'text coordinate' => [fn () => Series::xy('s', [['a', 1]])],
			'bad date' => [fn () => Series::xy('s', [['2026-02-31', 1]])],
			'unordered box' => [fn () => Series::box('s', [[5, 4, 3, 2, 1]])],
			'high below close' => [fn () => Series::ohlc('s', [[10, 11, 9, 12]])],
			'low above open' => [fn () => Series::ohlc('s', [[10, 14, 11, 13]])],
			'box group not a list' => [fn () => Series::boxFromSamples('s', [5])],
			'unmixable type' => [fn () => Series::of('s', [1])->setType(ChartType::Pie)],
			'bad colour' => [fn () => Series::of('s', [1])->setColor('url(#a)')],
			'line too wide' => [fn () => Series::of('s', [1])->setLineWidth(99)],
			'dash too long' => [fn () => Series::of('s', [1])->setDash(array_fill(0, 9, 1))],
			'dash not a number' => [fn () => Series::of('s', [1])->setDash(['x'])],
			'dash too small' => [fn () => Series::of('s', [1])->setDash([0])],
		];
	}

	public function testLimits()
	{
		$limits = new Limits(maxPointsPerSeries: 3, maxAbsValue: 100, maxTextLength: 4);
		$this->assertSame(3, Series::of('ok', [1, 2, 3], $limits)->count());
		$cases = [
			'maxPointsPerSeries' => fn () => Series::of('s', [1, 2, 3, 4], $limits),
			'maxAbsValue' => fn () => Series::of('s', [101], $limits),
			'maxTextLength' => fn () => Series::of('toolong', [1], $limits),
		];
		foreach ($cases as $limit => $make) {
			try {
				$make();
				$this->fail("expected {$limit}");
			} catch (LimitExceededException $e) {
				$this->assertSame($limit, $e->getLimit());
			}
		}
		// An endless source is read no further than the limit.
		$read = 0;
		$endless = (function () use (&$read) {
			while (true) {
				$read++;
				yield 1;
			}
		})();
		try {
			Series::of('s', $endless, $limits);
			$this->fail('expected a LimitExceededException');
		} catch (LimitExceededException $e) {
			$this->assertSame(4, $read);
		}
		$this->expectException(LimitExceededException::class);
		Series::boxFromSamples('s', [[1, 2, 3], [4, 5, 6]], new Limits(maxTotalPoints: 5));
	}

	public function testBoxFromSamples()
	{
		$series = Series::boxFromSamples('b', [[1, 2, 3, 4, 5, 6, 7, 8, 9, 100], [], [5], [null, '', 3, 3]]);
		$this->assertSame([1.0, 3.25, 5.5, 7.75, 9.0], $series->getPoints()[0]);
		$this->assertSame([0 => [100.0]], $series->getOutliers());
		$this->assertNull($series->getPoints()[1]);
		$this->assertSame([5.0, 5.0, 5.0, 5.0, 5.0], $series->getPoints()[2]);
		$this->assertSame([3.0, 3.0, 3.0, 3.0, 3.0], $series->getPoints()[3]);
		$this->assertSame([['at' => 0, 'values' => [100.0]]], $series->toArray()['outliers']);
		$this->assertSame(2.5, Series::quantile([1.0, 2.0, 3.0, 4.0], 0.5));
		$this->assertSame(1.0, Series::quantile([1.0], 0.9));
		$this->assertSame([], Series::of('s', [1])->withOutliers([0 => [9.0]])->getOutliers());
	}

	public function testOptions()
	{
		$series = Series::of('s', [1])->setType(ChartType::Line)->setColor('#f00')->setSecondaryAxis(true)->setSmooth(true)->setStep(false)->setMarkers(true)->setLineWidth(3)->setDash([4, '2']);
		$this->assertSame(ChartType::Line, $series->getType());
		$this->assertSame('#ff0000', $series->getColor()->hex());
		$this->assertTrue($series->getSecondaryAxis());
		$this->assertTrue($series->getSmooth());
		$this->assertFalse($series->getStep());
		$this->assertTrue($series->getMarkers());
		$this->assertSame(3.0, $series->getLineWidth());
		$this->assertSame([4.0, 2.0], $series->getDash());
		$this->assertSame(['name' => 's', 'data' => [1.0], 'type' => 'line', 'color' => '#ff0000', 'axis' => 'secondary', 'smooth' => true, 'step' => false, 'markers' => true, 'lineWidth' => 3.0, 'dash' => [4.0, 2.0]], $series->toArray());
		$series->setType(null)->setColor(null)->setLineWidth(null);
		$this->assertNull($series->getType());
		$this->assertNull($series->getColor());
		$this->assertNull($series->getLineWidth());
	}

	public function testTableFromRows()
	{
		$object = new \stdClass();
		$object->m = 'Mar';
		$object->v = 3;
		$table = Table::fromRows([['m' => 'Jan', 'v' => 1], new \ArrayObject(['m' => 'Feb', 'v' => '2']), $object, new \ArrayIterator(['m' => 'Apr']), ['m' => new \DateTimeImmutable('2026-05-01')]]);
		$this->assertSame(5, $table->count());
		$this->assertSame(['Jan', 'Feb', 'Mar', 'Apr', '2026-05-01'], $table->labels('m'));
		$this->assertSame([1, '2', 3, null, null], $table->column('v'));
		$this->assertSame([1.0, 2.0, 3.0, null, null], $table->series('V', 'v')->getValues());
		$this->assertSame([null, null, null, null, null], $table->column('missing'));
	}

	public function testTableColumnsAndPoints()
	{
		$table = Table::fromColumns(['x' => [1, 2, 3], 'y' => [4, 5], 'z' => new \ArrayIterator([7, 8, 9])]);
		$this->assertSame(3, $table->count());
		$this->assertSame([4, 5, null], $table->column('y'));
		$this->assertSame([[1.0, 4.0], [2.0, 5.0], null], $table->points('p', 'x', 'y')->getPoints());
		$this->assertSame([[1.0, 4.0, 7.0], [2.0, 5.0, 8.0], null], $table->points('p', 'x', 'y', 'z')->getPoints());
		$this->assertSame(['true', 'false', '', '1.5'], Table::fromColumns(['l' => [true, false, null, 1.5]])->labels('l'));
	}

	public function testTableFromCsv()
	{
		$csv = "\xEF\xBB\xBFmonth,sales,\"note, with comma\"\nJan,10,\"multi\nline\"\n\nFeb,20,\"quoted \"\"word\"\"\"\n";
		$table = Table::fromCsv($csv);
		$this->assertSame(2, $table->count());
		$this->assertSame(['Jan', 'Feb'], $table->labels('month'));
		$this->assertSame([10.0, 20.0], $table->series('s', 'sales')->getValues());
		$this->assertSame(['multi line', 'quoted "word"'], $table->labels('note, with comma'));
		$bare = Table::fromCsv("1;2\n3;4", false, ';');
		$this->assertSame(['2', '4'], $bare->column(1));
		$this->assertSame(0, Table::fromCsv('')->count());
		// A formula is only ever text here; nothing evaluates it.
		$this->assertSame(['=HYPERLINK("http://evil.example")'], Table::fromCsv("a\n\"=HYPERLINK(\"\"http://evil.example\"\")\"")->labels('a'));
	}

	public function testTablePivot()
	{
		$rows = [
			['q' => 'Q1', 'region' => 'North', 'n' => 5], ['q' => 'Q1', 'region' => 'South', 'n' => 7], ['q' => 'Q2', 'region' => 'North', 'n' => 6],
			['q' => 'Q2', 'region' => 'North', 'n' => 4], ['q' => 'Q3', 'region' => 'South', 'n' => null], ['q' => 2026, 'region' => 7, 'n' => '1'],
		];
		$pivot = Table::fromRows($rows)->pivot('q', 'region', 'n');
		$this->assertSame(['Q1', 'Q2', 'Q3', '2026'], $pivot['categories']);
		$this->assertSame(['North', 'South', '7'], array_map(fn (Series $s) => $s->getName(), $pivot['series']));
		$this->assertSame([5.0, 10.0, null, null], $pivot['series'][0]->getValues());
		$this->assertSame([7.0, null, null, null], $pivot['series'][1]->getValues());
	}

	#[DataProvider('badTables')]
	public function testTableRefusals(string $exception, \Closure $make)
	{
		$this->expectException($exception);
		$make();
	}

	public static function badTables(): array
	{
		$limits = new Limits(maxPointsPerSeries: 2, maxSpecBytes: 20, maxCategories: 1, maxSeries: 1);
		return [
			'scalar row' => [InvalidDataException::class, fn () => Table::fromRows([5])],
			'wide row' => [InvalidDataException::class, fn () => Table::fromRows([array_fill(0, 513, 1)])],
			'wide traversable row' => [InvalidDataException::class, fn () => Table::fromRows([(fn () => yield from array_fill(0, 600, 1))()])],
			'too many rows' => [LimitExceededException::class, fn () => Table::fromRows([[1], [2], [3]], $limits)],
			'too many columns' => [InvalidDataException::class, fn () => Table::fromColumns(array_fill(0, 513, [1]))],
			'long column' => [LimitExceededException::class, fn () => Table::fromColumns(['a' => [1, 2, 3]], $limits)],
			'long csv' => [LimitExceededException::class, fn () => Table::fromCsv(str_repeat('a', 21), true, ',', $limits)],
			'csv rows' => [LimitExceededException::class, fn () => Table::fromCsv("a\n1\n2\n3", true, ',', $limits)],
			'csv delimiter' => [InvalidDataException::class, fn () => Table::fromCsv('a', true, '<')],
			'csv width' => [InvalidDataException::class, fn () => Table::fromCsv(str_repeat('1,', 600))],
			'array label' => [InvalidDataException::class, fn () => Table::fromRows([['l' => [1]]])->labels('l')],
			'pivot categories' => [LimitExceededException::class, fn () => Table::fromRows([['c' => 'a', 's' => 'x', 'v' => 1], ['c' => 'b', 's' => 'x', 'v' => 1]], $limits)->pivot('c', 's', 'v')],
			'pivot series' => [LimitExceededException::class, fn () => Table::fromRows([['c' => 'a', 's' => 'x', 'v' => 1], ['c' => 'a', 's' => 'y', 'v' => 1]], $limits)->pivot('c', 's', 'v')],
			'pivot value' => [InvalidDataException::class, fn () => Table::fromRows([['c' => 'a', 's' => 'x', 'v' => 'n/a']])->pivot('c', 's', 'v')],
		];
	}
}
