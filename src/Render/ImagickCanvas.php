<?php

/**
 * ImagickCanvas class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Render;

use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\Exception\RenderException;
use Belisoful\Charts\ImageFormat;
use Belisoful\Charts\Limits;
use Belisoful\Charts\Raster\FontFile;
use Belisoful\Charts\Style\Color;

/**
 * ImagickCanvas class.
 *
 * Draws a chart as a raster image through the Imagick extension, with
 * ImageMagick's vector drawing: shapes are anti-aliased as they are drawn, and
 * text is set in a font file.
 *
 * ImageMagick is used as a pen and an encoder and nothing else. It is never
 * given a document to parse or a file name to read from a chart: shapes are
 * numbers, colours come from a parsed {@see Color}, the only path it opens is
 * the font file the application named, and text is made literal first, because
 * some releases of ImageMagick read a label that starts with `@` as the name of
 * a file to draw the contents of, and read `%` as the start of an expression
 * ({@see literal()}).
 *
 * The memory an image takes is decided before it is allocated: the pixel count
 * is held to {@see Limits::$maxRasterPixels}.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class ImagickCanvas implements Canvas
{
	/** @var \Imagick the image */
	private \Imagick $image;

	/** @var \ImagickDraw everything drawn so far, painted onto the image by {@see finish()} */
	private \ImagickDraw $draw;

	/** @var string the font file plain text is set in, or '' for ImageMagick's own default font */
	private string $fontFile = '';

	/** @var string the font file bold text is set in */
	private string $boldFontFile = '';

	/** @var list<array{0: float, 1: float, 2: float, 3: float}> the clip rectangles in force, innermost last, as left, top, right, bottom */
	private array $clips = [];

	/** @var int how many clip paths have been defined */
	private int $clipCount = 0;

	/** @var array<string, float> text widths already measured, by font, size and text */
	private array $widths = [];

	/** @var bool whether this ImageMagick reads `%` in text as the start of an expression */
	private bool $percentIsSpecial;

	/** @var array<string, bool> what {@see percentIsSpecial()} found, by font file */
	private static array $probed = [];

	/**
	 * @param int $width the width of the image, in pixels
	 * @param int $height the height of the image
	 * @param Limits $limits the limits whose `maxRasterPixels` the image must fit
	 * @param null|string $fontFile the path of a TrueType or OpenType font to draw text with; null uses ImageMagick's default font, which not every installation has
	 * @param int $zoom how many image pixels one unit of the chart's coordinates is, for high-density output
	 * @param null|string $boldFontFile the path of the font to draw bold text with; null draws it with the regular font
	 * @throws RenderException if Imagick is not loaded, a font cannot be read, ImageMagick has no font to draw with, or it refuses the canvas
	 * @throws LimitExceededException if the image is larger than the limits allow
	 */
	public function __construct(
		private int $width,
		private int $height,
		Limits $limits,
		?string $fontFile = null,
		private int $zoom = 1,
		?string $boldFontFile = null,
	) {
		if (!class_exists(\Imagick::class, false)) {
			throw new RenderException('This rasterizer needs the Imagick extension.');
		}
		if ($width < 1 || $height < 1) {
			throw new RenderException('An image is at least one pixel in each direction.');
		}
		$limits->check('maxWidth', $width);
		$limits->check('maxHeight', $height);
		$limits->check('maxRasterPixels', $width * $height);
		if ($fontFile !== null) {
			$this->fontFile = FontFile::check($fontFile);
			$this->boldFontFile = $boldFontFile === null ? $this->fontFile : FontFile::check($boldFontFile);
		}
		$this->zoom = max(1, min(8, $zoom));
		try {
			$this->image = new \Imagick();
			$this->image->newImage($width, $height, new \ImagickPixel('transparent'));
			$this->draw = new \ImagickDraw();
			$this->draw->setTextEncoding('UTF-8');
			// ImageMagick puts whole coordinates at the middle of a pixel; a chart's are
			// at its corner. Half a pixel up and left, then the zoom, makes them agree.
			$this->draw->translate(-0.5, -0.5);
			$this->draw->scale($this->zoom, $this->zoom);
		} catch (\ImagickException | \ImagickDrawException | \ImagickPixelException) {
			throw new RenderException('ImageMagick could not create the image.');
		}
		try {
			$this->percentIsSpecial = self::$probed[$this->fontFile] ??= $this->percentIsSpecial();
		} catch (\ImagickException | \ImagickDrawException | \ImagickPixelException) {
			throw new RenderException($this->fontFile === '' ? 'ImageMagick has no font to draw text with here; name a font file.' : 'ImageMagick could not draw text with the font file.');
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function rect(float $x, float $y, float $w, float $h, Style $style): void
	{
		if ($w < 0) {
			$x += $w;
			$w = -$w;
		}
		if ($h < 0) {
			$y += $h;
			$h = -$h;
		}
		if ($w <= 0 || $h <= 0) {
			return;
		}
		// ImageMagick shades every pixel whose middle is within a pixel of a filled
		// shape, so a fill comes out a little larger than it was asked to be. A
		// rectangle is drawn a quarter of a pixel smaller on each side, which
		// puts its edges where the chart placed them.
		$inset = $style->fill !== null && $style->stroke === null ? 0.25 / $this->zoom : 0.0;
		$insetX = $w > 4 * $inset ? $inset : 0.0;
		$insetY = $h > 4 * $inset ? $inset : 0.0;
		$this->draw->push();
		$this->paint($style);
		$this->draw->rectangle(self::c($x + $insetX), self::c($y + $insetY), self::c($x + $w - $insetX), self::c($y + $h - $insetY));
		$this->draw->pop();
	}

	/**
	 * {@inheritDoc}
	 */
	public function line(float $x1, float $y1, float $x2, float $y2, Style $style): void
	{
		if ($style->stroke === null || $style->width <= 0) {
			return;
		}
		if ($style->crisp) {
			// A level or upright line that is to be crisp is moved onto the middle of
			// a row or column of pixels, so that every such line is the same width.
			if ($y1 === $y2) {
				$y1 = $y2 = $this->snap($y1);
			}
			if ($x1 === $x2) {
				$x1 = $x2 = $this->snap($x1);
			}
		}
		$this->draw->push();
		$this->paint($style, false);
		$this->draw->line(self::c($x1), self::c($y1), self::c($x2), self::c($y2));
		$this->draw->pop();
	}

	/**
	 * @param float $value a coordinate, in the chart's units
	 * @return float the nearest coordinate that falls on the middle of a pixel
	 */
	private function snap(float $value): float
	{
		return (round(self::c($value) * $this->zoom - 0.5) + 0.5) / $this->zoom;
	}

	/**
	 * {@inheritDoc}
	 */
	public function circle(float $cx, float $cy, float $r, Style $style): void
	{
		if ($r <= 0) {
			return;
		}
		$this->draw->push();
		$this->paint($style);
		$this->draw->circle(self::c($cx), self::c($cy), self::c($cx + $r), self::c($cy));
		$this->draw->pop();
	}

	/**
	 * {@inheritDoc}
	 */
	public function polygon(array $points, Style $style): void
	{
		if (count($points) < 3) {
			return;
		}
		$corners = [];
		foreach ($points as [$x, $y]) {
			$corners[] = ['x' => self::c($x), 'y' => self::c($y)];
		}
		$this->draw->push();
		$this->paint($style);
		$this->draw->polygon($corners);
		$this->draw->pop();
	}

	/**
	 * {@inheritDoc}
	 */
	public function path(Path $path, Style $style): void
	{
		if ($path->isEmpty()) {
			return;
		}
		$this->draw->push();
		$this->paint($style);
		$this->draw->setFillRule(\Imagick::FILLRULE_NONZERO);
		$this->draw->pathStart();
		foreach ($path->commands() as $command) {
			match ($command[0]) {
				'M' => $this->draw->pathMoveToAbsolute(self::c($command[1]), self::c($command[2])),
				'L' => $this->draw->pathLineToAbsolute(self::c($command[1]), self::c($command[2])),
				'C' => $this->draw->pathCurveToAbsolute(self::c($command[1]), self::c($command[2]), self::c($command[3]), self::c($command[4]), self::c($command[5]), self::c($command[6])),
				default => $this->draw->pathClose(),
			};
		}
		$this->draw->pathFinish();
		$this->draw->pop();
	}

	/**
	 * {@inheritDoc}
	 */
	public function text(float $x, float $y, string $text, TextStyle $style): void
	{
		if ($text === '') {
			return;
		}
		[$literal, $shift] = $this->prepared($text, $style);
		$along = match ($style->anchor) {
			TextStyle::MIDDLE => -$this->textWidth($text, $style) / 2,
			TextStyle::END => -$this->textWidth($text, $style),
			default => 0.0,
		};
		$across = match ($style->baseline) {
			TextStyle::TOP => $style->size * 0.8,
			TextStyle::BOTTOM => -$style->size * 0.22,
			default => $style->size * 0.34,
		};
		$this->draw->push();
		$this->font($this->draw, $style);
		$this->draw->setFillColor(self::pixel($style->color));
		$this->draw->setStrokeColor(new \ImagickPixel('none'));
		$this->draw->setTextAntialias(true);
		$this->draw->setTextAlignment(\Imagick::ALIGN_LEFT);
		$this->draw->translate(self::c($x), self::c($y));
		if ($style->angle !== 0.0) {
			$this->draw->rotate(max(-360.0, min(360.0, $style->angle)));
		}
		$this->draw->annotation($along - $shift, $across, $literal);
		$this->draw->pop();
	}

	/**
	 * {@inheritDoc}
	 * @throws RenderException if ImageMagick cannot measure the text
	 */
	public function textWidth(string $text, TextStyle $style): float
	{
		if ($text === '') {
			return 0.0;
		}
		[$literal, $shift] = $this->prepared($text, $style);
		return max(0.0, $this->measure($literal, $style) - $shift);
	}

	/**
	 * {@inheritDoc}
	 */
	public function beginGroup(string $tooltip = ''): void
	{
	}

	/**
	 * {@inheritDoc}
	 */
	public function endGroup(): void
	{
	}

	/**
	 * {@inheritDoc}
	 */
	public function beginClip(float $x, float $y, float $w, float $h): void
	{
		$clip = [self::c($x), self::c($y), self::c($x + max(0.0, $w)), self::c($y + max(0.0, $h))];
		if ($this->clips !== []) {
			$outer = $this->clips[count($this->clips) - 1];
			$clip = [max($clip[0], $outer[0]), max($clip[1], $outer[1]), min($clip[2], $outer[2]), min($clip[3], $outer[3])];
			$clip[2] = max($clip[0], $clip[2]);
			$clip[3] = max($clip[1], $clip[3]);
		}
		$this->clips[] = $clip;
		$id = 'pc-clip-' . (++$this->clipCount);
		$this->draw->push();
		$this->draw->pushClipPath($id);
		$this->draw->rectangle(...$clip);
		$this->draw->popClipPath();
		$this->draw->setClipPath($id);
	}

	/**
	 * {@inheritDoc}
	 */
	public function endClip(): void
	{
		if (array_pop($this->clips) !== null) {
			$this->draw->pop();
		}
	}

	/**
	 * Closes the drawing and encodes the image.
	 * @param ImageFormat $format a raster format
	 * @param int $quality the quality of a lossy format, from 1 to 100
	 * @throws RenderException if the format is not a raster format this ImageMagick can write, or it fails
	 * @return string the encoded image
	 */
	public function finish(ImageFormat $format, int $quality = 90): string
	{
		if (!self::writes($format)) {
			throw new RenderException('The Imagick extension in this PHP cannot write the ' . $format->value . ' format.');
		}
		try {
			while ($this->clips !== []) {
				$this->endClip();
			}
			$this->image->drawImage($this->draw);
			if ($format === ImageFormat::Jpeg) {
				// JPEG has no transparency; what is clear becomes white, not black.
				$this->image->setImageBackgroundColor(new \ImagickPixel('#ffffff'));
				$this->image->setImageAlphaChannel(\Imagick::ALPHACHANNEL_REMOVE);
			}
			$this->image->setImageFormat($format->value);
			$this->image->setImageCompressionQuality(max(1, min(100, $quality)));
			// Nothing about the machine or the moment goes into the file: the same
			// chart gives the same bytes.
			$this->image->stripImage();
			$this->image->setOption('png:exclude-chunks', 'date,time');
			$bytes = $this->image->getImageBlob();
		} catch (\ImagickException | \ImagickDrawException | \ImagickPixelException) {
			throw new RenderException('ImageMagick could not draw or encode the image.');
		}
		if ($bytes === '') {
			throw new RenderException('ImageMagick could not draw or encode the image.');
		}
		return $bytes;
	}

	/**
	 * @param ImageFormat $format a format
	 * @return bool whether the ImageMagick in this PHP can encode the format
	 */
	public static function writes(ImageFormat $format): bool
	{
		static $formats = null;
		if ($format === ImageFormat::Svg || !class_exists(\Imagick::class, false)) {
			return false;
		}
		$formats ??= array_fill_keys(\Imagick::queryFormats(), true);
		return isset($formats[strtoupper($format->value)]);
	}

	/**
	 * Makes text something ImageMagick draws as it is written.
	 *
	 * Text that starts with `@` is given a space in front, since some releases
	 * of ImageMagick take `@name` to mean the contents of the file of that name;
	 * the caller moves the text back by the width of the space. Where `%` starts
	 * an expression, each is doubled, which those releases draw as one.
	 *
	 * @param string $text cleaned text
	 * @param bool $percentIsSpecial whether this ImageMagick reads `%` as the start of an expression
	 * @return array{0: string, 1: bool} the text to hand ImageMagick, and whether a space was put in front of it
	 */
	public static function literal(string $text, bool $percentIsSpecial): array
	{
		if ($percentIsSpecial) {
			$text = str_replace('%', '%%', $text);
		}
		return str_starts_with($text, '@') ? [' ' . $text, true] : [$text, false];
	}

	/**
	 * @param string $text cleaned text
	 * @param TextStyle $style how the text is drawn
	 * @return array{0: string, 1: float} the text to hand ImageMagick, and how far to the right of its place it would start
	 */
	private function prepared(string $text, TextStyle $style): array
	{
		[$literal, $spaced] = self::literal($text, $this->percentIsSpecial);
		return [$literal, $spaced ? $this->measure(' .', $style) - $this->measure('.', $style) : 0.0];
	}

	/**
	 * @param string $literal text that is safe to hand ImageMagick
	 * @param TextStyle $style how the text is drawn
	 * @throws RenderException if ImageMagick cannot measure the text
	 * @return float how wide the text is, in the chart's units
	 */
	private function measure(string $literal, TextStyle $style): float
	{
		$key = ($style->bold ? 'b' : 'r') . round($style->size, 2) . "\0" . $literal;
		if (!isset($this->widths[$key])) {
			try {
				$draw = new \ImagickDraw();
				$draw->setTextEncoding('UTF-8');
				$this->font($draw, $style);
				$width = (float) $this->image->queryFontMetrics($draw, $literal, false)['textWidth'];
			} catch (\ImagickException | \ImagickDrawException) {
				throw new RenderException('ImageMagick could not measure the text.');
			}
			if (count($this->widths) >= 4096) {
				$this->widths = [];
			}
			$this->widths[$key] = is_finite($width) ? $width : 0.0;
		}
		return $this->widths[$key];
	}

	/**
	 * @param \ImagickDraw $draw the drawing to set the font of
	 * @param TextStyle $style how the text is drawn
	 */
	private function font(\ImagickDraw $draw, TextStyle $style): void
	{
		$file = $style->bold ? $this->boldFontFile : $this->fontFile;
		if ($file !== '') {
			$draw->setFont($file);
		}
		$draw->setFontSize(max(1.0, min(512.0, $style->size)));
	}

	/**
	 * Finds out, by drawing, whether this ImageMagick reads `%` in text as the
	 * start of an expression: if it does, `%%` comes out as a single `%`.
	 * @throws \ImagickDrawException|\ImagickException|\ImagickPixelException if there is no font to draw with
	 * @return bool whether `%` is special
	 */
	private function percentIsSpecial(): bool
	{
		$samples = [];
		foreach (['%', '%%'] as $text) {
			$image = new \Imagick();
			$image->newImage(48, 24, new \ImagickPixel('#ffffff'));
			$draw = new \ImagickDraw();
			if ($this->fontFile !== '') {
				$draw->setFont($this->fontFile);
			}
			$draw->setFontSize(16);
			$draw->annotation(2, 18, $text);
			$image->drawImage($draw);
			$samples[] = $image->getImageSignature();
		}
		return $samples[0] === $samples[1];
	}

	/**
	 * Sets the fill and the stroke of what is drawn next.
	 * @param Style $style how the shape is painted
	 * @param bool $fillable whether the shape has an inside
	 */
	private function paint(Style $style, bool $fillable = true): void
	{
		$this->draw->setFillColor($fillable && $style->fill !== null ? self::pixel($style->fill) : new \ImagickPixel('none'));
		if ($style->stroke === null || $style->width <= 0) {
			$this->draw->setStrokeColor(new \ImagickPixel('none'));
			return;
		}
		$this->draw->setStrokeColor(self::pixel($style->stroke));
		$this->draw->setStrokeWidth(max(0.01, min(1000.0, $style->width)));
		$this->draw->setStrokeAntialias(!$style->crisp);
		if (!$style->crisp) {
			$this->draw->setStrokeLineCap(\Imagick::LINECAP_ROUND);
			$this->draw->setStrokeLineJoin(\Imagick::LINEJOIN_ROUND);
		}
		$dash = array_values(array_filter(array_map(static fn (float|int $length): float => self::c((float) $length), array_slice($style->dash, 0, 8)), static fn (float $length): bool => $length > 0));
		if (count($dash) >= 2) {
			$this->draw->setStrokeDashArray($dash);
		}
	}

	/**
	 * @param Color $color a colour
	 * @return \ImagickPixel the colour as ImageMagick takes it, built from the parsed numbers alone
	 */
	private static function pixel(Color $color): \ImagickPixel
	{
		return new \ImagickPixel(sprintf('rgba(%d,%d,%d,%.4F)', $color->r, $color->g, $color->b, max(0.0, min(1.0, $color->a))));
	}

	/**
	 * @param float $value a coordinate or a length
	 * @return float the value, finite and bounded
	 */
	private static function c(float $value): float
	{
		return max(-1.0e5, min(1.0e5, is_finite($value) ? $value : 0.0));
	}
}
