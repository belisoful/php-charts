<?php

/**
 * Draws the examples in `examples/charts` into `docs/examples` and writes the
 * parts of the README that show them.
 *
 *     php examples/build.php            draw the SVG pictures and write the README
 *     php examples/build.php --raster   also draw the PNG pictures, with each rasterizer this PHP has
 *     php examples/build.php --check    change nothing; fail if anything is out of date
 *
 * The PNG pictures depend on the fonts of the machine that draws them, so they
 * are drawn only when asked for and are not part of the check.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\ImageFormat;
use Belisoful\Charts\Raster\Rasterizers;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/Examples.php';

$root = dirname(__DIR__);
$check = in_array('--check', $argv, true);
$stale = [];
$put = static function (string $path, string $contents) use ($root, $check, &$stale): void {
	$file = $root . '/' . $path;
	if (is_file($file) && file_get_contents($file) === $contents) {
		return;
	}
	$stale[] = $path;
	if (!$check) {
		if (!is_dir(dirname($file))) {
			mkdir(dirname($file), 0o755, true);
		}
		file_put_contents($file, $contents);
	}
};

foreach (Examples::names() as $name) {
	foreach (Examples::images($name) as $file => $svg) {
		$put(Examples::IMAGES . '/' . $file, $svg);
	}
}
$put('README.md', Examples::readme((string) file_get_contents($root . '/README.md')));

if (in_array('--raster', $argv, true) && !$check) {
	foreach (Rasterizers::available() as $rasterizer) {
		if ($rasterizer->supports(ImageFormat::Png)) {
			file_put_contents($root . '/' . Examples::IMAGES . '/raster-' . $rasterizer->name() . '.png', Examples::chart('bar')->toImage(ImageFormat::Png, scale: 2, rasterizer: $rasterizer));
			echo 'drew raster-', $rasterizer->name(), ".png\n";
		}
	}
}

if ($check && $stale !== []) {
	fwrite(STDERR, "Out of date (run php examples/build.php):\n  " . implode("\n  ", $stale) . "\n");
	exit(1);
}
echo $check ? "Everything is up to date.\n" : count($stale) . " file(s) written.\n";
