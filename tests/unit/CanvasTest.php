<?php

use Belisoful\Charts\Animation;
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\Exception\RenderException;
use Belisoful\Charts\ImageFormat;
use Belisoful\Charts\Limits;
use Belisoful\Charts\Render\Curve;
use Belisoful\Charts\Render\GdCanvas;
use Belisoful\Charts\Render\Motion;
use Belisoful\Charts\Render\Path;
use Belisoful\Charts\Render\Style;
use Belisoful\Charts\Render\SvgCanvas;
use Belisoful\Charts\Render\TextStyle;
use Belisoful\Charts\Style\Color;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/RenderTest.php';

class CanvasTest extends TestCase
{
	use ChartAssertions;

	private function svg(?Animation $animation = null, ?Limits $limits = null): SvgCanvas
	{
		return new SvgCanvas(200, 100, $limits ?? new Limits(), 'c', $animation);
	}

	public function testSvgShapes()
	{
		$canvas = $this->svg();
		$red = Color::parse('red');
		$canvas->rect(10, 10, -5, -5, Style::fill($red));
		$canvas->line(0, 0, 10.456, 10, Style::stroke($red, 2, [4, 2], true));
		$canvas->circle(5, 5, -3, new Style($red->withAlpha(0.5), $red->withAlpha(0.25), 1.5));
		$canvas->polygon([[0, 0], [10, 0], [5, 5]], new Style());
		$canvas->polygon([[0, 0]], Style::fill($red));
		$canvas->path((new Path())->moveTo(0, 0)->lineTo(5, 5)->curveTo(1, 2, 3, 4, 5, 6)->close(), Style::fill($red));
		$canvas->path(new Path(), Style::fill($red));
		$canvas->text(5, 5, 'a < b & "c"', (new TextStyle(12, $red->withAlpha(0.5), true))->at(TextStyle::END, TextStyle::TOP, -45));
		$canvas->text(5, 5, 'mid', (new TextStyle(10, $red))->at(TextStyle::MIDDLE, TextStyle::BOTTOM));
		$canvas->text(5, 5, '', new TextStyle(10, $red));
		$canvas->beginGroup('tip <1>');
		$canvas->beginClip(0, 0, -5, 10);
		$canvas->endClip();
		$canvas->endGroup();
		$canvas->endGroup();
		$canvas->beginGroup();
		$svg = $canvas->finish('T & <t>', 'D', 'Arial, sans-serif', true);
		$this->assertSafeSvg($svg);
		$this->assertStringContainsString('<rect x="5" y="5" width="5" height="5" fill="#ff0000"/>', $svg);
		$this->assertStringContainsString('<line x1="0" y1="0" x2="10.46" y2="10" stroke="#ff0000" stroke-width="2" stroke-dasharray="4 2" shape-rendering="crispEdges"/>', $svg);
		$this->assertStringContainsString('<circle cx="5" cy="5" r="0" fill="#ff0000" fill-opacity="0.5" stroke="#ff0000" stroke-width="1.5" stroke-opacity="0.25" stroke-linejoin="round" stroke-linecap="round"/>', $svg);
		$this->assertStringContainsString('<polygon points="0,0 10,0 5,5" fill="none"/>', $svg);
		$this->assertStringContainsString('<path d="M0 0L5 5C1 2 3 4 5 6Z" fill="#ff0000"/>', $svg);
		$this->assertStringContainsString('fill-opacity="0.5" text-anchor="end" font-weight="bold" transform="rotate(-45 5 5)">a &lt; b &amp; &quot;c&quot;</text>', $svg);
		$this->assertStringContainsString('<g><title>tip &lt;1&gt;</title>', $svg);
		$this->assertStringContainsString('<clipPath id="c-c1"><rect x="0" y="0" width="0" height="10"/></clipPath><g clip-path="url(#c-c1)">', $svg);
		$this->assertStringContainsString('<title id="c-title">T &amp; &lt;t&gt;</title>', $svg);
		$this->assertStringEndsWith('</g></svg>', $svg, 'a group left open is closed');
		$this->assertSame(1, substr_count($svg, '<polygon'));
		$this->assertGreaterThan(0, $canvas->textWidth('abc', new TextStyle(10, $red)));
	}

	public function testSvgCoordinatesAreAlwaysBoundedNumbers()
	{
		$canvas = $this->svg();
		$canvas->rect(1.0e30, -1.0e30, 0.004, 0.006, Style::fill(Color::parse('red')));
		$svg = $canvas->finish('', '', 'Arial');
		$this->assertStringContainsString('<rect x="1000000" y="-1000000" width="0" height="0.01"', $svg);
		foreach ([NAN, INF, -INF] as $bad) {
			try {
				$this->svg()->line(0, 0, $bad, 0, Style::stroke(Color::parse('red')));
				$this->fail('expected a RenderException');
			} catch (RenderException $e) {
				$this->assertStringContainsString('not a finite number', $e->getMessage());
			}
		}
	}

	public function testSvgNumbersIgnoreTheLocale()
	{
		$before = setlocale(LC_NUMERIC, '0');
		if (setlocale(LC_NUMERIC, 'de_DE.UTF-8', 'de_DE', 'fr_FR.UTF-8', 'fr_FR') === false) {
			$this->markTestSkipped('No locale with a decimal comma is installed.');
		}
		try {
			$canvas = $this->svg();
			$canvas->circle(1.5, 2.25, 0.5, Style::fill(Color::parse('red')->withAlpha(0.5)));
			$svg = $canvas->finish('', '', 'Arial');
			$this->assertStringContainsString('cx="1.5" cy="2.25" r="0.5" fill="#ff0000" fill-opacity="0.5"', $svg);
			$this->assertSafeSvg(Chart::of(ChartType::Line)->addSeries('s', [1.5, 2.5])->toSvg());
		} finally {
			setlocale(LC_NUMERIC, $before);
		}
	}

	#[DataProvider('badPrefixes')]
	public function testSvgRefusesABadIdentifierPrefix(string $prefix)
	{
		$this->expectException(RenderException::class);
		new SvgCanvas(10, 10, new Limits(), $prefix);
	}

	public static function badPrefixes(): array
	{
		return [[''], ['1a'], ['a b'], ['a"b'], ['a<'], [str_repeat('a', 41)], ["a\n"], ['é']];
	}

	public function testSvgHoldsOutputToTheLimit()
	{
		$canvas = $this->svg(null, new Limits(maxOutputBytes: 300));
		$this->expectException(LimitExceededException::class);
		for ($i = 0; $i < 100; $i++) {
			$canvas->rect(0, 0, 1, 1, Style::fill(Color::parse('red')));
		}
	}

	public function testAnimationIsAConstantStylesheet()
	{
		$canvas = $this->svg(new Animation(500, 0));
		$red = Color::parse('red');
		$canvas->rect(0, 0, 5, 5, Style::fill($red, Motion::GrowUp, 3));
		$canvas->path((new Path())->moveTo(0, 0)->lineTo(5, 5), new Style(null, $red, 1, [], false, Motion::Draw, 99));
		$canvas->path((new Path())->moveTo(0, 0)->lineTo(5, 5), new Style(null, $red, 1, [2, 2], false, Motion::Draw));
		$svg = $canvas->finish('', '', 'Arial');
		$this->assertSafeSvg($svg);
		$this->assertStringContainsString('class="pc-a pc-gu"/>', $svg, 'with no stagger there are no delay classes');
		$this->assertStringContainsString('pathLength="1"', $svg);
		$this->assertSame(1, substr_count($svg, 'pathLength'), 'a dashed line is not drawn in, or its dashes would be lost');
		$this->assertStringNotContainsString('pc-s1', $svg);
		$sheet = SvgCanvas::stylesheet(new Animation(500, 25));
		$this->assertStringStartsWith('@media (prefers-reduced-motion:no-preference){', $sheet);
		$this->assertStringContainsString('animation-duration:500ms', $sheet);
		$this->assertStringContainsString('.pc-s30{animation-delay:750ms}', $sheet);
		$this->assertStringNotContainsString('pc-s31', $sheet);
		$staggered = $this->svg(new Animation());
		$staggered->rect(0, 0, 5, 5, Style::fill($red, Motion::Fade, 99));
		$this->assertStringContainsString('class="pc-a pc-f pc-s30"', $staggered->finish('', '', 'Arial'));
		$still = $this->svg();
		$still->rect(0, 0, 5, 5, Style::fill($red, Motion::Pop, 2));
		$this->assertStringNotContainsString('class', $still->finish('', '', 'Arial'));
		// Whatever a chart holds, its stylesheet is this and only this.
		$chart = Chart::of(ChartType::Bar)->setTitle('}</style><script>alert(1)</script>')->setCategories(['} body{display:none}'])->addSeries('@import url(evil)', [1])->setAnimation(true);
		$document = $this->assertSafeSvg($chart->toSvg());
		$this->assertSame($this->defaultStylesheet(), $document->getElementsByTagName('style')->item(0)->textContent);
		foreach ([[1, 0], [10001, 0], [100, -1], [100, 1001]] as [$duration, $stagger]) {
			try {
				new Animation($duration, $stagger);
				$this->fail('expected an InvalidDataException');
			} catch (InvalidDataException $e) {
				$this->assertStringContainsString('animation', $e->getMessage());
			}
		}
	}

	public function testPath()
	{
		$path = (new Path())->lineTo(1, 2);
		$this->assertSame([['M', 1.0, 2.0]], $path->commands());
		$this->assertTrue($path->isEmpty());
		$circle = (new Path())->arc(0, 0, 10, 0, 2 * M_PI);
		$this->assertCount(5, $circle->commands());
		$outline = $circle->flatten(16)[0]['points'];
		foreach ($outline as [$x, $y]) {
			$this->assertEqualsWithDelta(10.0, hypot($x, $y), 0.01, 'the curves stay on the circle');
		}
		$this->assertCount(2, (new Path())->arc(0, 0, 10, 0, -0.5)->commands());
		$this->assertCount(65, (new Path())->arc(0, 0, 10, 0, 1.0e6)->commands(), 'an absurd sweep is bounded');
		$slice = Path::sector(0, 0, 10, 0, 0, M_PI / 2);
		$this->assertSame(['M', 'L', 'C', 'Z'], array_column($slice->commands(), 0));
		$ring = Path::sector(0, 0, 10, 5, 0, M_PI / 2);
		$this->assertSame(['M', 'C', 'L', 'C', 'Z'], array_column($ring->commands(), 0));
		$disc = Path::sector(0, 0, 10, 0, 0, 2 * M_PI);
		$this->assertSame('M', $disc->commands()[0][0]);
		$this->assertNotSame([0.0, 0.0], array_slice($disc->commands()[0], 1), 'a whole disc has no seam to its centre');
		$whole = Path::sector(0, 0, 10, 5, 0, 2 * M_PI)->flatten(4);
		$this->assertCount(2, $whole);
		$this->assertTrue($whole[0]['closed'] && $whole[1]['closed']);
		$open = (new Path())->moveTo(0, 0)->lineTo(1, 1)->moveTo(5, 5)->lineTo(6, 6)->moveTo(9, 9)->flatten();
		$this->assertCount(2, $open);
		$this->assertFalse($open[0]['closed']);
	}

	public function testCurves()
	{
		$points = [[0.0, 0.0], [1.0, 1.0], [2.0, 0.0]];
		$this->assertSame([], Curve::segments([[0.0, 0.0]], Curve::LINEAR));
		$this->assertCount(2, Curve::segments($points, Curve::LINEAR));
		$step = Curve::segments($points, Curve::STEP);
		$this->assertCount(4, $step);
		$this->assertSame([1.0, 0.0], array_slice($step[0], 4), 'a step holds the value, then jumps');
		$monotone = Curve::segments($points, Curve::MONOTONE);
		$this->assertSame(0.0, $monotone[0][3] - 1.0, 'the tangent at a peak is flat');
		$this->assertCount(1, Curve::segments([[0.0, 0.0], [1.0, 1.0]], Curve::MONOTONE));
		// Points that double back cannot be interpolated monotonically and take the spline.
		$loop = Curve::segments([[0.0, 0.0], [1.0, 1.0], [0.5, 2.0]], Curve::MONOTONE);
		$this->assertSame(Curve::segments([[0.0, 0.0], [1.0, 1.0], [0.5, 2.0]], Curve::CARDINAL), $loop);
		$reversed = Curve::reverse($points[0], $monotone);
		$this->assertSame([0.0, 0.0], array_slice($reversed[1], 4));
		$this->assertSame([$monotone[1][2], $monotone[1][3]], array_slice($reversed[0], 0, 2));
		foreach (Curve::segments([[0.0, 5.0], [1.0, 5.0], [1.0, 9.0], [3.0, 1.0e9]], Curve::MONOTONE) as $segment) {
			foreach ($segment as $number) {
				$this->assertTrue(is_finite($number));
			}
		}
	}

	#[RequiresPhpExtension('gd')]
	public function testGdWritesEveryFormatItSupports()
	{
		$chart = Chart::of(ChartType::Line)->setSize(120, 80)->setTitle('Ünïcödé')->setCategories(['a', 'b'])->addSeries('s', [1, 2])->addSeries('t', [2, 1]);
		$signatures = [ImageFormat::Png->value => "\x89PNG", ImageFormat::Jpeg->value => "\xFF\xD8\xFF", ImageFormat::Gif->value => 'GIF8', ImageFormat::Webp->value => 'RIFF'];
		foreach ([ImageFormat::Png, ImageFormat::Jpeg, ImageFormat::Gif, ImageFormat::Webp] as $format) {
			if (!$format->isSupported()) {
				continue;
			}
			$bytes = $chart->toImage($format);
			$this->assertStringStartsWith($signatures[$format->value], $bytes);
			$this->assertSame([120, 80], array_slice(getimagesizefromstring($bytes), 0, 2));
		}
		$this->assertSame([360, 240], array_slice(getimagesizefromstring($chart->toImage(ImageFormat::Png, null, 90, 3)), 0, 2));
		$this->assertStringStartsWith('data:image/png;base64,iVBOR', $chart->toDataUri(ImageFormat::Png));
	}

	#[RequiresPhpExtension('gd')]
	#[DataProviderExternal(RenderTest::class, 'charts')]
	public function testGdDrawsEveryType(Chart $chart)
	{
		$chart->setSize(240, 160)->setShowValues(true)->setSmooth(true);
		$image = imagecreatefromstring($chart->toImage());
		$this->assertSame(240, imagesx($image));
		$colors = [];
		for ($x = 0; $x < 240; $x += 3) {
			for ($y = 0; $y < 160; $y += 3) {
				$colors[imagecolorat($image, $x, $y)] = true;
			}
		}
		$this->assertGreaterThan(2, count($colors), 'something was drawn');
		$this->assertNotSame('', $chart->setHorizontal(true)->setTheme('print')->toImage(ImageFormat::Jpeg));
	}

	#[RequiresPhpExtension('gd')]
	public function testGdHoldsImagesToTheLimits()
	{
		$limits = new Limits(maxRasterPixels: 10_000);
		$this->assertInstanceOf(GdCanvas::class, new GdCanvas(100, 100, $limits));
		foreach ([[101, 100, 'maxRasterPixels'], [5000, 1, 'maxWidth'], [1, 5000, 'maxHeight']] as [$width, $height, $limit]) {
			try {
				new GdCanvas($width, $height, $limits);
				$this->fail("expected {$limit}");
			} catch (LimitExceededException $e) {
				$this->assertSame($limit, $e->getLimit());
			}
		}
		$this->expectException(LimitExceededException::class);
		Chart::of(ChartType::Bar, new Limits(maxRasterPixels: 100_000))->setSize(400, 300)->addSeries('s', [1])->toImage();
	}

	#[RequiresPhpExtension('gd')]
	#[DataProvider('badFonts')]
	public function testGdRefusesAFontFileItShouldNotRead(string $path)
	{
		$this->expectException(RenderException::class);
		new GdCanvas(10, 10, new Limits(), $path);
	}

	public static function badFonts(): array
	{
		return [['/etc/passwd'], ['/nonexistent/font.ttf'], [__FILE__], ["/etc/passwd\0.ttf"], ['php://filter/resource=/etc/passwd.ttf'], ['http://example.com/font.ttf'], [__DIR__]];
	}

	#[RequiresPhpExtension('gd')]
	public function testGdDrawsWithAFontFile()
	{
		$font = null;
		foreach (['/System/Library/Fonts/Supplemental/Arial.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', '/usr/share/fonts/dejavu/DejaVuSans.ttf', '/Library/Fonts/Arial.ttf'] as $candidate) {
			if (is_file($candidate)) {
				$font = $candidate;
				break;
			}
		}
		if ($font === null || !function_exists('imagettftext')) {
			$this->markTestSkipped('No TrueType font or FreeType support to test with.');
		}
		$chart = Chart::of(ChartType::Bar)->setSize(200, 150)->setTitle('Größe 日本')->setCategories(array_map(fn ($i) => "Category {$i}", range(1, 12)))->addSeries('s', range(1, 12));
		$chart->getYAxis()->setTitle('Rotated');
		$this->assertStringStartsWith("\x89PNG", $chart->toImage(ImageFormat::Png, $font, 90, 2));
		$canvas = new GdCanvas(50, 50, new Limits(), $font);
		$this->assertGreaterThan($canvas->textWidth('i', new TextStyle(12, Color::parse('black'))), $canvas->textWidth('MMM', new TextStyle(12, Color::parse('black'))));
	}

	#[RequiresPhpExtension('gd')]
	public function testGdShapes()
	{
		$canvas = new GdCanvas(60, 40, new Limits(), null, 9);
		$blue = Color::parse('blue');
		$canvas->rect(50, 30, -40, -20, new Style($blue, $blue, 2));
		$canvas->line(0, 0, 60, 40, Style::stroke($blue, 3, [4, 0, 2]));
		$canvas->line(0, 0, 60, 40, Style::stroke($blue, 0.2, [3, 3]));
		$canvas->line(0, 0, 60, 40, new Style());
		$canvas->circle(30, 20, 8, new Style($blue->withAlpha(0.5), $blue));
		$canvas->circle(30, 20, 0, Style::fill($blue));
		$canvas->polygon([[0, 0], [5, 0]], Style::fill($blue));
		$canvas->polygon([[0, 0], [5, 0], [5, 5]], new Style($blue, $blue));
		$canvas->path(Path::sector(30, 20, 15, 8, 0, 2 * M_PI), new Style($blue, $blue));
		$canvas->beginGroup('tip');
		$canvas->beginClip(10, 10, 20, 20);
		$canvas->beginClip(0, 0, 15, 15);
		$canvas->rect(0, 0, 60, 40, Style::fill(Color::parse('red')));
		$canvas->endClip();
		$canvas->endClip();
		$canvas->endGroup();
		$style = new TextStyle(11, $blue);
		foreach ([[TextStyle::START, TextStyle::TOP, 0.0], [TextStyle::MIDDLE, TextStyle::MIDDLE, -90.0], [TextStyle::END, TextStyle::BOTTOM, -45.0]] as [$anchor, $baseline, $angle]) {
			$canvas->text(30, 20, 'Tëxt', $style->at($anchor, $baseline, $angle));
		}
		$canvas->text(1, 1, '', $style);
		foreach ([8, 11, 13, 16, 20] as $size) {
			$this->assertGreaterThan(0, $canvas->textWidth('ab', new TextStyle($size, $blue)));
		}
		$image = imagecreatefromstring($canvas->finish(ImageFormat::Png));
		// Inside both clips the red rectangle landed; outside the inner one it did not.
		$this->assertSame(0xFF0000, imagecolorat($image, 12, 12) & 0xFFFFFF);
		$this->assertNotSame(0xFF0000, imagecolorat($image, 22, 26) & 0xFFFFFF);
		foreach ([fn () => $canvas->finish(ImageFormat::Svg), fn () => new GdCanvas(0, 10, new Limits())] as $bad) {
			try {
				$bad();
				$this->fail('expected a RenderException');
			} catch (RenderException $e) {
				$this->assertNotSame('', $e->getMessage());
			}
		}
	}
}
