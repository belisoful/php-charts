<?php

/**
 * SystemFont class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Raster;

/**
 * SystemFont class.
 *
 * Finds a sans-serif font the operating system installed, for a rasterizer
 * that was not given a font file. The places looked in are the constants
 * below and nothing else: no input, setting or environment variable can add
 * one, and nothing is searched or scanned.
 *
 * Under `open_basedir` nothing is looked for, as the look itself would raise a
 * warning; name a font file instead.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class SystemFont
{
	/** @var list<array{0: string, 1: string}> a regular face and its bold companion, most common first */
	private const array CANDIDATES = [
		['/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf'],
		['/usr/share/fonts/dejavu/DejaVuSans.ttf', '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf'],
		['/usr/share/fonts/dejavu-sans-fonts/DejaVuSans.ttf', '/usr/share/fonts/dejavu-sans-fonts/DejaVuSans-Bold.ttf'],
		['/usr/share/fonts/TTF/DejaVuSans.ttf', '/usr/share/fonts/TTF/DejaVuSans-Bold.ttf'],
		['/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf', '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf'],
		['/usr/share/fonts/liberation-sans/LiberationSans-Regular.ttf', '/usr/share/fonts/liberation-sans/LiberationSans-Bold.ttf'],
		['/usr/share/fonts/truetype/noto/NotoSans-Regular.ttf', '/usr/share/fonts/truetype/noto/NotoSans-Bold.ttf'],
		['/usr/share/fonts/noto/NotoSans-Regular.ttf', '/usr/share/fonts/noto/NotoSans-Bold.ttf'],
		['/System/Library/Fonts/Supplemental/Arial.ttf', '/System/Library/Fonts/Supplemental/Arial Bold.ttf'],
		['/Library/Fonts/Arial.ttf', '/Library/Fonts/Arial Bold.ttf'],
		['C:\\Windows\\Fonts\\arial.ttf', 'C:\\Windows\\Fonts\\arialbd.ttf'],
		['C:\\Windows\\Fonts\\segoeui.ttf', 'C:\\Windows\\Fonts\\segoeuib.ttf'],
	];

	/** @var null|array{0: string, 1: string}|false what was found: a pair, false for nothing, null before looking */
	private static array|false|null $found = null;

	/**
	 * @return null|array{0: string, 1: string} the paths of a regular face and of its bold face (the regular one again when it has none), or null when none of the known fonts is installed
	 */
	public static function find(): ?array
	{
		if (self::$found === null) {
			self::$found = self::search(self::CANDIDATES, (string) ini_get('open_basedir') !== '');
		}
		return self::$found === false ? null : self::$found;
	}

	/**
	 * @param list<array{0: string, 1: string}> $candidates pairs of a regular face and its bold companion
	 * @param bool $confined whether the process may not look outside its own directories
	 * @return array{0: string, 1: string}|false the first pair whose regular face is a readable file, or false
	 */
	public static function search(array $candidates, bool $confined): array|false
	{
		if ($confined) {
			return false;
		}
		foreach ($candidates as [$regular, $bold]) {
			if (is_file($regular) && is_readable($regular)) {
				return [$regular, is_file($bold) && is_readable($bold) ? $bold : $regular];
			}
		}
		return false;
	}
}
