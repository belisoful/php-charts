<?php

/**
 * ImageFormat enum file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts;

/**
 * ImageFormat enum.
 *
 * The formats a chart can be written in. SVG needs no extension; the raster
 * formats are drawn through GD.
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
		};
	}

	/**
	 * Tells whether this PHP can write the format.
	 * @return bool true for SVG always, and for a raster format when GD is loaded with support for it
	 */
	public function isSupported(): bool
	{
		return match ($this) {
			self::Svg => true,
			self::Png => function_exists('imagecreatetruecolor') && function_exists('imagepng'),
			self::Jpeg => function_exists('imagecreatetruecolor') && function_exists('imagejpeg'),
			self::Webp => function_exists('imagecreatetruecolor') && function_exists('imagewebp'),
			self::Gif => function_exists('imagecreatetruecolor') && function_exists('imagegif'),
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
