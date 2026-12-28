<?php

/**
 * ImageFormat enum file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts;

use Belisoful\Charts\Raster\Rasterizers;

/**
 * ImageFormat enum.
 *
 * The formats a chart can be written in. SVG needs no extension; the raster
 * formats are drawn by a {@see Raster\Rasterizer}: the GD or Imagick extension,
 * or one the application supplies.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
enum ImageFormat: string
{
	case Svg = 'svg';
	case Png = 'png';
	case Jpeg = 'jpeg';
	case Webp = 'webp';
	case Gif = 'gif';
	case Avif = 'avif';

	/**
	 * @return string the media type of the format
	 */
	public function mimeType(): string
	{
		return match ($this) {
			self::Svg => 'image/svg+xml',
			self::Png => 'image/png',
			self::Jpeg => 'image/jpeg',
			self::Webp => 'image/webp',
			self::Gif => 'image/gif',
			self::Avif => 'image/avif',
		};
	}

	/**
	 * Tells whether this PHP can write the format.
	 * @return bool true for SVG always, and for a raster format when one of the rasterizers in {@see Raster\Rasterizers} can write it here
	 */
	public function isSupported(): bool
	{
		if ($this === self::Svg) {
			return true;
		}
		foreach (Rasterizers::all() as $rasterizer) {
			if ($rasterizer->supports($this)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Tells whether some bytes open the way a file of this format does. What a
	 * rasterizer returns is held to this, so that a chart asked for as a PNG is
	 * never anything else.
	 * @param string $bytes the start of a file, or all of it
	 * @return bool whether the bytes carry the format's signature
	 */
	public function matches(string $bytes): bool
	{
		return match ($this) {
			self::Svg => str_starts_with($bytes, '<?xml') || str_starts_with($bytes, '<svg'),
			self::Png => str_starts_with($bytes, "\x89PNG\r\n\x1A\n"),
			self::Jpeg => str_starts_with($bytes, "\xFF\xD8\xFF"),
			self::Webp => str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP',
			self::Gif => str_starts_with($bytes, 'GIF87a') || str_starts_with($bytes, 'GIF89a'),
			self::Avif => substr($bytes, 4, 4) === 'ftyp' && in_array(substr($bytes, 8, 4), ['avif', 'avis'], true),
		};
	}

	/**
	 * The response headers to serve a chart in this format with.
	 *
	 * Besides the content type they tell the browser not to guess another
	 * type, and, for SVG, confine the document with a content security policy:
	 * nothing may load or run, and only the chart's own inline stylesheet (its
	 * animation) is allowed. The chart contains nothing the policy would stop;
	 * the policy is there so that stays true whatever else is ever served from
	 * the same address.
	 *
	 * @return array<string, string> header names and values
	 */
	public function headers(): array
	{
		$headers = [
			'Content-Type' => $this->mimeType() . ($this === self::Svg ? '; charset=utf-8' : ''),
			'X-Content-Type-Options' => 'nosniff',
		];
		if ($this === self::Svg) {
			$headers['Content-Security-Policy'] = "default-src 'none'; style-src 'unsafe-inline'; sandbox";
		}
		return $headers;
	}
}
