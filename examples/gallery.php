<?php

/**
 * Draws one chart of every type into a folder, as SVG and as PNG with every
 * rasterizer this PHP has (GD, ImageMagick), with an index.html to look at
 * them side by side.
 *
 *     php examples/gallery.php [output-folder]
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Annotation;
use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\ImageFormat;
use Belisoful\Charts\Raster\Rasterizers;
use Belisoful\Charts\ScaleType;
use Belisoful\Charts\Series;
use Belisoful\Charts\Stacking;

require __DIR__ . '/../vendor/autoload.php';

$out = rtrim($argv[1] ?? __DIR__ . '/out', '/');
if (!is_dir($out) && !mkdir($out, 0o755, true)) {
	fwrite(STDERR, "Cannot create $out\n");
	exit(1);
}

$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
$days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
$prices = [[10, 14, 9, 13], [13, 15, 11, 12], [12, 13, 8, 9], [9, 12, 9, 11.5], [11.5, 16, 11, 15]];

// A fixed seed, so the gallery is the same every time it is drawn.
mt_srand(3);
$random = static fn (float $from, float $to): float => $from + ($to - $from) * mt_rand() / mt_getrandmax();
$groupA = $groupB = $samples = $temperature = [];
for ($i = 0; $i < 60; $i++) {
	$groupA[] = [$random(0, 100), $random(0, 50)];
	$groupB[] = [$random(20, 90), $random(10, 90)];
}
for ($i = 0; $i < 500; $i++) {
	$samples[] = ($random(0, 1) + $random(0, 1) + $random(0, 1)) * 40;
}
$day = strtotime('2026-01-01 UTC');
for ($i = 0; $i < 90; $i += ($i % 7 === 3 ? 3 : 1)) {
	$temperature[] = [$day + $i * 86400, 50 + sin($i / 6) * 20 + $i / 4];
}

$charts = [
	'bar' => Chart::of(ChartType::Bar)->setTitle('Bars')->setSubtitle('Animated; values shown')->setCategories($months)
		->addSeries('2025', [12, 15, 9, 22, 18, 25])->addSeries('2026', [14, 13, 16, 24, 21, 30])->setShowValues(true)->setAnimation(true),
	'stacked' => Chart::of(ChartType::Bar)->setTitle('Stacked bars')->setCategories($months)
		->addSeries('A', [12, 15, 9, 22, 18, 25])->addSeries('B', [14, 13, -6, 24, 21, 30])->addSeries('C', [4, 3, 6, 4, 1, 3])->setStacking(Stacking::Stacked),
	'percent' => Chart::of(ChartType::Bar)->setTitle('Stacked to 100 %, horizontal')->setCategories(['Alpha', 'Beta', 'Gamma', 'Delta'])
		->addSeries('Yes', [12, 15, 9, 22])->addSeries('No', [14, 13, 6, 24])->setStacking(Stacking::Percent)->setHorizontal(true)->setShowValues(true),
	'line' => Chart::of(ChartType::Line)->setTitle('Lines: a gap, smoothing, annotations')->setCategories($months)
		->addSeries('North', [3, 7, null, 12, 8, 14])->addSeries('South', [5, 4, 6, 5, 9, 7])->setSmooth(true)
		->addAnnotation(Annotation::line('y', 10, 'Target'))->addAnnotation(Annotation::band('y', 4, 6, 'Normal')),
	'area' => Chart::of(ChartType::Area)->setTitle('Stacked areas')->setCategories($months)
		->addSeries('A', [3, 7, 5, 12, 8, 14])->addSeries('B', [5, 4, 6, 5, 9, 7])->setStacking(Stacking::Stacked)->setSmooth(true),
	'combo' => Chart::of(ChartType::Bar)->setTitle('Bars and a line on two axes')->setCategories($months)
		->addSeries('Units', [120, 150, 90, 220, 180, 250])
		->addSeries(Series::of('Margin %', [12, 15, 9, 22, 18, 25])->setType(ChartType::Line)->setSecondaryAxis(true)),
	'scatter' => Chart::of(ChartType::Scatter)->setTitle('Scatter')->addSeries('Group A', $groupA)->addSeries('Group B', $groupB),
	'bubble' => Chart::of(ChartType::Bubble)->setTitle('Bubbles, sized by area')->addSeries('Countries', [[10, 20, 5], [30, 25, 20], [50, 60, 80], [70, 40, 45], [90, 75, 10]]),
	'pie' => Chart::of(ChartType::Pie)->setTitle('Pie')->setCategories(['Chrome', 'Safari', 'Firefox', 'Edge', 'Other'])->addSeries('Share', [64.2, 18.9, 3.4, 5.1, 8.4]),
	'donut' => Chart::of(ChartType::Donut)->setTitle('Donut, dark theme')->setCategories(['A', 'B', 'C'])->addSeries('', [1, 1, 1])->setTheme('dark'),
	'radar' => Chart::of(ChartType::Radar)->setTitle('Radar')->setCategories(['Speed', 'Power', 'Range', 'Agility', 'Armor'])
		->addSeries('Mk I', [6, 8, 5, 7, 4])->addSeries('Mk II', [8, 6, 7, 5, 9]),
	'polar-area' => Chart::of(ChartType::PolarArea)->setTitle('Polar area')->setCategories(['N', 'NE', 'E', 'S', 'SW', 'W'])->addSeries('', [4, 1, 9, 16, 12, 25]),
	'candlestick' => Chart::of(ChartType::Candlestick)->setTitle('Candlestick')->setCategories($days)->addSeries('ACME', $prices),
	'ohlc' => Chart::of(ChartType::Ohlc)->setTitle('OHLC')->setCategories($days)->addSeries('ACME', $prices),
	'boxplot' => Chart::of(ChartType::BoxPlot)->setTitle('Box plot from samples')->setCategories(['A', 'B', 'C'])
		->addSeries(Series::boxFromSamples('Run 1', [[1, 2, 3, 4, 5, 6, 7, 30], [4, 5, 6, 7, 8, 9], [2, 2, 3, 3, 4, 10]])),
	'histogram' => Chart::of(ChartType::Histogram)->setTitle('Histogram')->addSeries('Samples', $samples),
	'waterfall' => Chart::of(ChartType::Waterfall)->setTitle('Waterfall')->setCategories(['Start', 'Sales', 'Returns', 'Costs', 'Tax'])
		->addSeries('', [100, 60, -15, -70, -20])->setShowValues(true),
	'heatmap' => Chart::of(ChartType::Heatmap)->setTitle('Heatmap')->setCategories(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])
		->addSeries('Morning', [1, 4, 6, 3, 8, 2, 1])->addSeries('Noon', [5, 9, 12, 7, 14, 6, 3])->addSeries('Evening', [3, 6, null, 5, 11, 9, 7])->setShowValues(true),
	'gauge' => Chart::of(ChartType::Gauge)->setTitle('Gauge')->addSeries('CPU', [72])->addAnnotation(Annotation::band('y', 80, 100, 'Hot', '#D55E00')),
	'funnel' => Chart::of(ChartType::Funnel)->setTitle('Funnel')->setCategories(['Visits', 'Signups', 'Trials', 'Paid'])->addSeries('', [5000, 1800, 600, 240]),
	'treemap' => Chart::of(ChartType::Treemap)->setTitle('Treemap')->setCategories(['Rent', 'Food', 'Transport', 'Fun', 'Savings', 'Utilities', 'Misc'])
		->addSeries('', [1200, 600, 300, 250, 500, 180, 90]),
	'time' => Chart::of(ChartType::Line)->setTitle('Time axis, irregular samples')->addSeries('Temperature', $temperature),
	'log' => Chart::of(ChartType::Line)->setTitle('Log scale (the zero is left out, with a warning)')->setCategories(['a', 'b', 'c', 'd', 'e'])->addSeries('x', [1, 10, 0, 1000, 50000]),
	'sparkline' => Chart::sparkline([3, 5, 4, 8, 6, 9, 12, 10]),
];
$charts['combo']->getY2Axis()->setTitle('Margin');
$charts['time']->getXAxis()->setScale(ScaleType::Time);
$charts['log']->getYAxis()->setScale(ScaleType::Log);

$rasterizers = array_values(array_filter(Rasterizers::available(), static fn ($rasterizer): bool => $rasterizer->supports(ImageFormat::Png)));
$page = '';
foreach ($charts as $name => $chart) {
	file_put_contents("$out/$name.svg", $chart->toSvg(true));
	$page .= "<figure><img src=\"$name.svg\" alt=\"$name\"><figcaption>$name</figcaption></figure>\n";
	foreach ($rasterizers as $rasterizer) {
		$file = $name . '.' . $rasterizer->name() . '.png';
		file_put_contents("$out/$file", $chart->toImage(ImageFormat::Png, rasterizer: $rasterizer));
		$page .= "<figure><img src=\"$file\" alt=\"$name\"><figcaption>$name, drawn by {$rasterizer->name()}</figcaption></figure>\n";
	}
	foreach ($chart->getWarnings() as $warning) {
		echo "$name: $warning\n";
	}
}
file_put_contents("$out/index.html", "<!DOCTYPE html>\n<meta charset=\"utf-8\">\n<title>php-charts gallery</title>\n<style>body{font-family:sans-serif;display:flex;flex-wrap:wrap;gap:16px}figure{margin:0}img{max-width:640px;border:1px solid #ddd}</style>\n$page");
echo count($charts), ' charts written to ', $out, $rasterizers === [] ? ' (SVG only: neither ext-gd nor ext-imagick is loaded)' : ', and as PNG by ' . implode(' and ', array_map(static fn ($rasterizer): string => $rasterizer->name(), $rasterizers)), "\n";
