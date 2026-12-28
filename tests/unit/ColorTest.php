<?php

use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Style\Color;
use Belisoful\Charts\Style\ColorRamp;
use Belisoful\Charts\Style\Palette;
use Belisoful\Charts\Style\Theme;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ColorTest extends TestCase
{
	#[DataProvider('colors')]
	public function testParsesTheDocumentedForms(string $text, string $expected)
	{
		$this->assertSame($expected, (string) Color::parse($text));
	}

	public static function colors(): array
	{
		return [
			['#fff', '#ffffff'], ['#FA0', '#ffaa00'], ['#12345678', '#12345678'], ['#1234', '#11223344'], ['#0072B2', '#0072b2'],
			['red', '#ff0000'], ['RebeccaPurple', '#663399'], [' teal ', '#008080'], ['transparent', '#00000000'],
			['rgb(255, 0, 0)', '#ff0000'], ['rgb(100% 0% 50%)', '#ff0080'], ['rgba(0,0,255,0.5)', '#0000ff80'], ['rgb(0 0 255 / 50%)', '#0000ff80'],
			['rgb(999,-5,3)', '#ff0003'], ['hsl(0, 100%, 50%)', '#ff0000'], ['hsl(120deg 100% 25%)', '#008000'], ['hsla(240,100%,50%,.5)', '#0000ff80'],
			['hsl(-120, 100%, 50%)', '#0000ff'], ['hsl(0, 0%, 100%)', '#ffffff'],
		];
	}

	#[DataProvider('notColors')]
	public function testRefusesEverythingElse(string $text)
	{
		$this->expectException(InvalidDataException::class);
		Color::parse($text);
	}

	public static function notColors(): array
	{
		return [
			[''], ['#'], ['#12'], ['#12345'], ['#1234567'], ['#123456789'], ['#ggg'], ['notacolour'],
			['url(#x)'], ['url(javascript:alert(1))'], ['red;fill:url(http://evil.example/)'], ['red" onload="alert(1)'],
			['#fff"/><script>alert(1)</script>'], ['expression(alert(1))'], ['var(--x)'], ['rgb(1,2)'], ['rgb(1,2,3,4,5)'],
			['rgb(a,b,c)'], ['rgb(1e9,0,0)'], ['hsl(0,100,50)'], ["red\n"], ["#fff\0"], [str_repeat('a', 65)], ['currentColor'], ['inherit'],
		];
	}

	public function testChannelsAreClamped()
	{
		$color = new Color(300, -20, 128, 2.0);
		$this->assertSame([255, 0, 128, 1.0], [$color->r, $color->g, $color->b, $color->a]);
		$this->assertSame(1.0, (new Color(0, 0, 0, NAN))->a);
		$this->assertSame(0.0, (new Color(0, 0, 0, -1))->a);
		$this->assertSame('#000000', (string) Color::hsl(NAN, NAN, NAN));
		$this->assertSame('#808080', (string) Color::hsl(INF, 0, 0.5));
	}

	public function testDerivedColours()
	{
		$black = Color::parse('black');
		$white = Color::parse('white');
		$this->assertSame('#808080', $black->mix($white, 0.5)->hex());
		$this->assertSame('#000000', $black->mix($white, -3)->hex());
		$this->assertSame('#ffffff', $black->mix($white, 9)->hex());
		$this->assertSame('#000000', $black->mix($white, NAN)->hex());
		$this->assertSame(0.25, $black->withAlpha(0.25)->a);
		$this->assertSame('#ffffff', $black->contrasting()->hex());
		$this->assertSame('#000000', $white->contrasting()->hex());
		$this->assertSame('#000000', Color::parse('#F0E442')->contrasting()->hex());
		$this->assertEqualsWithDelta(1.0, $white->luminance(), 0.0001);
		$this->assertSame('#0a0b0c', Color::fromInt(0x0A0B0C)->hex());
	}

	public function testPalette()
	{
		$palette = new Palette(['#000', Color::parse('white')]);
		$this->assertSame('#000000', $palette->color(0)->hex());
		$this->assertSame('#ffffff', $palette->color(1)->hex());
		$this->assertSame('#000000', $palette->color(2)->hex());
		$this->assertSame('#ffffff', $palette->color(-1)->hex());
		$this->assertCount(2, $palette->colors());
		foreach (Palette::NAMES as $name) {
			$this->assertGreaterThan(2, count(Palette::named($name)->colors()));
		}
		$this->assertSame('#0072b2', Palette::okabeIto()->color(0)->hex());
	}

	#[DataProvider('badPalettes')]
	public function testPaletteRefusesBadColours(array $colors)
	{
		$this->expectException(InvalidDataException::class);
		new Palette($colors);
	}

	public static function badPalettes(): array
	{
		return [[[]], [array_fill(0, 65, '#fff')], [['nope']], [[42]], [[['#fff']]], [[null]]];
	}

	public function testUnknownNamesAreRefused()
	{
		foreach ([fn () => Palette::named('rainbow'), fn () => ColorRamp::named('jet'), fn () => Theme::named('neon')] as $call) {
			try {
				$call();
				$this->fail('expected an InvalidDataException');
			} catch (InvalidDataException $e) {
				$this->assertStringContainsString('Unknown', $e->getMessage());
			}
		}
	}

	public function testColorRamp()
	{
		$ramp = new ColorRamp(['#000000', '#ffffff']);
		$this->assertSame('#000000', $ramp->at(0)->hex());
		$this->assertSame('#808080', $ramp->at(0.5)->hex());
		$this->assertSame('#ffffff', $ramp->at(1)->hex());
		$this->assertSame('#000000', $ramp->at(-5)->hex());
		$this->assertSame('#ffffff', $ramp->at(5)->hex());
		$this->assertSame('#000000', $ramp->at(NAN)->hex());
		$this->assertFalse($ramp->isDiverging());
		$this->assertTrue(ColorRamp::named('diverging')->isDiverging());
		foreach (ColorRamp::NAMES as $name) {
			$this->assertInstanceOf(Color::class, ColorRamp::named($name)->at(0.3));
		}
		// The sequential ramps run in order of lightness, which is what makes them honest.
		foreach (['viridis', 'blues', 'oranges', 'grays'] as $name) {
			$ramp = ColorRamp::named($name);
			$previous = $ramp->at(0)->luminance();
			$rising = $ramp->at(1)->luminance() > $previous;
			for ($t = 0.1; $t <= 1.0; $t += 0.1) {
				$now = $ramp->at($t)->luminance();
				$this->assertTrue($rising ? $now >= $previous - 0.001 : $now <= $previous + 0.001, "{$name} is monotone in lightness");
				$previous = $now;
			}
		}
		$this->expectException(InvalidDataException::class);
		new ColorRamp(['#fff']);
	}

	public function testTheme()
	{
		foreach (Theme::NAMES as $name) {
			$this->assertInstanceOf(Theme::class, Theme::named($name));
		}
		$theme = Theme::light()->withFontFamily(' "Fira Sans" ,Arial,  sans-serif')->withFontSize(14)->withBackground(Color::parse('#eee'))->withPalette(Palette::named('tableau'));
		$this->assertSame('Fira Sans, Arial, sans-serif', $theme->fontFamily);
		$this->assertSame(14.0, $theme->fontSize);
		$this->assertSame('#eeeeee', $theme->background->hex());
		$this->assertSame('#4e79a7', $theme->palette->color(0)->hex());
		$this->assertSame(0.0, Theme::print()->background->a);
		$this->assertGreaterThan(Theme::dark()->background->luminance(), Theme::dark()->text->luminance());
	}

	#[DataProvider('badFonts')]
	public function testFontFamiliesCannotCarryMarkupOrCss(string $family)
	{
		$this->expectException(InvalidDataException::class);
		Theme::fontFamily($family);
	}

	public static function badFonts(): array
	{
		return [
			[''], ['Arial;}</style><script>alert(1)</script>'], ['url(http://evil.example/font.woff)'], ['Arial" onload="x'],
			["Arial\nsans"], ['a,b,c,d,e,f,g'], [str_repeat('a', 49)], ['Arial,,sans-serif'], ['-webkit-x'], ['Ar&ial'], [str_repeat('a,', 200)],
		];
	}

	public function testFontSizeRange()
	{
		foreach ([5.9, 48.1, NAN, INF, -1.0] as $size) {
			try {
				Theme::light()->withFontSize($size);
				$this->fail('expected an InvalidDataException');
			} catch (InvalidDataException $e) {
				$this->assertStringContainsString('font size', $e->getMessage());
			}
		}
	}
}
