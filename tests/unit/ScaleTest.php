<?php

use Belisoful\Charts\Scale\BandScale;
use Belisoful\Charts\Scale\LinearScale;
use Belisoful\Charts\Scale\LogScale;
use Belisoful\Charts\Scale\TimeScale;
use Belisoful\Charts\Text\NumberFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ScaleTest extends TestCase
{
	public function testLinearTicksAreRoundAndFreeOfFloatNoise()
	{
		$scale = new LinearScale(0.0, 0.7, 7, 60);
		$this->assertSame(['0.0', '0.1', '0.2', '0.3', '0.4', '0.5', '0.6', '0.7'], array_column($scale->ticks(), 1));
		$this->assertSame([0.0, 0.1, 0.2, 0.3, 0.4, 0.5, 0.6, 0.7], $scale->values());
		$scale = new LinearScale(3, 97, 5, 60);
		$this->assertSame([0.0, 20.0, 40.0, 60.0, 80.0, 100.0], $scale->values());
		$this->assertSame(0.0, $scale->min());
		$this->assertSame(100.0, $scale->max());
		$this->assertSame(0.5, $scale->position(50));
		$this->assertTrue($scale->accepts(-1.0e99));
		$this->assertFalse($scale->accepts(NAN));
		$this->assertFalse($scale->accepts(INF));
	}

	public function testLinearKeepsAFixedRange()
	{
		$scale = new LinearScale(3, 97, 5, 60, false, false);
		$this->assertSame(3.0, $scale->min());
		$this->assertSame(97.0, $scale->max());
		$this->assertSame([20.0, 40.0, 60.0, 80.0], $scale->values());
		$scale = new LinearScale(97, 3, 5, 60, false, false);
		$this->assertSame(3.0, $scale->min());
	}

	#[DataProvider('extremes')]
	public function testLinearSurvivesExtremeRanges(float $lo, float $hi)
	{
		$scale = new LinearScale($lo, $hi, 6, 20);
		$ticks = $scale->ticks();
		$this->assertLessThanOrEqual(20, count($ticks));
		$this->assertGreaterThanOrEqual(2, count($ticks));
		$this->assertGreaterThan($scale->min(), $scale->max());
		$this->assertTrue(is_finite($scale->min()) && is_finite($scale->max()));
		foreach ($ticks as [$position, $label]) {
			$this->assertTrue(is_finite($position));
			$this->assertGreaterThanOrEqual(-0.001, $position);
			$this->assertLessThanOrEqual(1.001, $position);
			$this->assertNotSame('', $label);
		}
		$this->assertSame(count($ticks), count(array_unique(array_column($ticks, 1))), 'tick labels are distinct');
		$this->assertTrue(is_finite($scale->position($lo)) && is_finite($scale->position($hi)));
	}

	public static function extremes(): array
	{
		return [
			'zero' => [0.0, 0.0], 'equal' => [5.0, 5.0], 'equal negative' => [-5.0, -5.0], 'huge' => [-1.0e100, 1.0e100],
			'huge equal' => [1.0e100, 1.0e100], 'tiny' => [0.0, 1.0e-300], 'denormal' => [0.0, 5.0e-324],
			'narrow at large magnitude' => [1.0e15, 1.0e15 + 2], 'unrepresentable' => [1.0e17, 1.0e17 + 1], 'negative' => [-1000.5, -1000.4],
			'cents' => [0.01, 0.07], 'mixed' => [-3.0e-7, 9.0e12], 'reversed' => [10.0, -10.0],
		];
	}

	public function testLinearRespectsTheTickLimit()
	{
		$this->assertLessThanOrEqual(2, count((new LinearScale(0, 1000, 500, 2))->ticks()));
		$this->assertLessThanOrEqual(5, count((new LinearScale(0.1, 999.9, 500, 5, false, false))->ticks()));
	}

	public function testLinearNiceStep()
	{
		$this->assertSame(1.0, LinearScale::niceStep(0.9));
		$this->assertSame(2.0, LinearScale::niceStep(1.5));
		$this->assertSame(5.0, LinearScale::niceStep(4.0));
		$this->assertSame(10.0, LinearScale::niceStep(7.0));
		$this->assertSame(1.0, LinearScale::niceStep(0.0));
		$this->assertSame(1.0, LinearScale::niceStep(-4.0));
		$this->assertSame(1.0, LinearScale::niceStep(NAN));
		$this->assertSame(1.0, LinearScale::niceStep(INF));
	}

	public function testLinearUsesTheFormatAndTheFormatter()
	{
		$scale = new LinearScale(0, 2000, 2, 60, true, true, new NumberFormat(prefix: '$', compact: true));
		$this->assertSame(['$0', '$1K', '$2K'], array_column($scale->ticks(), 1));
		$scale = new LinearScale(0, 2, 2, 60, true, true, new NumberFormat(), fn (float $v): string => "<{$v}>");
		$this->assertSame('<1>', $scale->label(1.0));
	}

	public function testLogTicksFallOnPowersOfTen()
	{
		$scale = new LogScale(3, 4200, 60);
		$this->assertSame(1.0, $scale->min());
		$this->assertSame(10000.0, $scale->max());
		$this->assertSame(['1', '10', '100', '1,000', '10,000'], array_column($scale->ticks(), 1));
		$this->assertEqualsWithDelta(0.5, $scale->position(100), 1.0e-9);
		$this->assertFalse($scale->accepts(0.0));
		$this->assertFalse($scale->accepts(-1.0));
		$this->assertFalse($scale->accepts(NAN));
		$this->assertTrue($scale->accepts(1.0e-50));
		$this->assertSame(-1.0, $scale->position(0.0));
		$this->assertSame('0.001', $scale->label(0.001));
	}

	public function testLogAddsIntermediateTicksOverFewDecades()
	{
		$this->assertSame(['1', '2', '5', '10', '20', '50', '100'], array_column((new LogScale(1, 100, 60))->ticks(), 1));
	}

	#[DataProvider('logExtremes')]
	public function testLogSurvivesExtremeRanges(float $lo, float $hi)
	{
		$scale = new LogScale($lo, $hi, 12);
		$this->assertGreaterThan(0, $scale->min());
		$this->assertGreaterThan($scale->min(), $scale->max());
		$this->assertLessThanOrEqual(12, count($scale->ticks()));
		$this->assertGreaterThanOrEqual(1, count($scale->ticks()));
		foreach ($scale->ticks() as [$position]) {
			$this->assertTrue(is_finite($position));
		}
	}

	public static function logExtremes(): array
	{
		return [[1.0e-100, 1.0e100], [5.0, 5.0], [0.0, 0.0], [-5.0, -1.0], [10.0, 1.0], [1.0e-300, 1.0e-299], [0.0, 100.0], [1.0, 1.0000001]];
	}

	public function testLogKeepsAFixedRange()
	{
		$scale = new LogScale(2, 500, 60, false, false);
		$this->assertEqualsWithDelta(2.0, $scale->min(), 1.0e-9);
		$this->assertEqualsWithDelta(500.0, $scale->max(), 1.0e-6);
		$this->assertSame('x', (new LogScale(1, 10, 5, true, true, new NumberFormat(), fn (float $v): string => 'x'))->label(3));
	}

	public function testBandScale()
	{
		$scale = new BandScale(['a', 'b'], 4);
		$this->assertSame(4, $scale->count());
		$this->assertSame(0.25, $scale->bandWidth());
		$this->assertSame(0.125, $scale->position(0));
		$this->assertSame(['a', 'b', '3', '4'], array_column($scale->ticks(), 1));
		$this->assertSame(-0.5, $scale->min());
		$this->assertSame(3.5, $scale->max());
		$this->assertSame('b', $scale->label(1.2));
		$this->assertSame('4', $scale->label(3));
		$this->assertSame('5', $scale->label(1.0e99));
		$this->assertTrue($scale->accepts(1.0));
		$this->assertSame(1, (new BandScale([]))->count());
	}

	public function testTimeTicksFallOnCalendarBoundaries()
	{
		$scale = new TimeScale(gmmktime(0, 0, 0, 1, 15, 2026), gmmktime(0, 0, 0, 6, 20, 2026), 6, 60);
		$this->assertSame(['Feb 2026', 'Mar 2026', 'Apr 2026', 'May 2026', 'Jun 2026'], array_column($scale->ticks(), 1));
		$scale = new TimeScale(gmmktime(0, 0, 0, 6, 1, 1990), gmmktime(0, 0, 0, 6, 1, 2026), 5, 60);
		$this->assertSame(['2000', '2010', '2020'], array_column($scale->ticks(), 1));
		$scale = new TimeScale(gmmktime(9, 10, 0, 3, 1, 2026), gmmktime(13, 50, 0, 3, 1, 2026), 5, 60);
		$this->assertSame(['10:00', '11:00', '12:00', '13:00'], array_column($scale->ticks(), 1));
		$this->assertEqualsWithDelta(0.5, $scale->position(gmmktime(11, 30, 0, 3, 1, 2026)), 1.0e-9);
		$this->assertSame($scale->max() - $scale->min(), 16800.0);
	}

	public function testTimeHonoursTheZoneAndThePattern()
	{
		$scale = new TimeScale(gmmktime(0, 0, 0, 3, 28, 2026), gmmktime(0, 0, 0, 3, 31, 2026), 4, 60, new \DateTimeZone('Europe/Paris'), 'Y-m-d H:i');
		// Midnight in Paris, on both sides of the change to summer time on 29 March.
		$this->assertSame(['2026-03-29 00:00', '2026-03-30 00:00', '2026-03-31 00:00'], array_column($scale->ticks(), 1));
		$this->assertSame('custom', (new TimeScale(0, 86400, 4, 60, new \DateTimeZone('UTC'), null, fn (float $v): string => 'custom'))->label(5));
	}

	#[DataProvider('timeExtremes')]
	public function testTimeSurvivesExtremeRanges(float $lo, float $hi)
	{
		$scale = new TimeScale($lo, $hi, 6, 15);
		$this->assertLessThanOrEqual(15, count($scale->ticks()));
		$this->assertGreaterThan($scale->min(), $scale->max());
		$this->assertGreaterThanOrEqual(TimeScale::EARLIEST, $scale->min());
		$this->assertLessThanOrEqual(TimeScale::LATEST, $scale->max());
		foreach ($scale->ticks() as [$position, $label]) {
			$this->assertTrue($position >= -0.001 && $position <= 1.001);
			$this->assertNotSame('', $label);
		}
	}

	public static function timeExtremes(): array
	{
		return [
			'all of time' => [-1.0e100, 1.0e100], 'whole range' => [TimeScale::EARLIEST, TimeScale::LATEST], 'equal' => [1.0e9, 1.0e9],
			'one second' => [1.0e9, 1.0e9 + 1], 'reversed' => [2.0e9, 1.0e9], 'at the end' => [TimeScale::LATEST, TimeScale::LATEST],
			'at the start' => [TimeScale::EARLIEST, TimeScale::EARLIEST], 'a minute' => [0.0, 60.0], 'two weeks' => [0.0, 1209600.0], 'millennia' => [-6.0e10, 2.0e11],
		];
	}

	public function testTimeAcceptsOnlyRepresentableMoments()
	{
		$scale = new TimeScale(0, 86400, 4, 60);
		$this->assertTrue($scale->accepts(0.0));
		$this->assertFalse($scale->accepts(1.0e15));
		$this->assertFalse($scale->accepts(NAN));
		$this->assertSame('', $scale->label(1.0e15));
		$this->assertTrue(TimeScale::isPattern('Y-m-d H:i'));
		$this->assertFalse(TimeScale::isPattern(''));
		$this->assertFalse(TimeScale::isPattern('<b>Y</b>'));
		$this->assertFalse(TimeScale::isPattern('Y\\<'));
		$this->assertFalse(TimeScale::isPattern(str_repeat('Y', 33)));
	}
}
