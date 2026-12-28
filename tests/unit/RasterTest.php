<?php

use Belisoful\Charts\Annotation;
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Exception\ChartException;
use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\Exception\RenderException;
use Belisoful\Charts\ImageFormat;
use Belisoful\Charts\Limits;
use Belisoful\Charts\Raster\CommandRasterizer;
use Belisoful\Charts\Raster\FontFile;
use Belisoful\Charts\Raster\GdRasterizer;
use Belisoful\Charts\Raster\ImagickRasterizer;
use Belisoful\Charts\Raster\Rasterizer;
use Belisoful\Charts\Raster\Rasterizers;
use Belisoful\Charts\Raster\RasterJob;
use Belisoful\Charts\Raster\SystemFont;
use Belisoful\Charts\Render\ImagickCanvas;
use Belisoful\Charts\Render\Path;
use Belisoful\Charts\Render\Style;
use Belisoful\Charts\Render\SvgCanvas;
use Belisoful\Charts\Render\TextStyle;
use Belisoful\Charts\Series;
use Belisoful\Charts\Style\Color;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\RequiresFunction;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/RenderTest.php';
require_once __DIR__ . '/AdversarialTest.php';

/**
 * A rasterizer that returns what the test tells it to.
 */
final class CannedRasterizer implements Rasterizer
{
	public ?RasterJob $job = null;

	public function __construct(private string $name, private string $bytes, private bool $available = true)
	{
	}

	public function name(): string
	{
		return $this->name;
	}

	public function isAvailable(): bool
	{
		return $this->available;
	}

	public function supports(ImageFormat $format): bool
	{
		return $this->available && $format === ImageFormat::Png;
	}

	public function rasterize(RasterJob $job): string
	{
		$this->job = $job;
		return $this->bytes;
	}
}

class RasterTest extends TestCase
{
	use ChartAssertions;

	/** The smallest PNG there is. */
	private const PNG = "\x89PNG\r\n\x1A\n\0\0\0\rIHDR\0\0\0\1\0\0\0\1\x08\x06\0\0\0\x1F\x15\xC4\x89\0\0\0\rIDATx\x9Cc\xF8\xFF\xFF?\0\x05\xFE\x02\xFE\xA75\x81\x84\0\0\0\0IEND\xAEB`\x82";

	/** Text that attacks a rasterizer rather than a browser. */
	private const RASTER_PAYLOADS = [
		'@/etc/passwd',
		'@' . __FILE__,
		'%[fx:1/0]%w%h%i%d%m%[pixel:p{0,0}]',
		"' image over 0,0 0,0 '/etc/passwd' '",
		"') pop graphic-context push graphic-context",
		'url(/etc/passwd) msl:/etc/passwd ephemeral:/etc/passwd',
		'100% of 45%',
		'-font /etc/passwd -write /tmp/x',
		'\\\\\'\\"\\',
	];

	protected function tearDown(): void
	{
		Rasterizers::reset();
	}

	private static function chart(): Chart
	{
		return Chart::of(ChartType::Bar)->setSize(120, 80)->setTitle('Sales')->setCategories(['a', 'b', 'c'])->addSeries('s', [3, 5, 2]);
	}

	private static function fake(string $mode, float $timeout = 20.0, array $environment = []): CommandRasterizer
	{
		return new CommandRasterizer('fake', [PHP_BINARY, dirname(__DIR__) . '/test_tools/fake-converter.php', $mode, '{format}', '{width}', '{height}'], [ImageFormat::Png], $timeout, $environment);
	}

	/**
	 * @return list<Rasterizer> the rasterizers that draw in this process
	 */
	private static function drawing(): array
	{
		return array_values(array_filter([new GdRasterizer(), new GdRasterizer(false), new ImagickRasterizer()], fn (Rasterizer $r) => $r->isAvailable()));
	}

	public function testTheBuiltInOrder()
	{
		$this->assertSame(['gd', 'imagick'], array_map(fn (Rasterizer $r) => $r->name(), Rasterizers::all()));
		$this->assertInstanceOf(GdRasterizer::class, Rasterizers::named('gd'));
		$this->assertInstanceOf(ImagickRasterizer::class, Rasterizers::named('imagick'));
		foreach (Rasterizers::all() as $rasterizer) {
			$this->assertFalse($rasterizer->supports(ImageFormat::Svg));
			$this->assertSame($rasterizer->isAvailable(), in_array($rasterizer, Rasterizers::available(), false));
			if (!$rasterizer->isAvailable()) {
				foreach (ImageFormat::cases() as $format) {
					$this->assertFalse($rasterizer->supports($format));
				}
			}
		}
		$this->assertSame(extension_loaded('gd'), (new GdRasterizer())->isAvailable());
		$this->assertSame(extension_loaded('imagick'), (new ImagickRasterizer())->isAvailable());
		$this->assertTrue(ImageFormat::Svg->isSupported());
		$this->assertSame(Rasterizers::available() !== [], ImageFormat::Png->isSupported());
		$this->expectException(InvalidDataException::class);
		Rasterizers::named('photoshop');
	}

	public function testAnApplicationPrefersItsOwn()
	{
		$mine = new CannedRasterizer('mine', self::PNG);
		Rasterizers::prefer($mine);
		$this->assertSame(['mine', 'gd', 'imagick'], array_map(fn (Rasterizer $r) => $r->name(), Rasterizers::all()));
		$this->assertSame($mine, Rasterizers::choose(ImageFormat::Png));
		$this->assertSame($mine, Rasterizers::named('mine'));
		$this->assertTrue(ImageFormat::Png->isSupported());
		$this->assertSame(self::PNG, self::chart()->toImage());
		$this->assertSame('data:image/png;base64,' . base64_encode(self::PNG), self::chart()->toDataUri(ImageFormat::Png));
		// One of the same name takes the place of the one listed.
		$gd = new CannedRasterizer('gd', self::PNG, false);
		Rasterizers::prefer($gd);
		$this->assertSame(['gd', 'mine', 'imagick'], array_map(fn (Rasterizer $r) => $r->name(), Rasterizers::all()));
		$this->assertSame($gd, Rasterizers::named('gd'));
		$this->assertSame($mine, Rasterizers::choose(ImageFormat::Png), 'one that is not available is passed over');
		Rasterizers::reset();
		$this->assertSame(['gd', 'imagick'], array_map(fn (Rasterizer $r) => $r->name(), Rasterizers::all()));
	}

	public function testNothingToDrawWithIsARenderException()
	{
		Rasterizers::prefer(new CannedRasterizer('gd', '', false), new CannedRasterizer('imagick', '', false));
		$this->assertFalse(ImageFormat::Png->isSupported());
		$this->assertSame([], Rasterizers::available());
		try {
			self::chart()->toImage(ImageFormat::Png, null, 90, 9);
			$this->fail('expected the scale to be refused first');
		} catch (InvalidDataException $e) {
			$this->assertStringContainsString('scale', $e->getMessage());
		}
		$this->expectException(RenderException::class);
		self::chart()->toImage();
	}

	public function testARasterizerIsGivenTheWholeJob()
	{
		$rasterizer = new CannedRasterizer('mine', self::PNG);
		$chart = self::chart()->setAnimation(true)->setTitle('<b>&"\'');
		$this->assertSame(self::PNG, $chart->toImage(ImageFormat::Png, '/a/font.ttf', 250, 3, $rasterizer));
		$job = $rasterizer->job;
		$this->assertSame([120, 80, 3, 360, 240], [$job->width, $job->height, $job->scale, $job->pixelWidth(), $job->pixelHeight()]);
		$this->assertSame([ImageFormat::Png, 100, '/a/font.ttf'], [$job->format, $job->quality, $job->fontFile]);
		$this->assertSame((new Limits())->maxWidth * 3, $job->limits->maxWidth);
		// The document a converter is given is still, sized in pixels, and as inert as any other.
		$svg = $job->svg();
		$this->assertSafeSvg($svg);
		$this->assertStringStartsWith('<?xml', $svg);
		$this->assertStringContainsString('width="360" height="240" viewBox="0 0 120 80"', $svg);
		$this->assertStringNotContainsString('<style', $svg);
		$this->assertStringNotContainsString('class=', $svg);
		$this->assertStringNotContainsString('<title>', $svg);
		$this->assertStringContainsString('&lt;b&gt;&amp;', $svg);
		// And it can draw the chart on a canvas of its own.
		$canvas = new SvgCanvas(120, 80, new Limits(), 'x');
		$job->draw($canvas);
		$this->assertStringContainsString('<rect', $canvas->finish('', '', 'sans-serif'));
		$this->assertSame(1, $rasterizer->job->quality === 100 ? 1 : 0);
		self::chart()->toImage(ImageFormat::Png, null, -5, 1, $rasterizer);
		$this->assertSame(1, $rasterizer->job->quality);
	}

	public function testWhatARasterizerReturnsIsHeldToTheFormatAndTheLimits()
	{
		foreach (['', 'GIF89a', '<html><script>alert(1)</script></html>', "\xFF\xD8\xFF\xE0", '<?xml version="1.0"?><svg/>'] as $bytes) {
			try {
				self::chart()->toImage(ImageFormat::Png, null, 90, 1, new CannedRasterizer('mine', $bytes));
				$this->fail('expected a RenderException');
			} catch (RenderException $e) {
				$this->assertStringContainsString('png', $e->getMessage());
			}
		}
		try {
			self::chart()->toImage(ImageFormat::Jpeg, null, 90, 1, new CannedRasterizer('mine', self::PNG));
			$this->fail('expected a RenderException');
		} catch (RenderException $e) {
			$this->assertStringContainsString('jpeg', $e->getMessage());
		}
		try {
			Chart::of(ChartType::Bar, new Limits(maxOutputBytes: 20))->addSeries('s', [1])->toImage(ImageFormat::Png, null, 90, 1, new CannedRasterizer('mine', self::PNG));
			$this->fail('expected a LimitExceededException');
		} catch (LimitExceededException $e) {
			$this->assertSame('maxOutputBytes', $e->getLimit());
		}
		$this->expectException(LimitExceededException::class);
		Chart::of(ChartType::Bar, new Limits(maxRasterPixels: 1000))->setSize(100, 100)->addSeries('s', [1])->toImage(ImageFormat::Png, null, 90, 1, new CannedRasterizer('mine', self::PNG));
	}

	public function testFormatsAreKnownByTheirFirstBytes()
	{
		$samples = [
			ImageFormat::Svg->value => ['<svg xmlns="http://www.w3.org/2000/svg"/>', '<?xml version="1.0"?><svg/>'],
			ImageFormat::Png->value => [self::PNG],
			ImageFormat::Jpeg->value => ["\xFF\xD8\xFF\xE0\0\x10JFIF"],
			ImageFormat::Webp->value => ["RIFF\x24\0\0\0WEBPVP8 "],
			ImageFormat::Gif->value => ['GIF89a....', 'GIF87a....'],
			ImageFormat::Avif->value => ["\0\0\0\x1Cftypavif\0\0\0\0", "\0\0\0\x1Cftypavis\0\0\0\0"],
		];
		foreach (ImageFormat::cases() as $format) {
			foreach ($samples as $name => $examples) {
				foreach ($examples as $bytes) {
					$this->assertSame($name === $format->value, $format->matches($bytes), "{$format->value} against a {$name} file");
				}
			}
			$this->assertFalse($format->matches(''));
			$this->assertFalse($format->matches('RIFF....WAVE'));
			$this->assertFalse($format->matches("\0\0\0\x1Cftypmp42"));
			$this->assertStringStartsWith('image/', $format->mimeType());
		}
		$this->assertSame('image/avif', ImageFormat::Avif->mimeType());
		$this->assertSame(['Content-Type' => 'image/avif', 'X-Content-Type-Options' => 'nosniff'], ImageFormat::Avif->headers());
	}

	public function testAFontFileIsALocalFontFile()
	{
		$directory = sys_get_temp_dir() . '/pc-font-' . bin2hex(random_bytes(6));
		mkdir($directory);
		file_put_contents($directory . '/Plain.TTF', 'x');
		file_put_contents($directory . '/notes.txt', 'x');
		try {
			$this->assertSame(realpath($directory . '/Plain.TTF'), FontFile::check($directory . '/./Plain.TTF'));
			foreach ([$directory . '/notes.txt', $directory . '/missing.ttf', $directory, "{$directory}/Plain.TTF\0", 'file://' . $directory . '/Plain.TTF', 'php://memory/x.ttf', '', '@' . $directory . '/Plain.TTF'] as $bad) {
				try {
					FontFile::check($bad);
					$this->fail('expected a RenderException');
				} catch (RenderException $e) {
					$this->assertStringNotContainsString($directory, $e->getMessage());
				}
			}
			// A system font is looked for among fixed places only, and not at all when confined.
			$pairs = [[$directory . '/missing.ttf', $directory . '/missing-bold.ttf'], [$directory . '/Plain.TTF', $directory . '/missing-bold.ttf']];
			$this->assertSame([$directory . '/Plain.TTF', $directory . '/Plain.TTF'], SystemFont::search($pairs, false));
			file_put_contents($directory . '/missing-bold.ttf', 'x');
			$this->assertSame([$directory . '/Plain.TTF', $directory . '/missing-bold.ttf'], SystemFont::search($pairs, false));
			$this->assertFalse(SystemFont::search($pairs, true));
			$this->assertFalse(SystemFont::search([], false));
		} finally {
			array_map('unlink', glob($directory . '/*'));
			rmdir($directory);
		}
		$found = SystemFont::find();
		$this->assertSame($found, SystemFont::find());
		if ($found !== null) {
			$this->assertCount(2, $found);
			$this->assertFileExists($found[0]);
			$this->assertFileExists($found[1]);
		}
	}

	#[DataProvider('badCommands')]
	public function testACommandIsFixedAndAbsolute(array $arguments)
	{
		$this->expectException(InvalidDataException::class);
		new CommandRasterizer(...$arguments);
	}

	public static function badCommands(): array
	{
		$program = PHP_BINARY;
		return [
			'no command' => [['x', []]],
			'a program found along PATH' => [['x', ['rsvg-convert', '-f', 'png']]],
			'a relative program' => [['x', ['./bin/convert']]],
			'a shell line' => [['x', ['/bin/sh -c "convert"', 7]]],
			'an empty argument' => [['x', [$program, '']]],
			'a null byte' => [['x', [$program, "a\0b"]]],
			'too many arguments' => [['x', array_merge([$program], array_fill(0, 64, 'a'))]],
			'a name with spaces' => [['my converter', [$program]]],
			'an upper-case name' => [['Converter', [$program]]],
			'an empty name' => [['', [$program]]],
			'svg as a raster format' => [['x', [$program], [ImageFormat::Svg]]],
			'a format that is not one' => [['x', [$program], ['png']]],
			'no time' => [['x', [$program], [ImageFormat::Png], 0.0]],
			'endless time' => [['x', [$program], [ImageFormat::Png], INF]],
			'time that is not a number' => [['x', [$program], [ImageFormat::Png], NAN]],
			'a bad variable name' => [['x', [$program], [ImageFormat::Png], 5.0, ['A=B' => 'c']]],
			'a variable that is not text' => [['x', [$program], [ImageFormat::Png], 5.0, ['A' => 5]]],
			'a variable with a null byte' => [['x', [$program], [ImageFormat::Png], 5.0, ['A' => "b\0c"]]],
		];
	}

	public function testACommandRasterizerIsNeverChosenOnItsOwn()
	{
		foreach (Rasterizers::all() as $rasterizer) {
			$this->assertNotInstanceOf(CommandRasterizer::class, $rasterizer);
		}
		$rsvg = CommandRasterizer::rsvgConvert();
		$this->assertSame('rsvg-convert', $rsvg->name());
		$this->assertFalse($rsvg->supports(ImageFormat::Jpeg));
		$this->assertFalse($rsvg->supports(ImageFormat::Svg));
		$this->assertSame($rsvg->isAvailable(), $rsvg->supports(ImageFormat::Png));
		$missing = CommandRasterizer::rsvgConvert('/nonexistent/bin/rsvg-convert', 2.0);
		$this->assertFalse($missing->isAvailable());
		$this->assertFalse($missing->supports(ImageFormat::Png));
		$this->expectException(RenderException::class);
		self::chart()->toImage(ImageFormat::Png, null, 90, 1, $missing);
	}

	#[RequiresFunction('proc_open')]
	public function testACommandConvertsTheSvg()
	{
		$log = tempnam(sys_get_temp_dir(), 'pc-log');
		$marker = sys_get_temp_dir() . '/pc-marker-' . bin2hex(random_bytes(6));
		// Were any of this to reach a shell, the marker file would appear.
		$hostile = ["\$(touch {$marker})", "`touch {$marker}`", "; touch {$marker}", "| touch {$marker} &", '--help {width} {format}', '-o', '/dev/null'];
		try {
			$chart = Chart::of(ChartType::Bar, new Limits(maxTextLength: 1024))->setSize(120, 80)->setTitle($hostile[0])->setSubtitle($hostile[1])->setCategories($hostile)->addSeries($hostile[2], [1, 2, 3, 4, 5, 6, 7])->setAnimation(true);
			$fake = self::fake('ok', 20.0, ['PC_FAKE_LOG' => $log]);
			$this->assertTrue($fake->isAvailable());
			$this->assertTrue($fake->supports(ImageFormat::Png));
			$this->assertFalse($fake->supports(ImageFormat::Gif));
			$bytes = $chart->toImage(ImageFormat::Png, '/ignored/font.ttf', 90, 2, $fake);
			$this->assertSame([240, 160], array_slice(getimagesizefromstring($bytes), 0, 2));
			$seen = json_decode(file_get_contents($log), true);
			$this->assertSame(['ok', 'png', '240', '160'], $seen['argv'], 'the arguments are the fixed ones and the three placeholders');
			$this->assertNotContains('HOME', $seen['env'], 'the program inherits no environment');
			$this->assertNotContains('PATH', $seen['env']);
			$this->assertContains('PC_FAKE_LOG', $seen['env']);
			$this->assertSafeSvg($seen['input']);
			$this->assertStringContainsString('width="240" height="160"', $seen['input']);
			$this->assertStringNotContainsString('<style', $seen['input']);
			$this->assertFileDoesNotExist($marker);
			// A program that is noisy, or that never reads what it is sent, is still served.
			foreach (['chatty', 'deaf'] as $mode) {
				$this->assertSame([120, 80], array_slice(getimagesizefromstring(self::chart()->toImage(ImageFormat::Png, null, 90, 1, self::fake($mode))), 0, 2));
			}
			Rasterizers::prefer(self::fake('ok'));
			$this->assertSame('fake', Rasterizers::choose(ImageFormat::Png)->name());
			$this->assertStringStartsWith("\x89PNG", self::chart()->toImage());
		} finally {
			@unlink($log);
			@unlink($marker);
		}
	}

	#[RequiresFunction('proc_open')]
	#[DataProvider('failures')]
	public function testAConverterThatMisbehavesIsARenderException(string $mode, string $exception, float $timeout)
	{
		$started = microtime(true);
		try {
			Chart::of(ChartType::Bar, new Limits(maxOutputBytes: 2_000_000))->setSize(120, 80)->addSeries('s', [1, 2])->toImage(ImageFormat::Png, null, 90, 1, self::fake($mode, $timeout));
			$this->fail("expected {$exception}");
		} catch (ChartException $e) {
			$this->assertInstanceOf($exception, $e);
			$this->assertStringNotContainsString('could not read the document', $e->getMessage(), 'what the program says is not repeated');
		}
		$this->assertLessThan(25.0, microtime(true) - $started, 'a program is not waited for past its time');
	}

	public static function failures(): array
	{
		return [
			'exits with an error' => ['fail', RenderException::class, 20.0],
			'writes nothing' => ['empty', RenderException::class, 20.0],
			'writes something that is not an image' => ['garbage', RenderException::class, 20.0],
			'never finishes' => ['sleep', RenderException::class, 1.0],
			'closes its output and stays' => ['linger', RenderException::class, 1.5],
			'writes without end' => ['flood', LimitExceededException::class, 20.0],
		];
	}

	public function testEveryDrawingRasterizerWritesEveryFormatItSupports()
	{
		if (self::drawing() === []) {
			$this->markTestSkipped('Neither GD nor Imagick is loaded.');
		}
		$chart = Chart::of(ChartType::Line)->setSize(120, 80)->setTitle('Ünïcödé 45%')->setCategories(['a', 'b'])->addSeries('s', [1, 2])->addSeries('t', [2, 1]);
		foreach (self::drawing() as $rasterizer) {
			$written = 0;
			foreach (ImageFormat::cases() as $format) {
				if (!$rasterizer->supports($format)) {
					continue;
				}
				$bytes = $chart->toImage($format, null, 80, 1, $rasterizer);
				$this->assertTrue($format->matches($bytes), "{$rasterizer->name()} writes {$format->value}");
				if ($format !== ImageFormat::Avif) {
					$this->assertSame([120, 80], array_slice(getimagesizefromstring($bytes), 0, 2));
				}
				$written++;
			}
			$this->assertGreaterThanOrEqual(1, $written);
			$this->assertTrue($rasterizer->supports(ImageFormat::Png));
			$this->assertSame([360, 240], array_slice(getimagesizefromstring($chart->toImage(ImageFormat::Png, null, 90, 3, $rasterizer)), 0, 2));
			$this->assertSame($chart->toImage(ImageFormat::Png, null, 90, 1, $rasterizer), $chart->toImage(ImageFormat::Png, null, 90, 1, $rasterizer), 'the same chart gives the same bytes');
			try {
				Chart::of(ChartType::Bar, new Limits(maxRasterPixels: 100_000))->setSize(400, 300)->addSeries('s', [1])->toImage(ImageFormat::Png, null, 90, 1, $rasterizer);
				$this->fail('expected a LimitExceededException');
			} catch (LimitExceededException $e) {
				$this->assertSame('maxRasterPixels', $e->getLimit());
			}
		}
	}

	#[DataProviderExternal(AdversarialTest::class, 'types')]
	public function testHostileTextIsOnlyEverDrawn(ChartType $type)
	{
		if (self::drawing() === []) {
			$this->markTestSkipped('Neither GD nor Imagick is loaded.');
		}
		$payloads = array_merge(self::RASTER_PAYLOADS, array_slice(AdversarialTest::PAYLOADS, 0, 6), array_slice(AdversarialTest::PAYLOADS, 20, 7));
		$data = match ($type->dataKind()) {
			Series::XY => [[1, 2], [3, 4], [5, 1], [6, 2]],
			Series::XYZ => [[1, 2, 3], [3, 4, 5], [5, 1, 2], [6, 2, 9]],
			Series::OHLC => [[1, 4, 1, 3], [3, 5, 2, 2], [2, 3, 1, 1], [1, 2, 1, 2]],
			Series::BOX => [[1, 2, 3, 4, 5], [2, 3, 4, 5, 6], [1, 1, 1, 1, 1], [0, 2, 3, 4, 9]],
			default => [4, 2, 7, 1],
		};
		foreach (self::drawing() as $rasterizer) {
			foreach (array_chunk($payloads, 4) as $chunk) {
				$chunk = array_pad($chunk, 4, $payloads[0]);
				$chart = Chart::of($type)->setSize(200, 140)
					->setTitle($chunk[0])->setSubtitle($chunk[1])->setDescription($chunk[2])
					->setCategories([$chunk[0], $chunk[1], $chunk[2], $chunk[3]])
					->setOtherLabel($chunk[1])->setWaterfallTotal($chunk[2])->setShowValues(true)
					->addSeries($chunk[3], $data)->addSeries($chunk[0], $data);
				$chart->getXAxis()->setTitle($chunk[1]);
				$chart->getYAxis()->setTitle($chunk[2]);
				$chart->addAnnotation(Annotation::line('y', 2, $chunk[3]));
				$bytes = $chart->toImage(ImageFormat::Png, null, 90, 1, $rasterizer);
				$this->assertSame([200, 140], array_slice(getimagesizefromstring($bytes), 0, 2));
			}
		}
	}

	#[RequiresPhpExtension('imagick')]
	#[DataProviderExternal(RenderTest::class, 'charts')]
	public function testImagickDrawsEveryType(Chart $chart)
	{
		$chart->setSize(240, 160)->setShowValues(true)->setSmooth(true);
		$image = new \Imagick();
		$image->readImageBlob($chart->toImage(ImageFormat::Png, null, 90, 1, new ImagickRasterizer()));
		$this->assertSame([240, 160], [$image->getImageWidth(), $image->getImageHeight()]);
		$this->assertGreaterThan(2, $image->getImageColors(), 'something was drawn');
		$this->assertTrue(ImageFormat::Jpeg->matches($chart->setHorizontal(true)->setTheme('print')->toImage(ImageFormat::Jpeg, null, 90, 1, new ImagickRasterizer())));
	}

	/**
	 * @return string a font the tests can draw with
	 */
	private function font(): string
	{
		$found = SystemFont::find();
		if ($found === null) {
			$this->markTestSkipped('No system font to test with.');
		}
		return $found[0];
	}

	/**
	 * @param \Imagick $image
	 * @param int $x
	 * @param int $y
	 * @return array{0: int, 1: int, 2: int} the red, green and blue of a pixel
	 */
	private static function pixel(\Imagick $image, int $x, int $y): array
	{
		$color = $image->getImagePixelColor($x, $y)->getColor();
		return [$color['r'], $color['g'], $color['b']];
	}

	#[RequiresPhpExtension('imagick')]
	public function testImagickShapes()
	{
		$font = $this->font();
		$canvas = new ImagickCanvas(60, 40, new Limits(), $font, 1, $font);
		$blue = Color::parse('blue');
		$red = Color::parse('red');
		$canvas->rect(0, 0, 60, 40, Style::fill(Color::parse('white')));
		// A rectangle covers exactly the pixels a chart's coordinates say it does.
		$canvas->rect(50, 30, -10, -10, Style::fill($blue));
		$canvas->rect(1, 1, 0, 5, Style::fill($red));
		$canvas->line(0, 39, 60, 39, Style::stroke($blue, 1, [4, 0, 2], true));
		$canvas->line(0, 0, 60, 40, new Style());
		$canvas->line(0, 0, 60, 40, Style::stroke($blue, 0));
		$canvas->circle(10, 30, 4, new Style($blue->withAlpha(0.5), $blue));
		$canvas->circle(30, 20, 0, Style::fill($blue));
		$canvas->polygon([[0, 0], [5, 0]], Style::fill($blue));
		$canvas->polygon([[52, 2], [58, 2], [58, 8]], new Style($blue, $blue));
		$canvas->path(new Path(), Style::fill($blue));
		$canvas->path(Path::sector(50, 12, 6, 3, 0, 2 * M_PI), new Style($blue, null));
		$canvas->beginGroup('tip');
		$canvas->beginClip(10, 10, 20, 20);
		$canvas->beginClip(0, 0, 15, 15);
		$canvas->rect(0, 0, 60, 40, Style::fill($red));
		$canvas->endClip();
		$canvas->endClip();
		$canvas->endClip();
		$canvas->endGroup();
		$style = new TextStyle(9, $blue);
		foreach ([[TextStyle::START, TextStyle::TOP, 0.0], [TextStyle::MIDDLE, TextStyle::MIDDLE, -90.0], [TextStyle::END, TextStyle::BOTTOM, -45.0]] as [$anchor, $baseline, $angle]) {
			$canvas->text(30, 30, 'Të', $style->at($anchor, $baseline, $angle));
		}
		$canvas->text(1, 1, '', $style);
		$this->assertSame(0.0, $canvas->textWidth('', $style));
		$this->assertGreaterThan($canvas->textWidth('i', $style), $canvas->textWidth('MMM', $style));
		$this->assertGreaterThan($canvas->textWidth('MMM', $style), $canvas->textWidth('MMM', new TextStyle(18, $blue, true)));
		$canvas->beginClip(0, 0, 5, 5);
		$image = new \Imagick();
		$image->readImageBlob($canvas->finish(ImageFormat::Png));
		$this->assertSame([255, 0, 0], self::pixel($image, 12, 12), 'inside both clips the red rectangle landed');
		$this->assertSame([255, 0, 0], self::pixel($image, 14, 14));
		$this->assertNotSame([255, 0, 0], self::pixel($image, 16, 16), 'and outside the inner one it did not');
		$this->assertNotSame([255, 0, 0], self::pixel($image, 9, 9));
		$this->assertSame([0, 0, 255], self::pixel($image, 40, 20), 'the first pixel of the rectangle');
		$this->assertSame([0, 0, 255], self::pixel($image, 49, 29), 'and the last');
		$this->assertGreaterThan(230, self::pixel($image, 39, 25)[0], 'with next to nothing spilt before it');
		$this->assertGreaterThan(230, self::pixel($image, 50, 25)[0], 'or after');
		$this->assertSame([255, 255, 255], self::pixel($image, 50, 12), 'the hole of a ring stays a hole');
		$this->assertSame([0, 0, 255], self::pixel($image, 54, 12));
		foreach ([fn () => $canvas->finish(ImageFormat::Svg), fn () => new ImagickCanvas(0, 10, new Limits()), fn () => new ImagickCanvas(10, 10, new Limits(), __FILE__)] as $bad) {
			try {
				$bad();
				$this->fail('expected a RenderException');
			} catch (RenderException $e) {
				$this->assertNotSame('', $e->getMessage());
			}
		}
		foreach ([[101, 100, 'maxRasterPixels'], [5000, 1, 'maxWidth'], [1, 5000, 'maxHeight']] as [$width, $height, $limit]) {
			try {
				new ImagickCanvas($width, $height, new Limits(maxRasterPixels: 10_000), $font);
				$this->fail("expected {$limit}");
			} catch (LimitExceededException $e) {
				$this->assertSame($limit, $e->getLimit());
			}
		}
	}

	#[RequiresPhpExtension('imagick')]
	public function testImagickNeverReadsAFileALabelNames()
	{
		$font = $this->font();
		$secret = sys_get_temp_dir() . '/pc-secret-' . bin2hex(random_bytes(6)) . '.txt';
		$draw = function () use ($secret, $font): string {
			$chart = Chart::of(ChartType::Bar)->setSize(400, 200)->setTitle('@' . $secret)->setSubtitle('@' . $secret)->setCategories(['@' . $secret, 'b'])->addSeries('@' . $secret, [1, 2])->addSeries('t', [2, 1]);
			return $chart->toImage(ImageFormat::Png, $font, 90, 1, new ImagickRasterizer());
		};
		$without = $draw();
		file_put_contents($secret, str_repeat("TOP SECRET\n", 40));
		try {
			$this->assertSame($without, $draw(), 'the chart is the same whether or not the file exists');
		} finally {
			unlink($secret);
		}
		// The text is drawn where text belongs: the space that guards it is taken back out.
		$ink = function (string $text) use ($font): int {
			$canvas = new ImagickCanvas(80, 20, new Limits(), $font);
			$canvas->rect(0, 0, 80, 20, Style::fill(Color::parse('white')));
			$canvas->text(10, 10, $text, new TextStyle(12, Color::parse('black')));
			$image = new \Imagick();
			$image->readImageBlob($canvas->finish(ImageFormat::Png));
			for ($x = 0; $x < 80; $x++) {
				for ($y = 0; $y < 20; $y++) {
					if (self::pixel($image, $x, $y)[0] < 128) {
						return $x;
					}
				}
			}
			return -1;
		};
		$this->assertEqualsWithDelta($ink('@a'), $ink('@'), 0.0);
		$this->assertGreaterThanOrEqual(9, $ink('@a'));
		$this->assertLessThanOrEqual(12, $ink('@a'));
		$canvas = new ImagickCanvas(80, 20, new Limits(), $font);
		$style = new TextStyle(12, Color::parse('black'));
		$this->assertEqualsWithDelta($canvas->textWidth('@', $style) + $canvas->textWidth('a', $style), $canvas->textWidth('@a', $style), 1.5);
	}

	public function testTextIsMadeLiteralForImageMagick()
	{
		$this->assertSame(['50%', false], ImagickCanvas::literal('50%', false));
		$this->assertSame(['50%%', false], ImagickCanvas::literal('50%', true));
		$this->assertSame(['%%[fx:1/0]%%w', false], ImagickCanvas::literal('%[fx:1/0]%w', true));
		$this->assertSame([' @/etc/passwd', true], ImagickCanvas::literal('@/etc/passwd', false));
		$this->assertSame([' @%%', true], ImagickCanvas::literal('@%', true));
		$this->assertSame(['a@b', false], ImagickCanvas::literal('a@b', true));
		$this->assertSame(['', false], ImagickCanvas::literal('', true));
		$this->assertFalse(ImagickCanvas::writes(ImageFormat::Svg));
		$this->assertSame(extension_loaded('imagick'), ImagickCanvas::writes(ImageFormat::Png));
		if (!extension_loaded('imagick')) {
			$this->expectException(RenderException::class);
			new ImagickCanvas(10, 10, new Limits());
		}
	}

	#[RequiresPhpExtension('imagick')]
	public function testImagickWithoutAFontFileDrawsOrSaysWhy()
	{
		try {
			$bytes = self::chart()->toImage(ImageFormat::Png, null, 90, 1, new ImagickRasterizer(false));
			$this->assertTrue(ImageFormat::Png->matches($bytes));
		} catch (RenderException $e) {
			$this->assertStringContainsString('font', $e->getMessage());
		}
		$font = $this->font();
		$this->assertTrue(ImageFormat::Png->matches(self::chart()->toImage(ImageFormat::Png, $font, 90, 2, new ImagickRasterizer(false))));
		$this->expectException(RenderException::class);
		self::chart()->toImage(ImageFormat::Png, '/etc/passwd', 90, 1, new ImagickRasterizer());
	}

	#[RequiresPhpExtension('gd')]
	public function testGdWithoutASystemFontKeepsToItsOwn()
	{
		$chart = self::chart()->setTitle('Bold title');
		$plain = $chart->toImage(ImageFormat::Png, null, 90, 1, new GdRasterizer(false));
		$this->assertTrue(ImageFormat::Png->matches($plain));
		$this->assertSame($plain, $chart->toImage(ImageFormat::Png, null, 90, 1, new GdRasterizer(false, 2)));
		if (SystemFont::find() !== null && function_exists('imagettftext')) {
			$this->assertNotSame($plain, $chart->toImage(ImageFormat::Png, null, 90, 1, new GdRasterizer()));
		}
		$this->expectException(RenderException::class);
		$chart->toImage(ImageFormat::Png, '/etc/passwd', 90, 1, new GdRasterizer());
	}
}
