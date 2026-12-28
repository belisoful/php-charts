<?php

/**
 * GdRasterizer class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Raster;

use Belisoful\Charts\Exception\RenderException;
use Belisoful\Charts\ImageFormat;
use Belisoful\Charts\Render\GdCanvas;

/**
 * GdRasterizer class.
 *
 * Draws charts with the GD extension, through {@see GdCanvas}. Text is drawn
 * with the font file the application names; without one, with a font the
 * operating system installed ({@see SystemFont}); and failing that, or when GD
 * was built without FreeType, with GD's built-in bitmap fonts, which cover
 * ASCII only.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class GdRasterizer implements Rasterizer
{
	/**
	 * @param bool $systemFont whether to draw text with an installed font when no font file is named; false keeps to GD's built-in fonts, which look the same on every machine
	 * @param int $supersample how many times larger than the image the working canvas is along each side, from 1 to 4, to smooth edges; lowered when the limits require it
	 */
	public function __construct(private readonly bool $systemFont = true, private readonly int $supersample = 2)
	{
	}

	/**
	 * {@inheritDoc}
	 */
	public function name(): string
	{
		return 'gd';
	}

	/**
	 * {@inheritDoc}
	 */
	public function isAvailable(): bool
	{
		return function_exists('imagecreatetruecolor');
	}

	/**
	 * {@inheritDoc}
	 */
	public function supports(ImageFormat $format): bool
	{
		return $this->isAvailable() && GdCanvas::writes($format);
	}

	/**
	 * {@inheritDoc}
	 */
	public function rasterize(RasterJob $job): string
	{
		if (!$this->supports($job->format)) {
			throw new RenderException('The GD extension in this PHP cannot write the ' . $job->format->value . ' format.');
		}
		$regular = $job->fontFile;
		$bold = null;
		if ($regular === null && $this->systemFont && function_exists('imagettftext')) {
			[$regular, $bold] = SystemFont::find() ?? [null, null];
		}
		$canvas = new GdCanvas($job->pixelWidth(), $job->pixelHeight(), $job->limits, $regular, $this->supersample, $job->scale, $bold);
		$job->draw($canvas);
		return $canvas->finish($job->format, $job->quality);
	}
}
