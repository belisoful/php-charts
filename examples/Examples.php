<?php

/**
 * Examples class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Accuracy;
use Belisoful\Charts\Chart;

/**
 * Examples class.
 *
 * The examples the README shows. Each is a file in `examples/charts` that
 * returns a chart; this class draws them into `docs/examples` and writes the
 * parts of the README that show their code beside their pictures, so the two
 * cannot drift apart. `examples/build.php` runs it, and the test suite checks
 * that what is committed is what it would write.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Examples
{
	/** Where the pictures go, from the root of the repository. */
	public const string IMAGES = 'docs/examples';

	/**
	 * The parts of the README that are written from the examples: for each
	 * part, the heading level of an example and the examples under each
	 * sub-heading ('' for none).
	 */
	public const array REGIONS = [
		'types' => [4, [
			'Bars, lines and areas' => ['bar', 'stacked', 'percent', 'line', 'step', 'area', 'combo'],
			'Points' => ['scatter', 'bubble'],
			'Parts of a whole' => ['pie', 'donut', 'treemap', 'funnel'],
			'Around a circle' => ['radar', 'polar-area', 'gauge'],
			'Statistics and prices' => ['histogram', 'boxplot', 'candlestick', 'ohlc', 'waterfall'],
			'Grids and small charts' => ['heatmap', 'sparkline'],
		]],
		'axes' => [3, ['' => ['time', 'log']]],
		'look' => [3, ['' => ['theme-dark', 'animation']]],
		'data' => [3, ['' => ['data-rows', 'data-pivot', 'data-points', 'data-csv']]],
		'spec' => [3, ['' => ['spec-json']]],
		'accuracy' => [3, ['' => [
			'accuracy-zero-baseline', 'accuracy-proportional-area', 'accuracy-break-at-gaps', 'accuracy-monotone-curves',
			'accuracy-exact-percentages', 'accuracy-group-small-slices', 'accuracy-distinct-markers', 'accuracy-translucent-overlap',
		]]],
	];

	/** The correction each accuracy example shows, which is switched off for its second picture. */
	public const array CORRECTIONS = [
		'accuracy-zero-baseline' => 'zeroBaseline',
		'accuracy-proportional-area' => 'proportionalArea',
		'accuracy-break-at-gaps' => 'breakAtGaps',
		'accuracy-monotone-curves' => 'monotoneCurves',
		'accuracy-exact-percentages' => 'exactPercentages',
		'accuracy-group-small-slices' => 'groupSmallSlices',
		'accuracy-distinct-markers' => 'distinctMarkers',
		'accuracy-translucent-overlap' => 'translucentOverlap',
	];

	/**
	 * @return list<string> the name of every example, in the order the README shows them
	 */
	public static function names(): array
	{
		$names = [];
		foreach (self::REGIONS as [, $groups]) {
			foreach ($groups as $group) {
				array_push($names, ...$group);
			}
		}
		return $names;
	}

	/**
	 * @param string $name the name of an example
	 * @return string the path of its file
	 */
	public static function file(string $name): string
	{
		return __DIR__ . '/charts/' . $name . '.php';
	}

	/**
	 * @param string $name the name of an example
	 * @return Chart the chart its file returns, built afresh
	 */
	public static function chart(string $name): Chart
	{
		$chart = (static fn (string $file): mixed => require $file)(self::file($name));
		if (!$chart instanceof Chart) {
			throw new LogicException("examples/charts/{$name}.php does not return a chart.");
		}
		// A fixed prefix, so that the same example always gives the same document.
		return $chart->setIdPrefix('ex-' . $name);
	}

	/**
	 * @param string $name the name of an example
	 * @return array<string, string> the pictures of the example: file name to SVG document
	 */
	public static function images(string $name): array
	{
		$images = [$name . '.svg' => self::chart($name)->toSvg(true)];
		if (isset(self::CORRECTIONS[$name])) {
			$chart = self::chart($name);
			$chart->setAccuracy($chart->getAccuracy()->with(...[self::CORRECTIONS[$name] => false]));
			$images[$name . '.off.svg'] = $chart->toSvg(true);
		}
		return $images;
	}

	/**
	 * @param string $name the name of an example
	 * @return array{title: string, description: string, code: string} what its file says it is, and the code that follows the file's header
	 */
	public static function source(string $name): array
	{
		$source = (string) file_get_contents(self::file($name));
		if (preg_match('~^<\?php\n\n/\*\*\n \* (?<title>[^\n]+)\n \*\n(?<description>(?: \* [^@\n][^\n]*\n)+) \*\n(?: \* @[^\n]+\n)+ \*/\n\n(?<code>.+)$~s', $source, $match) !== 1) {
			throw new LogicException("examples/charts/{$name}.php does not open with a title, a description and the header.");
		}
		$description = trim((string) preg_replace('~^ \* ~m', '', $match['description']));
		return ['title' => $match['title'], 'description' => str_replace("\n", ' ', $description), 'code' => rtrim($match['code'])];
	}

	/**
	 * @param string $title a heading
	 * @return string the anchor GitHub gives the heading
	 */
	public static function anchor(string $title): string
	{
		return str_replace(' ', '-', (string) preg_replace('~[^a-z0-9 -]~', '', strtolower($title)));
	}

	/**
	 * @param string $region the name of a part of the README
	 * @return string the Markdown of that part
	 */
	public static function region(string $region): string
	{
		if ($region === 'glance') {
			return self::glance();
		}
		[$level, $groups] = self::REGIONS[$region];
		$out = '';
		foreach ($groups as $heading => $names) {
			if ($heading !== '') {
				$out .= str_repeat('#', $level - 1) . ' ' . $heading . "\n\n";
			}
			foreach ($names as $name) {
				$source = self::source($name);
				$images = self::IMAGES;
				$out .= str_repeat('#', $level) . ' ' . $source['title'] . "\n\n" . $source['description'] . "\n\n```php\n" . $source['code'] . "\n```\n\n";
				if (isset(self::CORRECTIONS[$name])) {
					$switch = self::CORRECTIONS[$name];
					$out .= "| As drawn | With `{$switch}: false` |\n| --- | --- |\n"
						. "| ![{$source['title']}]({$images}/{$name}.svg) | ![The same chart without the correction]({$images}/{$name}.off.svg) |\n\n";
				} else {
					$out .= "![{$source['title']}]({$images}/{$name}.svg)\n\n";
				}
			}
		}
		return rtrim($out) . "\n";
	}

	/**
	 * @return string a table of small pictures of every chart type, each linked to its example
	 */
	private static function glance(): string
	{
		$cells = [];
		foreach (self::REGIONS['types'][1] as $names) {
			foreach ($names as $name) {
				if ($name === 'sparkline') {
					continue;
				}
				$title = self::source($name)['title'];
				$cells[] = '<a href="#' . self::anchor($title) . '"><img src="' . self::IMAGES . '/' . $name . '.svg" width="260" alt="' . htmlspecialchars($title) . '"></a>';
			}
		}
		$out = "| | | |\n| :---: | :---: | :---: |\n";
		foreach (array_chunk($cells, 3) as $row) {
			$out .= '| ' . implode(' | ', array_pad($row, 3, '')) . " |\n";
		}
		return $out;
	}

	/**
	 * Writes every part of a README that is made from the examples.
	 * @param string $readme the README, with `<!-- examples:NAME -->` and `<!-- /examples:NAME -->` around each part
	 * @return string the README with those parts written afresh
	 */
	public static function readme(string $readme): string
	{
		return (string) preg_replace_callback(
			'~(<!-- examples:([a-z]+) -->\n).*?(<!-- /examples:\2 -->)~s',
			static fn (array $match): string => $match[1] . "\n" . self::region($match[2]) . "\n" . $match[3],
			$readme,
		);
	}
}
