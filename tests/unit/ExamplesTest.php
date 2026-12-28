<?php

use Belisoful\Charts\Chart;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../examples/Examples.php';

/**
 * The README shows the examples in examples/charts beside their pictures. These
 * tests hold the three together: every example draws, and what is committed is
 * what the examples give today.
 */
class ExamplesTest extends TestCase
{
	use ChartAssertions;

	public static function names(): array
	{
		return array_combine(Examples::names(), array_map(fn (string $name) => [$name], Examples::names()));
	}

	#[DataProvider('names')]
	public function testAnExampleDrawsWhatIsCommitted(string $name)
	{
		$this->assertInstanceOf(Chart::class, Examples::chart($name));
		$source = Examples::source($name);
		$this->assertNotSame('', $source['title']);
		$this->assertNotSame('', $source['description']);
		$this->assertStringContainsString('return ', $source['code']);
		$images = Examples::images($name);
		$this->assertCount(isset(Examples::CORRECTIONS[$name]) ? 2 : 1, $images);
		foreach ($images as $file => $svg) {
			$this->assertSafeSvg($svg);
			$path = dirname(__DIR__, 2) . '/' . Examples::IMAGES . '/' . $file;
			$this->assertFileExists($path, 'Run php examples/build.php.');
			$this->assertSame(file_get_contents($path), $svg, "{$file} is out of date. Run php examples/build.php.");
		}
		if (count($images) === 2) {
			[$corrected, $uncorrected] = array_values($images);
			$this->assertNotSame($corrected, $uncorrected, 'switching the correction off changes the picture');
		}
	}

	public function testEveryExampleFileAndPictureIsShown()
	{
		$root = dirname(__DIR__, 2);
		$files = array_map(fn (string $file) => basename($file, '.php'), glob($root . '/examples/charts/*.php'));
		sort($files);
		$names = Examples::names();
		$this->assertSame(count($names), count(array_unique($names)), 'no example is shown twice');
		sort($names);
		$this->assertSame($files, $names, 'every file in examples/charts is in a part of the README');
		$pictures = [];
		foreach ($names as $name) {
			array_push($pictures, ...array_keys(Examples::images($name)));
		}
		sort($pictures);
		$committed = array_map('basename', glob($root . '/' . Examples::IMAGES . '/*.svg'));
		sort($committed);
		$this->assertSame($pictures, $committed, 'docs/examples holds the pictures of the examples and no others');
		$titles = array_map(fn (string $name) => Examples::source($name)['title'], $names);
		$this->assertSame(count($titles), count(array_unique($titles)), 'every example has a heading of its own');
	}

	public function testTheReadmeIsWrittenFromTheExamples()
	{
		$readme = file_get_contents(dirname(__DIR__, 2) . '/README.md');
		$this->assertSame($readme, Examples::readme($readme), 'README.md is out of date. Run php examples/build.php.');
		foreach (['glance', ...array_keys(Examples::REGIONS)] as $region) {
			$this->assertStringContainsString("<!-- examples:{$region} -->", $readme);
			$this->assertStringContainsString(Examples::region($region), $readme);
		}
		// Every picture the README points at is there, and every heading is its own.
		preg_match_all('~(?:\]\(|src=")(docs/[^)"]+)~', $readme, $matches);
		$this->assertGreaterThan(40, count($matches[1]));
		foreach (array_unique($matches[1]) as $path) {
			$this->assertFileExists(dirname(__DIR__, 2) . '/' . $path);
		}
		preg_match_all('~^#{1,6} (.+)$~m', (string) preg_replace('~```.*?```~s', '', $readme), $headings);
		$this->assertSame(count($headings[1]), count(array_unique($headings[1])), 'no two headings share an anchor');
		preg_match_all('~\(#([a-z0-9-]+)\)|href="#([a-z0-9-]+)"~', $readme, $links);
		$anchors = array_map(Examples::anchor(...), $headings[1]);
		foreach (array_filter(array_merge($links[1], $links[2])) as $anchor) {
			$this->assertContains($anchor, $anchors, "the link to #{$anchor} leads somewhere");
		}
		$this->assertSame('stacked-to-100--lying-down', Examples::anchor('Stacked to 100 %, lying down'));
	}
}
