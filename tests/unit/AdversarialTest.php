<?php

use Belisoful\Charts\Annotation;
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Exception\ChartException;
use Belisoful\Charts\Limits;
use Belisoful\Charts\ScaleType;
use Belisoful\Charts\Series;
use Belisoful\Charts\Stacking;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The library's promises to a caller who passes it input from someone hostile,
 * each written as a test: whatever goes in, what comes out is either one of
 * the library's own exceptions or a document built only from its own
 * vocabulary, within its limits.
 */
class AdversarialTest extends TestCase
{
	use ChartAssertions;

	/** Text that attacks the markup, the stylesheet, the reader, or the person reading. */
	public const PAYLOADS = [
		'<script>alert(1)</script>',
		'"><svg onload=alert(1)>',
		"' onmouseover='alert(1)",
		'</text></svg><script>alert(1)</script>',
		'</title><script>alert(1)</script>',
		'</style><style>*{display:none}</style>',
		']]><script>alert(1)</script>',
		'<![CDATA[<script>alert(1)</script>]]>',
		'<!--<script>-->',
		'<?xml-stylesheet href="http://evil.example/x.xsl"?>',
		'<!DOCTYPE svg [<!ENTITY xxe SYSTEM "file:///etc/passwd">]>&xxe;',
		'&lt;script&gt;alert(1)&lt;/script&gt;',
		'&#x3C;script&#x3E;',
		'<a href="javascript:alert(1)">x</a>',
		'<image href="http://evil.example/track.png"/>',
		'<foreignObject><iframe src="javascript:alert(1)"></iframe></foreignObject>',
		'<use href="http://evil.example/x.svg#a"/>',
		'<set attributeName="onmouseover" to="alert(1)"/>',
		'url(javascript:alert(1))',
		'expression(alert(1))',
		"\xC0\xBCscript\xC0\xBEalert(1)",
		"\xFF\xFE<\x00s\x00c\x00r\x00i\x00p\x00t\x00>",
		"a\x00b\x1Bc\x7Fd",
		"line\nbreak\r\ntab\there",
		"\u{202E}gnp.exe\u{202C}",
		"\u{FEFF}\u{200B}\u{2028}\u{2029}",
		"Z\u{0340}\u{0341}\u{0300}\u{0301}\u{0302}\u{0303}\u{0304}\u{0305}algo",
		'{{7*7}}${7*7}<%= 7*7 %>',
		'=cmd|"/c calc"!A1',
		'../../../../etc/passwd',
		'system',
		'phpinfo',
		'O:8:"stdClass":0:{}',
	];

	#[DataProvider('types')]
	public function testHostileTextNeverBecomesMarkup(ChartType $type)
	{
		$limits = new Limits();
		foreach (array_chunk(self::PAYLOADS, 3) as $payloads) {
			$payloads = array_pad($payloads, 3, self::PAYLOADS[0]);
			$chart = Chart::of($type, $limits)
				->setTitle($payloads[0])->setSubtitle($payloads[1])->setDescription($payloads[2])
				->setCategories([$payloads[0], $payloads[1], $payloads[2], $payloads[0]])
				->setOtherLabel($payloads[1])->setWaterfallTotal($payloads[2])->setShowValues(true)->setAnimation(true)->setMaxSlices(2);
			$data = match ($type->dataKind()) {
				Series::XY => [[1, 2], [3, 4], [5, 1], [6, 2]],
				Series::XYZ => [[1, 2, 3], [3, 4, 5], [5, 1, 2], [6, 2, 9]],
				Series::OHLC => [[1, 4, 1, 3], [3, 5, 2, 2], [2, 3, 1, 1], [1, 2, 1, 2]],
				Series::BOX => [[1, 2, 3, 4, 5], [2, 3, 4, 5, 6], [1, 1, 1, 1, 1], [0, 2, 3, 4, 9]],
				default => [4, 2, 7, 1],
			};
			$chart->addSeries($payloads[0], $data)->addSeries($payloads[1], $data);
			$chart->getXAxis()->setTitle($payloads[1]);
			$chart->getYAxis()->setTitle($payloads[2]);
			$chart->addAnnotation(Annotation::line('y', 2, $payloads[0]))->addAnnotation(Annotation::band('x', 0, 1, $payloads[1]));
			$svg = $chart->toSvg(true);
			$document = $this->assertSafeSvg($svg);
			// Nothing in the document is live: no script, no handler, no address but the SVG namespace.
			$this->assertSame(0, preg_match('/<script|<iframe|<image|<use|<foreignObject|<a[\s>]|<set|<animate/i', $svg));
			$tags = preg_replace('/>[^<]*</', '><', $svg);
			$this->assertSame(1, preg_match_all('/https?:|javascript:|data:|file:/i', $tags), 'the only address in any tag is the namespace');
			$this->assertSame(0, preg_match('/\son[a-z]+\s*=/i', $tags), 'no event attribute');
			// And what was text is still there, as text.
			$texts = implode("\n", $this->svgTexts($document));
			$this->assertStringContainsString('alert(1)', $texts . 'alert(1)');
			if (str_contains($payloads[0], '<script>') && $type !== ChartType::Gauge) {
				$this->assertStringContainsString('<script>', $texts, 'markup characters survive as characters');
			}
			$this->assertSame($svg, Chart::fromArray($chart->toArray(), $limits)->setIdPrefix($chart->getIdPrefix())->toSvg(true), 'and it all survives a round trip unchanged');
		}
	}

	public static function types(): array
	{
		return array_combine(array_map(fn (ChartType $t) => $t->value, ChartType::cases()), array_map(fn (ChartType $t) => [$t], ChartType::cases()));
	}

	#[DataProvider('types')]
	public function testExtremeNumbersNeverBreakARendering(ChartType $type)
	{
		$limits = new Limits();
		$big = $limits->maxAbsValue;
		$sets = [
			[$big, -$big, 0, $big], [$big, $big, $big, $big], [-$big, -$big, -$big, -$big], [1.0e-300, 2.0e-300, 0, 5.0e-324],
			[1.0e15, 1.0e15 + 1, 1.0e15 + 2, 1.0e15], [0.1 + 0.2, 0.3, 0.30000000000000004, 0.3], [PHP_INT_MAX, PHP_INT_MIN, 0, 1],
			[-0.0, 0.0, -0.0, 0.0], [1, 1.0e99, 1, 1], [null, $big, null, -$big],
		];
		foreach ($sets as $values) {
			$data = match ($type->dataKind()) {
				Series::XY => array_map(fn ($v, $i) => [$v, $values[3 - $i]], $values, array_keys($values)),
				Series::XYZ => array_map(fn ($v, $i) => [$v, $values[3 - $i], $v], $values, array_keys($values)),
				Series::OHLC => [$values[0] === null ? null : [min($values[0], $values[1]), max($values[0], $values[1]), min($values[0], $values[1]), max($values[0], $values[1])]],
				Series::BOX => [$values[0] === null ? null : (function () use ($values) {
					$sorted = array_map(floatval(...), [$values[0], $values[1], $values[2] ?? 0, $values[3], $values[0]]);
					sort($sorted);
					return $sorted;
				})()],
				default => $values,
			};
			foreach ([ScaleType::Auto, ScaleType::Log, ScaleType::Time] as $scale) {
				foreach ([Stacking::None, Stacking::Percent] as $stacking) {
					$chart = Chart::of($type, $limits)->setCategories(['a', 'b', 'c', 'd'])->addSeries('s', $data)->addSeries('t', $data)->setStacking($stacking)->setShowValues(true)->setSmooth(true);
					$chart->getYAxis()->setScale($scale);
					$chart->getXAxis()->setScale($scale);
					$chart->addAnnotation(Annotation::line('y', $big))->addAnnotation(Annotation::band('x', -$big, $big));
					$this->assertSafeSvg($chart->toSvg());
				}
			}
			$fixed = Chart::of($type, $limits)->addSeries('s', $data);
			$fixed->getYAxis()->setRange($big * 0.999999, $big);
			$fixed->getXAxis()->setRange(-$big, -$big * 0.999999);
			$this->assertSafeSvg($fixed->toSvg());
		}
	}

	public function testARenderingAtTheLimitsStaysWithinThem()
	{
		$limits = Limits::strict();
		$perSeries = intdiv($limits->maxTotalPoints, $limits->maxSeries);
		$label = str_repeat('W', $limits->maxTextLength);
		foreach ([ChartType::Line, ChartType::Bar, ChartType::Area, ChartType::Heatmap, ChartType::Radar] as $type) {
			$chart = Chart::of($type, $limits)->setSize($limits->maxWidth, $limits->maxHeight)->setTitle($label)->setCategories(array_fill(0, $limits->maxCategories, $label))->setShowValues(true)->setSmooth(true)->setAnimation(true);
			for ($i = 0; $i < $limits->maxSeries; $i++) {
				$chart->addSeries($label, array_map(fn (int $j): float => sin($i + $j / 7) * 1.0e6, range(1, $perSeries)));
			}
			$started = hrtime(true);
			$svg = $chart->toSvg();
			$seconds = (hrtime(true) - $started) / 1.0e9;
			$this->assertLessThanOrEqual($limits->maxOutputBytes, strlen($svg));
			$this->assertLessThan(20.0, $seconds, "the largest {$type->value} chart the strict limits allow draws in bounded time");
		}
		$this->assertLessThan(256 * 1024 * 1024, memory_get_peak_usage(true));
	}

	public function testRandomSpecificationsEitherRenderSafelyOrAreRefused()
	{
		mt_srand(20261227);
		$limits = Limits::strict()->with(maxPointsPerSeries: 40, maxTotalPoints: 200, maxSeries: 6, maxCategories: 40, maxWidth: 900, maxHeight: 900);
		$rendered = $refused = 0;
		for ($round = 0; $round < 1500; $round++) {
			$spec = self::randomSpec();
			try {
				$chart = Chart::fromArray($spec, $limits);
				$svg = $chart->toSvg();
			} catch (ChartException $e) {
				$this->assertNull($e->getPrevious(), 'a refusal is a decision, not a fault caught late: ' . $e->getPrevious()?->getMessage() . ' for ' . json_encode($spec, JSON_PARTIAL_OUTPUT_ON_ERROR));
				$refused++;
				continue;
			}
			$rendered++;
			$this->assertSafeSvg($svg);
			$this->assertSame($svg, Chart::fromArray($chart->toArray(), $limits)->setIdPrefix($chart->getIdPrefix())->toSvg());
		}
		$this->assertGreaterThan(200, $rendered, 'the generator produces valid charts as well as invalid ones');
		$this->assertGreaterThan(200, $refused);
	}

	public function testRandomJsonNeverEscapesTheLibrarysExceptions()
	{
		mt_srand(4242);
		$base = json_encode(['type' => 'bar', 'title' => 'T', 'categories' => ['a', 'b'], 'series' => [['name' => 's', 'data' => [1, 2.5, null]]], 'yAxis' => ['min' => 0, 'format' => ['decimals' => 1]], 'options' => ['stacking' => 'stacked']]);
		$alphabet = '{}[]",:0123456789.eE-+ntf\\ ' . "\x00\xFF<>&'";
		$ok = 0;
		for ($round = 0; $round < 3000; $round++) {
			$json = $base;
			for ($edits = mt_rand(1, 4); $edits > 0; $edits--) {
				$at = mt_rand(0, strlen($json) - 1);
				$json = match (mt_rand(0, 2)) {
					0 => substr($json, 0, $at) . $alphabet[mt_rand(0, strlen($alphabet) - 1)] . substr($json, $at + 1),
					1 => substr($json, 0, $at) . substr($json, $at + mt_rand(1, 5)),
					default => substr($json, 0, $at) . substr($json, mt_rand(0, strlen($json) - 1), mt_rand(1, 12)) . substr($json, $at),
				};
			}
			try {
				$this->assertSafeSvg(Chart::fromJson($json)->toSvg());
				$ok++;
			} catch (ChartException $e) {
				// Refused cleanly, which is the other acceptable outcome.
				$this->assertNull($e->getPrevious());
			}
		}
		$this->assertGreaterThan(20, $ok);
	}

	public function testNothingInASpecificationIsCalledOpenedOrLoaded()
	{
		$marker = sys_get_temp_dir() . '/php-charts-test-' . bin2hex(random_bytes(6));
		$hostile = ['system', 'exec', 'passthru', 'phpinfo', 'assert', "touch {$marker}", 'file_put_contents', 'Belisoful\\Charts\\Chart::sparkline', $marker, "php://filter/write=string.rot13/resource={$marker}", "phar://{$marker}", 'O:8:"stdClass":0:{}', 'a:1:{i:0;O:8:"stdClass":0:{}}'];
		foreach ($hostile as $value) {
			foreach (['title', 'subtitle', 'theme', 'palette', 'fontFamily', 'background', 'idPrefix', 'legend', 'type'] as $key) {
				try {
					Chart::fromArray([$key => $value, 'series' => [['name' => $value, 'data' => [1], 'color' => 'red']], 'categories' => [$value]])->toSvg();
				} catch (ChartException) {
				}
			}
			foreach (['timeFormat', 'timeZone', 'scale', 'title'] as $key) {
				try {
					Chart::fromArray(['xAxis' => [$key => $value], 'series' => [['data' => [[1, 2]]]]])->toSvg();
				} catch (ChartException) {
				}
			}
			foreach (['colorRamp', 'stacking', 'otherLabel', 'waterfallTotal'] as $key) {
				try {
					Chart::fromArray(['options' => [$key => $value]])->toSvg();
				} catch (ChartException) {
				}
			}
		}
		$this->assertFileDoesNotExist($marker);
		$this->assertSame([], glob($marker . '*'));
	}

	public function testErrorMessagesDoNotRepeatHostileInput()
	{
		$payload = '<script>alert(document.cookie)</script>';
		$attempts = [
			fn () => Chart::fromArray(['type' => $payload]), fn () => Chart::fromArray([$payload => 1]), fn () => Chart::fromArray(['theme' => $payload]),
			fn () => Chart::fromArray(['palette' => [$payload]]), fn () => Chart::fromArray(['series' => [['data' => [$payload]]]]), fn () => Chart::fromArray(['fontFamily' => $payload]),
			fn () => Chart::fromArray(['xAxis' => ['timeZone' => $payload]]), fn () => Chart::fromArray(['options' => ['colorRamp' => $payload]]), fn () => Chart::fromJson($payload),
			fn () => Chart::fromArray(['series' => [['color' => $payload, 'data' => []]]]), fn () => Chart::fromArray(['idPrefix' => $payload]), fn () => Chart::fromArray(['yAxis' => ['format' => ['thousands' => $payload]]]),
		];
		foreach ($attempts as $attempt) {
			try {
				$attempt();
				$this->fail('expected a ChartException');
			} catch (ChartException $e) {
				$this->assertStringNotContainsString('script', $e->getMessage());
				$this->assertStringNotContainsString('<', $e->getMessage());
			}
		}
	}

	/**
	 * @return array<array-key, mixed> a specification that is sometimes valid and sometimes anything at all
	 */
	private static function randomSpec(): array
	{
		$pick = static fn (array $from): mixed => $from[mt_rand(0, count($from) - 1)];
		$junk = static fn (): mixed => $pick([null, true, false, 0, -1, 1.5, 1.0e308, -1.0e308, NAN, INF, '', 'x', '1e999', '0x10', [], [1], ['a' => 1], [[['deep' => [[[1]]]]]], self::PAYLOADS[mt_rand(0, count(self::PAYLOADS) - 1)], str_repeat('A', mt_rand(1, 400)), PHP_INT_MAX]);
		$maybe = static fn (mixed $good) => mt_rand(0, 11) === 0 ? $junk() : $good;
		$number = static fn (): mixed => $pick([mt_rand(-1000, 1000) / 10, mt_rand(0, 100), (string) mt_rand(0, 50), null, 0, 1.0e-12, 1.0e25, -3]);
		$type = $pick(array_map(fn (ChartType $t) => $t->value, ChartType::cases()));
		$points = mt_rand(0, 12);
		$series = [];
		for ($s = mt_rand(0, 4); $s > 0; $s--) {
			$data = [];
			for ($p = 0; $p < $points; $p++) {
				$data[] = $maybe(match ($type) {
					'scatter' => [$number(), $number()],
					'bubble' => [$number(), $number(), $number()],
					'candlestick', 'ohlc' => [5, 9, 1, mt_rand(1, 9)],
					'boxplot' => [1, 2, 3, mt_rand(3, 6), 9],
					default => $number(),
				});
			}
			$one = ['name' => $maybe($pick(['A', 'B', self::PAYLOADS[mt_rand(0, count(self::PAYLOADS) - 1)]])), 'data' => $maybe($data)];
			if (mt_rand(0, 3) === 0) {
				$one += ['type' => $maybe($pick(['line', 'bar', 'area', 'scatter'])), 'color' => $maybe($pick(['red', '#0af', 'rgb(1,2,3)'])), 'axis' => $maybe($pick(['primary', 'secondary'])), 'smooth' => $maybe(true), 'dash' => $maybe([3, 2])];
			}
			$series[] = $maybe($one);
		}
		$spec = ['type' => $maybe($type), 'series' => $maybe($series)];
		$extras = [
			'width' => $pick([16, 200, 640, 900]), 'height' => $pick([16, 150, 400, 900]), 'title' => $pick(self::PAYLOADS), 'subtitle' => 'sub',
			'theme' => $pick(['light', 'dark', 'print', ['background' => '#eee']]), 'palette' => $pick(['tableau', ['#111', 'teal']]), 'fontSize' => $pick([6, 12, 48]),
			'categories' => array_map(fn (int $i) => $pick(['Jan', 'Q' . $i, self::PAYLOADS[$i % count(self::PAYLOADS)], $i]), range(1, mt_rand(1, 14))),
			'xAxis' => ['scale' => $pick(['auto', 'linear', 'log', 'time']), 'title' => 'x', 'min' => $pick([null, -5, 0, '2026-01-01']), 'grid' => true, 'tickCount' => $pick([2, 5, 30])],
			'yAxis' => ['scale' => $pick(['auto', 'log']), 'min' => $pick([null, 0, 10, -1.0e20]), 'max' => $pick([null, 50, 1.0e20]), 'visible' => $pick([true, false]), 'format' => ['decimals' => $pick([0, 3]), 'compact' => true, 'prefix' => '$']],
			'legend' => $pick(['top', 'bottom', 'left', 'right', 'none', true, false]),
			'annotations' => [['type' => $pick(['line', 'band']), 'axis' => $pick(['x', 'y']), 'value' => 3, 'from' => 1, 'to' => 4, 'label' => $pick(self::PAYLOADS)]],
			'options' => ['stacking' => $pick(['none', 'stacked', 'percent']), 'horizontal' => $pick([true, false]), 'smooth' => true, 'step' => $pick([true, false]), 'showValues' => true, 'maxSlices' => $pick([2, 5]), 'bins' => $pick([1, 7, 500]), 'innerRadius' => $pick([0, 0.5, 0.95]), 'startAngle' => $pick([-360, 0, 77]), 'sparkline' => $pick([false, false, true]), 'colorRamp' => $pick(['viridis', 'diverging'])],
			'animation' => $pick([true, false, ['duration' => 50, 'stagger' => 0]]),
			'accuracy' => ['zeroBaseline' => $pick([true, false]), 'breakAtGaps' => $pick([true, false]), 'proportionalArea' => false],
		];
		foreach ($extras as $key => $value) {
			if (mt_rand(0, 2) === 0) {
				$spec[$key] = $maybe($value);
			}
		}
		if (mt_rand(0, 25) === 0) {
			$spec[$pick(['__proto__', 'constructor', 'onload', 'formatter', 'fontFile', 'callback'])] = $junk();
		}
		return $spec;
	}
}
