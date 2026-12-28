<?php

/**
 * A stand-in for an SVG converter program, for the tests of CommandRasterizer.
 *
 * Usage: php fake-converter.php <mode> <format> <width> <height>
 *
 * It reads a document from standard input and writes a plain PNG of the size
 * asked for to standard output, or misbehaves in the way the mode names. When
 * the environment names a file in PC_FAKE_LOG, what it was given goes there.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */
$mode = $argv[1] ?? 'ok';
$width = max(1, min(4096, (int) ($argv[3] ?? 1)));
$height = max(1, min(4096, (int) ($argv[4] ?? 1)));
$input = $mode === 'deaf' ? '' : (string) stream_get_contents(STDIN);
$log = getenv('PC_FAKE_LOG');
if (is_string($log) && $log !== '') {
	file_put_contents($log, json_encode(['argv' => array_slice($argv, 1), 'env' => array_keys(getenv()), 'input' => $input]));
}
switch ($mode) {
	case 'fail':
		fwrite(STDERR, 'the converter could not read the document');
		exit(3);
	case 'sleep':
		sleep(30);
		exit(0);
	case 'linger':
		echo fakePng($width, $height);
		fclose(STDOUT);
		fclose(STDERR);
		sleep(30);
		exit(0);
	case 'flood':
		for ($i = 0; $i < 4096; $i++) {
			echo str_repeat('x', 65536);
		}
		exit(0);
	case 'empty':
		exit(0);
	case 'garbage':
		echo '<html><body>not an image</body></html>';
		exit(0);
	case 'chatty':
		fwrite(STDERR, str_repeat("warning: something\n", 20000));
		echo fakePng($width, $height);
		exit(0);
	default:
		echo fakePng($width, $height);
		exit(0);
}

/**
 * @param int $width the width in pixels
 * @param int $height the height in pixels
 * @return string a grey PNG of that size, written without any extension
 */
function fakePng(int $width, int $height): string
{
	$raw = str_repeat("\0" . str_repeat("\x80\x80\x80", $width), $height);
	$data = "\x78\x01";
	$blocks = str_split($raw, 65535);
	foreach ($blocks as $i => $block) {
		$data .= ($i === count($blocks) - 1 ? "\x01" : "\x00") . pack('v', strlen($block)) . pack('v', ~strlen($block) & 0xFFFF) . $block;
	}
	$data .= hash('adler32', $raw, true);
	$chunk = static fn (string $type, string $body): string => pack('N', strlen($body)) . $type . $body . pack('N', crc32($type . $body));
	return "\x89PNG\r\n\x1A\n" . $chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0)) . $chunk('IDAT', $data) . $chunk('IEND', '');
}
