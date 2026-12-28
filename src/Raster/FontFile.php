<?php

/**
 * FontFile class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Raster;

use Belisoful\Charts\Exception\RenderException;

/**
 * FontFile class.
 *
 * Checks the font file an application names before a rasterizer opens it. A
 * font file is named in PHP code only; no chart data or specification can name
 * one.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class FontFile
{
	/**
	 * @param string $path the path of a TrueType or OpenType font
	 * @throws RenderException if the path is not a readable local .ttf, .otf or .ttc file
	 * @return string the absolute path of the file, with links followed, so that nothing later reads a prefix into it
	 */
	public static function check(string $path): string
	{
		if (preg_match('/\.(ttf|otf|ttc)$/iD', $path) === 1 && !str_contains($path, "\0") && !str_contains($path, '://') && is_file($path) && is_readable($path)) {
			$real = realpath($path);
			if ($real !== false) {
				return $real;
			}
		}
		throw new RenderException('The font file is not a readable .ttf, .otf or .ttc file.');
	}
}
