<?php

use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\Limits;
use Belisoful\Charts\Text\NumberFormat;
use PHPUnit\Framework\TestCase;

class NumberFormatTest extends TestCase
{
	public function testDefaults()
	{
		$format = new NumberFormat();
		$this->assertSame('1,234.5', $format->format(1234.5));
		$this->assertSame('0.1235', $format->format(0.12349));
		$this->assertSame('3', $format->format(3.0));
		$this->assertSame('0', $format->format(-0.0));
		$this->assertSame('0.00', $format->format(-0.00001, 2));
		$this->assertSame('-1.50', $format->format(-1.5, 2));
		$this->assertSame('1e20', $format->format(1.0e20));
		$this->assertSame('-2.5e-9', $format->format(-2.5e-9));
		$this->assertSame("\u{2014}", $format->format(NAN));
		$this->assertSame("\u{2014}", $format->format(INF));
		$this->assertSame([], $format->toArray());
	}

	public function testOptions()
	{
		$format = new NumberFormat(2, '.', ',', '€ ', ' net');
		$this->assertSame('€ 1.234,50 net', $format->format(1234.5));
		$this->assertSame(['decimals' => 2, 'thousands' => '.', 'decimal' => ',', 'prefix' => '€ ', 'suffix' => ' net'], $format->toArray());
		$compact = new NumberFormat(compact: true);
		$this->assertSame('999', $compact->format(999));
		$this->assertSame('1.5K', $compact->format(1500, 0));
		$this->assertSame('-2.3M', $compact->format(-2_300_000));
		$this->assertSame('4B', $compact->format(4.0e9));
		$this->assertSame('7.1T', $compact->format(7.1e12));
		$this->assertSame('1e18', $compact->format(1.0e18));
		$this->assertSame(['compact' => true], $compact->toArray());
		$this->assertSame('0.000000', (new NumberFormat(6))->format(1.0e-9));
	}

	public function testRefusesBadParts()
	{
		$bad = [
			fn () => new NumberFormat(11), fn () => new NumberFormat(-1), fn () => new NumberFormat(null, '<'), fn () => new NumberFormat(null, ',', ';'),
			fn () => new NumberFormat(null, ',', ','), fn () => new NumberFormat(null, ',', '.', str_repeat('x', 17)), fn () => new NumberFormat(null, ',', '.', '', str_repeat('é', 17)),
		];
		foreach ($bad as $make) {
			try {
				$make();
				$this->fail('expected an InvalidDataException');
			} catch (InvalidDataException $e) {
				$this->assertNotSame('', $e->getMessage());
			}
		}
	}

	public function testAffixesAreCleaned()
	{
		$format = new NumberFormat(prefix: "\u{202E}$\n", suffix: ' <b>');
		$this->assertSame('$', $format->prefix);
		$this->assertSame(' <b>', $format->suffix);
	}

	public function testLimits()
	{
		$limits = new Limits();
		$this->assertSame(4096, $limits->maxWidth);
		$strict = Limits::strict();
		$this->assertLessThan($limits->maxTotalPoints, $strict->maxTotalPoints);
		$changed = $strict->with(maxSeries: 3, maxAbsValue: 10);
		$this->assertSame(3, $changed->maxSeries);
		$this->assertSame(10.0, $changed->maxAbsValue);
		$this->assertSame($strict->maxWidth, $changed->maxWidth);
		$changed->check('maxSeries', 3);
		try {
			$changed->check('maxSeries', 4);
			$this->fail('expected a LimitExceededException');
		} catch (LimitExceededException $e) {
			$this->assertSame('maxSeries', $e->getLimit());
			$this->assertSame(3, $e->getAllowed());
			$this->assertStringContainsString('maxSeries', $e->getMessage());
		}
		foreach ([fn () => new Limits(maxWidth: 0), fn () => new Limits(maxAbsValue: 1.0e200), fn () => new Limits(maxAbsValue: NAN), fn () => new Limits(maxTicks: 1), fn () => $limits->with(nope: 1), fn () => $limits->with(5)] as $make) {
			try {
				$make();
				$this->fail('expected an InvalidDataException');
			} catch (InvalidDataException $e) {
				$this->assertNotSame('', $e->getMessage());
			}
		}
	}
}
