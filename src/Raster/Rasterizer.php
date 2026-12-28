<?php

/**
 * Rasterizer interface file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Raster;

use Belisoful\Charts\Exception\ChartException;
use Belisoful\Charts\ImageFormat;

/**
 * Rasterizer interface.
 *
 * Something that can turn a chart into a raster image. The library brings
 * {@see GdRasterizer} and {@see ImagickRasterizer}, which draw with what the
 * PHP process has loaded, and {@see CommandRasterizer}, which hands the chart's
 * SVG to a converter program; an application can add its own by implementing
 * this interface and passing it to {@see \Belisoful\Charts\Chart::toImage()} or
 * to {@see Rasterizers::prefer()}.
 *
 * A rasterizer is given a {@see RasterJob}. It either draws the chart itself,
 * on a {@see \Belisoful\Charts\Render\Canvas} of its own through
 * {@see RasterJob::draw()}, or converts the still SVG {@see RasterJob::svg()}
 * returns. Either way everything it is handed has already been cleaned,
 * parsed and bounded; what it returns is checked to be an image of the format
 * that was asked for before the caller sees it.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
interface Rasterizer
{
	/**
	 * @return string a short lower-case name, such as `gd`, that {@see Rasterizers::named()} finds it by
	 */
	public function name(): string;

	/**
	 * @return bool whether what the rasterizer needs (an extension, a program) is there in this process
	 */
	public function isAvailable(): bool;

	/**
	 * @param ImageFormat $format a format
	 * @return bool whether the rasterizer can write the format here; false for SVG, and whenever {@see isAvailable()} is false
	 */
	public function supports(ImageFormat $format): bool;

	/**
	 * Draws one chart.
	 * @param RasterJob $job the chart, its size and the format to write
	 * @throws ChartException if the image cannot be drawn or is over the limits
	 * @return string the encoded image
	 */
	public function rasterize(RasterJob $job): string;
}
