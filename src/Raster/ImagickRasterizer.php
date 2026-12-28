<?php

/**
 * ImagickRasterizer class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Raster;

use Belisoful\Charts\Exception\RenderException;
use Belisoful\Charts\ImageFormat;
use Belisoful\Charts\Render\ImagickCanvas;

/**
 * ImagickRasterizer class.
 *
 * Draws charts with ImageMagick, through the Imagick extension and
 * {@see ImagickCanvas}. The chart is drawn with ImageMagick's own drawing
 * calls; it is never handed a document to parse. Text is drawn with the font
 * file the application names; without one, with a font the operating system
 * installed ({@see SystemFont}); and failing that with ImageMagick's default
 * font, which not every installation has.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class ImagickRasterizer implements Rasterizer
{
	/**
	 * @param bool $systemFont whether to draw text with an installed font when no font file is named; false leaves it to ImageMagick's default font
	 */
	public function __construct(private readonly bool $systemFont = true)
	{
	}

	/**
	 * {@inheritDoc}
	 */
	public function name(): string
	{
		return 'imagick';
	}

	/**
	 * {@inheritDoc}
	 */
	public function isAvailable(): bool
	{
		return class_exists(\Imagick::class, false) && class_exists(\ImagickDraw::class, false);
	}

	/**
	 * {@inheritDoc}
	 */
	public function supports(ImageFormat $format): bool
	{
		return $this->isAvailable() && ImagickCanvas::writes($format);
	}

	/**
	 * {@inheritDoc}
	 */
	public function rasterize(RasterJob $job): string
	{
		if (!$this->supports($job->format)) {
			throw new RenderException('The Imagick extension in this PHP cannot write the ' . $job->format->value . ' format.');
		}
		$regular = $job->fontFile;
		$bold = null;
		if ($regular === null && $this->systemFont) {
			[$regular, $bold] = SystemFont::find() ?? [null, null];
		}
		$canvas = new ImagickCanvas($job->pixelWidth(), $job->pixelHeight(), $job->limits, $regular, $job->scale, $bold);
		$job->draw($canvas);
		return $canvas->finish($job->format, $job->quality);
	}
}
