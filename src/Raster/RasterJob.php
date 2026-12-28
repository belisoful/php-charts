<?php

/**
 * RasterJob class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Raster;

use Belisoful\Charts\Exception\ChartException;
use Belisoful\Charts\ImageFormat;
use Belisoful\Charts\Limits;
use Belisoful\Charts\Render\Canvas;

/**
 * RasterJob class.
 *
 * One request to draw a chart as a raster image: what a {@see Rasterizer} is
 * given. The chart's coordinates run from 0 to {@see $width} and {@see $height};
 * the image is {@see $scale} times that in pixels.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class RasterJob
{
	/**
	 * @param int $width the width of the chart, in its own units
	 * @param int $height the height of the chart
	 * @param int $scale how many pixels one unit becomes, from 1 to 4
	 * @param ImageFormat $format the raster format to write
	 * @param int $quality the quality of a lossy format, from 1 to 100
	 * @param Limits $limits the chart's limits, with the largest width and height multiplied by the scale so that they bound the image
	 * @param null|string $fontFile the font file the application named, or null to leave the choice to the rasterizer
	 * @param \Closure(Canvas): void $draw draws the chart on a canvas
	 * @param \Closure(): string $svg returns the chart as a still SVG document
	 */
	public function __construct(
		public readonly int $width,
		public readonly int $height,
		public readonly int $scale,
		public readonly ImageFormat $format,
		public readonly int $quality,
		public readonly Limits $limits,
		public readonly ?string $fontFile,
		private readonly \Closure $draw,
		private readonly \Closure $svg,
	) {
	}

	/**
	 * @return int the width of the image, in pixels
	 */
	public function pixelWidth(): int
	{
		return $this->width * $this->scale;
	}

	/**
	 * @return int the height of the image, in pixels
	 */
	public function pixelHeight(): int
	{
		return $this->height * $this->scale;
	}

	/**
	 * Draws the chart on a canvas, in the chart's own units: the canvas maps
	 * them to pixels by {@see $scale}.
	 * @param Canvas $canvas the surface to draw on
	 * @throws ChartException if the chart cannot be drawn
	 */
	public function draw(Canvas $canvas): void
	{
		($this->draw)($canvas);
	}

	/**
	 * Draws the chart as a stand-alone SVG document for a converter: without
	 * animation or tooltips, and sized {@see pixelWidth()} by {@see pixelHeight()}.
	 * The document has the same fixed vocabulary as any chart's SVG and refers
	 * to nothing outside itself.
	 * @throws ChartException if the chart cannot be drawn
	 * @return string the SVG document
	 */
	public function svg(): string
	{
		return ($this->svg)();
	}
}
