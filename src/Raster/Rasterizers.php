<?php

/**
 * Rasterizers class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Raster;

use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Exception\RenderException;
use Belisoful\Charts\ImageFormat;

/**
 * Rasterizers class.
 *
 * The rasterizers a chart chooses from when none is named, in order of
 * preference. Out of the box that is {@see GdRasterizer} and then
 * {@see ImagickRasterizer}: whichever the PHP process has loaded is used, and
 * nothing outside the process is. {@see prefer()} puts others first, an
 * application's own included.
 *
 * A {@see CommandRasterizer} starts a program, so it is never chosen unless the
 * application puts it here or passes it to a chart itself.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Rasterizers
{
	/** @var null|list<Rasterizer> the order the application set, or null for the built-in order */
	private static ?array $order = null;

	/**
	 * @return list<Rasterizer> every rasterizer a chart may choose, most preferred first, whether or not it is available here
	 */
	public static function all(): array
	{
		return self::$order ?? [new GdRasterizer(), new ImagickRasterizer()];
	}

	/**
	 * @return list<Rasterizer> the rasterizers that can work in this process, most preferred first
	 */
	public static function available(): array
	{
		return array_values(array_filter(self::all(), static fn (Rasterizer $rasterizer): bool => $rasterizer->isAvailable()));
	}

	/**
	 * Puts rasterizers ahead of the others, in the order given. One that has
	 * the name of a rasterizer already listed takes its place.
	 * @param Rasterizer ...$rasterizers the rasterizers to prefer
	 */
	public static function prefer(Rasterizer ...$rasterizers): void
	{
		$order = [];
		foreach ([...$rasterizers, ...self::all()] as $rasterizer) {
			$order[$rasterizer->name()] ??= $rasterizer;
		}
		self::$order = array_values($order);
	}

	/**
	 * Returns to the built-in order.
	 */
	public static function reset(): void
	{
		self::$order = null;
	}

	/**
	 * @param string $name the name of a rasterizer, such as `gd` or `imagick`
	 * @throws InvalidDataException if no rasterizer has that name
	 * @return Rasterizer the rasterizer, which may not be available here
	 */
	public static function named(string $name): Rasterizer
	{
		foreach (self::all() as $rasterizer) {
			if ($rasterizer->name() === $name) {
				return $rasterizer;
			}
		}
		throw new InvalidDataException('There is no rasterizer of that name.');
	}

	/**
	 * @param ImageFormat $format a raster format
	 * @throws RenderException if nothing in this process can write the format
	 * @return Rasterizer the most preferred rasterizer that can write the format here
	 */
	public static function choose(ImageFormat $format): Rasterizer
	{
		foreach (self::all() as $rasterizer) {
			if ($rasterizer->supports($format)) {
				return $rasterizer;
			}
		}
		throw new RenderException('This PHP cannot write the ' . $format->value . ' format; it needs the GD or Imagick extension built with support for it.');
	}
}
