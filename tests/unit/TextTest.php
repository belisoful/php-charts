<?php

use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\Limits;
use Belisoful\Charts\Text\Text;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TextTest extends TestCase
{
	public function testCleanLeavesOrdinaryTextAlone()
	{
		$this->assertSame('Revenue (2026) — €', Text::clean('Revenue (2026) — €'));
		$this->assertSame('日本語 العربية 🎉', Text::clean('日本語 العربية 🎉'));
		$this->assertSame('', Text::clean(''));
	}

	public function testCleanReplacesIllFormedUtf8()
	{
		$clean = Text::clean("ab\xC3\x28cd\xFF\xFEef\xE2\x82");
		$this->assertSame(1, preg_match('//u', $clean));
		$this->assertStringContainsString("\u{FFFD}", $clean);
		$this->assertStringStartsWith('ab', $clean);
		// An overlong encoding of '<' must not survive as a '<'.
		$this->assertStringNotContainsString('<', Text::clean("\xC0\xBCscript>"));
	}

	public function testCleanRemovesWhatXmlForbids()
	{
		$this->assertSame('ab', Text::clean("a\x00\x01\x08\x0B\x0C\x0E\x1F\x7Fb"));
		$this->assertSame('ab', Text::clean("a\u{0080}\u{009F}\u{FFFE}\u{FFFF}\u{FDD0}\u{1FFFE}\u{10FFFF}b"));
	}

	public function testCleanRemovesBidirectionalControls()
	{
		// "abc<RLO>def" displays as "abcfed": a label that reads as something it is not.
		$this->assertSame('abcdef', Text::clean("abc\u{202E}def"));
		$this->assertSame('ab', Text::clean("\u{202A}\u{202B}\u{202C}\u{202D}\u{2066}\u{2067}\u{2068}\u{2069}\u{200E}\u{200F}\u{061C}a\u{FEFF}b"));
	}

	public function testCleanFoldsWhitespaceToOneLine()
	{
		$this->assertSame('a b c d', Text::clean("  a\r\n\tb\u{2028}c\u{2029}   d \n"));
	}

	public function testCleanHoldsTextToTheLimit()
	{
		$limits = new Limits(maxTextLength: 5);
		$this->assertSame('ééééé', Text::clean('ééééé', $limits));
		$this->expectException(LimitExceededException::class);
		Text::clean('éééééé', $limits);
	}

	public function testCleanRefusesHugeTextBeforeScanningIt()
	{
		try {
			Text::clean(str_repeat('a', 5_000_000), new Limits(maxTextLength: 10));
			$this->fail('expected a LimitExceededException');
		} catch (LimitExceededException $e) {
			$this->assertSame('maxTextLength', $e->getLimit());
			$this->assertSame(10, $e->getAllowed());
		}
	}

	#[DataProvider('markup')]
	public function testEscapeNeutralisesMarkup(string $text)
	{
		$escaped = Text::escape($text);
		$this->assertStringNotContainsString('<', $escaped);
		$this->assertStringNotContainsString('>', $escaped);
		$this->assertStringNotContainsString('"', $escaped);
		$this->assertStringNotContainsString("'", $escaped);
		$this->assertDoesNotMatchRegularExpression('/&(?!(amp|lt|gt|quot|apos|#039);)/', $escaped);
	}

	public static function markup(): array
	{
		return [
			['<script>alert(1)</script>'],
			['" onload="alert(1)'],
			["' onmouseover='x"],
			['&lt;already&gt; &amp; &#x3C;'],
			[']]><svg/onload=alert(1)>'],
			['&xxe;<!ENTITY x SYSTEM "file:///etc/passwd">'],
			["\xC0\xBCimg src=x\xC0\xBE"],
		];
	}

	public function testLengthAndCharsCountCodePoints()
	{
		$this->assertSame(4, Text::length('aé日🎉'));
		$this->assertSame(['a', 'é', '日', '🎉'], Text::chars('aé日🎉'));
		$this->assertSame([], Text::chars(''));
	}

	public function testWidthFollowsTheCharacters()
	{
		$this->assertSame(0.0, Text::width('', 12));
		$this->assertGreaterThan(Text::width('iiii', 12), Text::width('MMMM', 12));
		$this->assertGreaterThan(Text::width('abc', 12), Text::width('abc', 12, true));
		$this->assertEqualsWithDelta(24.0, Text::width('日本', 12), 0.001);
		$this->assertEqualsWithDelta(Text::width('e', 12), Text::width("e\u{0301}", 12), 0.001);
		$this->assertEqualsWithDelta(Text::width('a', 10) + 6.0, Text::width('aé', 10), 0.001);
	}

	public function testFitShortensWithAnEllipsis()
	{
		$this->assertSame('short', Text::fit('short', 500, 12));
		$fitted = Text::fit('A considerably longer label than fits', 80, 12);
		$this->assertStringEndsWith("\u{2026}", $fitted);
		$this->assertLessThanOrEqual(80, Text::width($fitted, 12));
		$this->assertSame('', Text::fit('anything', 3, 12));
		$this->assertSame('', Text::fit('anything', -5, 12));
		$this->assertStringEndsWith("\u{2026}", Text::fit('日本語のラベルは長い', 60, 12));
	}
}
