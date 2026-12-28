<?php

use Belisoful\Charts\Data\Number;
use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\Limits;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NumberTest extends TestCase
{
	public function testReadsNumbersAndDecimalStrings()
	{
		$limits = new Limits();
		$this->assertSame(5.0, Number::of(5, $limits));
		$this->assertSame(-2.5, Number::of(-2.5, $limits));
		$this->assertSame(12.5, Number::of('12.5', $limits));
		$this->assertSame(-0.5, Number::of('-.5', $limits));
		$this->assertSame(1200.0, Number::of('+1.2e3', $limits));
		$this->assertSame(5.0, Number::of('5.', $limits));
		$this->assertSame('0', (string) Number::of(-0.0, $limits));
	}

	#[DataProvider('notNumbers')]
	public function testRefusesWhatIsNotANumber(mixed $value)
	{
		$this->expectException(InvalidDataException::class);
		Number::of($value, new Limits());
	}

	public static function notNumbers(): array
	{
		return [
			'hex' => ['0x1A'], 'binary' => ['0b11'], 'leading space' => [' 1'], 'trailing space' => ['1 '],
			'trailing newline' => ["1\n"], 'trailing text' => ['12abc'], 'empty exponent' => ['1e'], 'two dots' => ['1.2.3'],
			'comma' => ['1,5'], 'word' => ['system'], 'bool' => [true], 'array' => [[1]], 'object' => [new \stdClass()],
			'null' => [null], 'empty' => [''], 'nan' => [NAN], 'lone sign' => ['-'], 'lone dot' => ['.'],
			'long' => [str_repeat('9', 200)], 'inf word' => ['INF'], 'null byte' => ["1\0"],
		];
	}

	#[DataProvider('tooLarge')]
	public function testRefusesWhatIsTooLarge(mixed $value)
	{
		$this->expectException(LimitExceededException::class);
		Number::of($value, new Limits());
	}

	public static function tooLarge(): array
	{
		return [[INF], [-INF], [1.0e200], ['1e999'], ['-1e999'], [str_repeat('9', 59) . 'e99'], [PHP_FLOAT_MAX]];
	}

	public function testMissingValuesAreGaps()
	{
		$limits = new Limits();
		$this->assertNull(Number::orNull(null, $limits));
		$this->assertNull(Number::orNull('', $limits));
		$this->assertNull(Number::orNull(NAN, $limits));
		$this->assertSame(0.0, Number::orNull(0, $limits));
		$this->assertSame(0.0, Number::orNull('0', $limits));
	}

	public function testPositionsReadDates()
	{
		$limits = new Limits();
		$this->assertSame(0.0, Number::positionOrNull('1970-01-01', $limits));
		$this->assertSame(86400.0, Number::positionOrNull('1970-01-02T00:00:00Z', $limits));
		$this->assertSame(3600.0, Number::positionOrNull('1970-01-01 02:00+01:00', $limits));
		$this->assertSame(-3600.0, Number::positionOrNull('1970-01-01T00:00:00.123-0100', $limits) - 7200.0);
		$this->assertSame(1767225600.0, Number::positionOrNull(new \DateTimeImmutable('2026-01-01T00:00:00Z'), $limits));
		$this->assertSame(42.0, Number::positionOrNull(42, $limits));
		$this->assertNull(Number::positionOrNull(null, $limits));
	}

	#[DataProvider('notDates')]
	public function testPositionsRefuseWhatIsNotADate(string $value)
	{
		$this->expectException(InvalidDataException::class);
		Number::positionOrNull($value, new Limits());
	}

	public static function notDates(): array
	{
		return [
			['2026-02-30'], ['2026-13-01'], ['2026-01-01T25:00'], ['2026-01-01T00:61'], ['2026-01-01T00:00:00+15:00'],
			['next year'], ['tomorrow'], ['2026-1-1'], ['01/02/2026'], ['@86400'], ['2026-01-01T00:00:00 Europe/Paris'], ['0000-01-01'],
		];
	}

	public function testIntAcceptsWholeNumbersInRange()
	{
		$this->assertSame(7, Number::int(7, 0, 10, 'n'));
		$this->assertSame(7, Number::int('7', 0, 10, 'n'));
		$this->assertSame(7, Number::int(7.0, 0, 10, 'n'));
		foreach ([11, -1, 7.5, '7.5', '7 ', 'seven', null, true, [], 1.0e30, INF, NAN, '99999999999999999999'] as $bad) {
			try {
				Number::int($bad, 0, 10, 'n');
				$this->fail('expected an InvalidDataException');
			} catch (InvalidDataException $e) {
				$this->assertStringContainsString('whole number from 0 to 10', $e->getMessage());
			}
		}
	}

	public function testRangeAcceptsNumbersInRange()
	{
		$this->assertSame(0.5, Number::range(0.5, 0, 1, 'r'));
		$this->assertSame(0.5, Number::range('0.5', 0, 1, 'r'));
		$this->assertSame(1.0, Number::range(1, 0, 1, 'r'));
		foreach ([1.01, -0.01, 'x', '0x1', null, true, [], INF, NAN, str_repeat('1', 200)] as $bad) {
			try {
				Number::range($bad, 0, 1, 'r');
				$this->fail('expected an InvalidDataException');
			} catch (InvalidDataException $e) {
				$this->assertStringContainsString('from 0 to 1', $e->getMessage());
			}
		}
	}
}
