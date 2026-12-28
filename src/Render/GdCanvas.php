<?php

/**
 * GdCanvas class file.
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
use Belisoful\Charts\Text\Text;

/**
 * GdCanvas class.
 *
 * Draws a chart as a raster image through the GD extension. Shapes are drawn
 * on a canvas larger than the image and scaled down, which smooths their
 * edges; text is drawn afterwards at its true size so it stays sharp.
 *
 * The memory an image takes is decided before it is allocated: the pixel count,
 * supersampling included, is held to {@see Limits::$maxRasterPixels}. The font
 * file is named by the application, never by a chart's data or specification.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class GdCanvas implements Canvas
{
	/** @var \GdImage the oversized canvas shapes are drawn on */
	private \GdImage $image;

	/** @var int how many canvas pixels make one image pixel, along each side */
	private int $scale;

	/** @var list<array{0: float, 1: float, 2: string, 3: TextStyle}> the text to draw once the image is at its true size */
	private array $texts = [];

	/** @var list<array{0: int, 1: int, 2: int, 3: int}> the clip rectangles in force, innermost last */
	private array $clips = [];

	/**
	 * @param int $width the width of the image, in pixels
	 * @param int $height the height of the image
	 * @param Limits $limits the limits whose `maxRasterPixels` the image must fit
	 * @param null|string $fontFile the path of a TrueType or OpenType font to draw text with; null uses GD's built-in bitmap fonts, which cover ASCII only
	 * @param int $supersample how many times larger than the image the working canvas is along each side, from 1 to 4; lowered when the limits require it
	 * @param int $zoom how many image pixels one unit of the chart's coordinates is, for high-density output
	 * @param null|string $boldFontFile the path of the font to draw bold text with; null draws it with the regular font
	 * @throws RenderException if GD is not loaded, a font cannot be read, or GD refuses the canvas
	 * @throws LimitExceededException if the image is larger than the limits allow
	 */
	public function __construct(
		private int $width,
		private int $height,
		private Limits $limits,
		private ?string $fontFile = null,
		int $supersample = 2,
		private int $zoom = 1,
		private ?string $boldFontFile = null,
	) {
		if (!function_exists('imagecreatetruecolor')) {
			throw new RenderException('Raster output needs the GD extension.');
		}
		if ($width < 1 || $height < 1) {
			throw new RenderException('An image is at least one pixel in each direction.');
		}
		$limits->check('maxWidth', $width);
		$limits->check('maxHeight', $height);
		$limits->check('maxRasterPixels', $width * $height);
		if ($fontFile !== null) {
			if (!function_exists('imagettftext')) {
				throw new RenderException('Drawing text with a font file needs GD built with FreeType.');
			}
			$this->fontFile = FontFile::check($fontFile);
			$this->boldFontFile = $boldFontFile === null ? null : FontFile::check($boldFontFile);
		}
		$this->zoom = max(1, min(8, $zoom));
		$this->scale = max(1, min(4, $supersample));
		while ($this->scale > 1 && $width * $height * $this->scale * $this->scale > $limits->maxRasterPixels) {
			$this->scale--;
		}
		$this->image = self::create($width * $this->scale, $height * $this->scale);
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
		if ($style->fill !== null && $w > 0 && $h > 0) {
			imagefilledrectangle($this->image, $this->px($x), $this->px($y), max($this->px($x), $this->px($x + $w) - 1), max($this->px($y), $this->px($y + $h) - 1), $this->color($style->fill));
		}
		if ($style->stroke !== null) {
			$this->strokeLine([[$x, $y], [$x + $w, $y], [$x + $w, $y + $h], [$x, $y + $h]], true, $style);
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function line(float $x1, float $y1, float $x2, float $y2, Style $style): void
	{
		if ($style->stroke !== null) {
			$this->strokeLine([[$x1, $y1], [$x2, $y2]], false, $style);
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function circle(float $cx, float $cy, float $r, Style $style): void
	{
		if ($r <= 0) {
			return;
		}
		if ($style->fill !== null) {
			$diameter = max(1, $this->px($r * 2));
			imagefilledellipse($this->image, $this->px($cx), $this->px($cy), $diameter, $diameter, $this->color($style->fill));
		}
		if ($style->stroke !== null) {
			$outline = (new Path())->arc($cx, $cy, $r, 0.0, 2 * M_PI)->flatten(8);
			$this->strokeLine($outline[0]['points'] ?? [], true, $style);
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function polygon(array $points, Style $style): void
	{
		if ($style->fill !== null) {
			$this->fillPolygon($points, $style->fill);
		}
		if ($style->stroke !== null) {
			$this->strokeLine($points, true, $style);
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function path(Path $path, Style $style): void
	{
		$outlines = $path->flatten();
		if ($style->fill !== null) {
			// Several closed outlines are joined by a zero-width bridge, so a
			// ring's hole stays a hole under GD's even-odd fill.
			$merged = [];
			$first = null;
			foreach ($outlines as $outline) {
				if (count($outline['points']) < 3) {
					continue;
				}
				$first ??= $outline['points'][0];
				array_push($merged, ...$outline['points']);
				$merged[] = $outline['points'][0];
				$merged[] = $first;
			}
			$this->fillPolygon($merged, $style->fill);
		}
		if ($style->stroke !== null) {
			foreach ($outlines as $outline) {
				$this->strokeLine($outline['points'], $outline['closed'], $style);
			}
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function text(float $x, float $y, string $text, TextStyle $style): void
	{
		if ($text !== '') {
			$this->texts[] = [$x, $y, $text, $style];
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function textWidth(string $text, TextStyle $style): float
	{
		if ($this->fontFile !== null) {
			$box = imagettfbbox($style->size * $this->zoom * 0.75, 0, $this->font($style), $text);
			if ($box !== false) {
				return abs($box[2] - $box[0]) / $this->zoom;
			}
		}
		return Text::length($text) * imagefontwidth(self::bitmapFont($style->size * $this->zoom)) / $this->zoom;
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
		$clip = [$this->px($x), $this->px($y), $this->px($x + max(0.0, $w)), $this->px($y + max(0.0, $h))];
		if ($this->clips !== []) {
			$outer = $this->clips[count($this->clips) - 1];
			$clip = [max($clip[0], $outer[0]), max($clip[1], $outer[1]), min($clip[2], $outer[2]), min($clip[3], $outer[3])];
		}
		$this->clips[] = $clip;
		imagesetclip($this->image, ...$clip);
	}

	/**
	 * {@inheritDoc}
	 */
	public function endClip(): void
	{
		array_pop($this->clips);
		$clip = $this->clips === [] ? [0, 0, $this->width * $this->scale - 1, $this->height * $this->scale - 1] : $this->clips[count($this->clips) - 1];
		imagesetclip($this->image, ...$clip);
	}

	/**
	 * Closes the drawing and encodes the image.
	 * @param ImageFormat $format a raster format
	 * @param int $quality the quality of a JPEG or WebP image, from 1 to 100
	 * @throws RenderException if the format is not a raster format this PHP can write, or GD fails
	 * @return string the encoded image
	 */
	public function finish(ImageFormat $format, int $quality = 90): string
	{
		if (!self::writes($format)) {
			throw new RenderException('The GD extension in this PHP cannot write the ' . $format->value . ' format.');
		}
		$final = self::create($this->width, $this->height);
		if ($format === ImageFormat::Jpeg) {
			// JPEG has no transparency; what is clear becomes white, not black.
			imagefilledrectangle($final, 0, 0, $this->width - 1, $this->height - 1, imagecolorallocate($final, 255, 255, 255));
		}
		imagealphablending($final, true);
		if (!imagecopyresampled($final, $this->image, 0, 0, 0, 0, $this->width, $this->height, $this->width * $this->scale, $this->height * $this->scale)) {
			throw new RenderException('GD could not scale the image.');
		}
		foreach ($this->texts as [$x, $y, $text, $style]) {
			$this->drawText($final, $x, $y, $text, $style);
		}
		$quality = max(1, min(100, $quality));
		ob_start();
		try {
			$ok = match ($format) {
				ImageFormat::Png => imagepng($final, null, 6),
				ImageFormat::Jpeg => imagejpeg($final, null, $quality),
				ImageFormat::Webp => imagewebp($final, null, $quality),
				ImageFormat::Avif => imageavif($final, null, $quality),
				default => imagegif($final),
			};
		} finally {
			$bytes = (string) ob_get_clean();
		}
		if (!$ok || $bytes === '') {
			throw new RenderException('GD could not encode the image.');
		}
		return $bytes;
	}

	/**
	 * @param ImageFormat $format a format
	 * @return bool whether the GD in this PHP can encode the format
	 */
	public static function writes(ImageFormat $format): bool
	{
		[$function, $type] = match ($format) {
			ImageFormat::Png => ['imagepng', IMG_PNG],
			ImageFormat::Jpeg => ['imagejpeg', IMG_JPG],
			ImageFormat::Webp => ['imagewebp', IMG_WEBP],
			ImageFormat::Gif => ['imagegif', IMG_GIF],
			ImageFormat::Avif => ['imageavif', IMG_AVIF],
			ImageFormat::Svg => ['', 0],
		};
		return $function !== '' && function_exists($function) && function_exists('imagetypes') && (imagetypes() & $type) !== 0;
	}

	/**
	 * @param TextStyle $style how some text is drawn
	 * @return string the font file that text is drawn with
	 */
	private function font(TextStyle $style): string
	{
		return (string) ($style->bold ? $this->boldFontFile ?? $this->fontFile : $this->fontFile);
	}

	/**
	 * @param int $width the width in pixels
	 * @param int $height the height in pixels
	 * @throws RenderException if GD refuses the image
	 * @return \GdImage a fully transparent true-colour image
	 */
	private static function create(int $width, int $height): \GdImage
	{
		$image = imagecreatetruecolor($width, $height);
		if ($image === false) {
			throw new RenderException('GD could not create the image.');
		}
		imagealphablending($image, false);
		imagesavealpha($image, true);
		imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, (int) imagecolorallocatealpha($image, 255, 255, 255, 127));
		imagealphablending($image, true);
		return $image;
	}

	/**
	 * @param float $value a coordinate in image pixels
	 * @return int the coordinate on the working canvas, bounded
	 */
	private function px(float $value): int
	{
		return (int) round(max(-1.0e5, min(1.0e5, is_finite($value) ? $value : 0.0)) * $this->scale * $this->zoom);
	}

	/**
	 * @param Color $color a colour
	 * @param null|\GdImage $image the image to allocate it in; null is the working canvas
	 * @return int the colour as GD identifies it
	 */
	private function color(Color $color, ?\GdImage $image = null): int
	{
		return (int) imagecolorallocatealpha($image ?? $this->image, $color->r, $color->g, $color->b, (int) round((1 - $color->a) * 127));
	}

	/**
	 * @param list<array{0: float, 1: float}> $points the corners, in image pixels
	 * @param Color $color the fill colour
	 */
	private function fillPolygon(array $points, Color $color): void
	{
		if (count($points) < 3) {
			return;
		}
		$flat = [];
		foreach ($points as [$x, $y]) {
			$flat[] = $this->px($x);
			$flat[] = $this->px($y);
		}
		imagefilledpolygon($this->image, $flat, $this->color($color));
	}

	/**
	 * Strokes a run of straight segments, dashed if the style says so.
	 * @param list<array{0: float, 1: float}> $points the vertices, in image pixels
	 * @param bool $closed whether the last vertex joins the first
	 * @param Style $style the stroke to draw with
	 */
	private function strokeLine(array $points, bool $closed, Style $style): void
	{
		if (count($points) < 2 || $style->stroke === null || $style->width <= 0) {
			return;
		}
		if ($closed) {
			$points[] = $points[0];
		}
		$color = $this->color($style->stroke);
		$thickness = max(1.0, $style->width * $this->scale * $this->zoom);
		$dash = array_values(array_filter(array_slice($style->dash, 0, 8), static fn (float|int $length): bool => $length > 0));
		if (count($dash) < 2) {
			for ($i = 1, $n = count($points); $i < $n; $i++) {
				$this->segment($points[$i - 1], $points[$i], $thickness, $color, !$style->crisp);
			}
			return;
		}
		$index = 0;
		$left = (float) $dash[0];
		$drawing = true;
		for ($i = 1, $n = count($points); $i < $n; $i++) {
			[$ax, $ay] = $points[$i - 1];
			[$bx, $by] = $points[$i];
			$length = hypot($bx - $ax, $by - $ay);
			$done = 0.0;
			for ($guard = 0; $done < $length && $guard < 4096; $guard++) {
				$take = min($left, $length - $done);
				if ($drawing) {
					$from = [$ax + ($bx - $ax) * $done / $length, $ay + ($by - $ay) * $done / $length];
					$to = [$ax + ($bx - $ax) * ($done + $take) / $length, $ay + ($by - $ay) * ($done + $take) / $length];
					$this->segment($from, $to, $thickness, $color, false);
				}
				$done += $take;
				$left -= $take;
				if ($left <= 1.0e-9) {
					$index = ($index + 1) % count($dash);
					$left = (float) $dash[$index];
					$drawing = !$drawing;
				}
			}
		}
	}

	/**
	 * @param array{0: float, 1: float} $from one end, in image pixels
	 * @param array{0: float, 1: float} $to the other end
	 * @param float $thickness the line width, in canvas pixels
	 * @param int $color the GD colour
	 * @param bool $round whether the ends are rounded
	 */
	private function segment(array $from, array $to, float $thickness, int $color, bool $round): void
	{
		[$x1, $y1, $x2, $y2] = [$this->px($from[0]), $this->px($from[1]), $this->px($to[0]), $this->px($to[1])];
		if ($thickness < 1.5) {
			imageline($this->image, $x1, $y1, $x2, $y2, $color);
			return;
		}
		$length = hypot($x2 - $x1, $y2 - $y1);
		if ($length > 0) {
			$nx = -($y2 - $y1) / $length * $thickness / 2;
			$ny = ($x2 - $x1) / $length * $thickness / 2;
			imagefilledpolygon($this->image, [
				(int) round($x1 + $nx), (int) round($y1 + $ny), (int) round($x2 + $nx), (int) round($y2 + $ny),
				(int) round($x2 - $nx), (int) round($y2 - $ny), (int) round($x1 - $nx), (int) round($y1 - $ny),
			], $color);
		}
		if ($round && $thickness >= 3) {
			$diameter = (int) round($thickness);
			imagefilledellipse($this->image, $x1, $y1, $diameter, $diameter, $color);
			imagefilledellipse($this->image, $x2, $y2, $diameter, $diameter, $color);
		}
	}

	/**
	 * @param \GdImage $image the image at its true size
	 * @param float $x the x of the anchor point
	 * @param float $y the y of the anchor point
	 * @param string $text cleaned text
	 * @param TextStyle $style how the text is drawn and placed
	 */
	private function drawText(\GdImage $image, float $x, float $y, string $text, TextStyle $style): void
	{
		$color = $this->color($style->color, $image);
		$width = $this->textWidth($text, $style) * $this->zoom;
		$x *= $this->zoom;
		$y *= $this->zoom;
		$size = $style->size * $this->zoom;
		$along = match ($style->anchor) {
			TextStyle::MIDDLE => -$width / 2,
			TextStyle::END => -$width,
			default => 0.0,
		};
		if ($this->fontFile !== null) {
			$across = match ($style->baseline) {
				TextStyle::TOP => $size * 0.8,
				TextStyle::BOTTOM => -$size * 0.22,
				default => $size * 0.34,
			};
			$angle = deg2rad($style->angle);
			$px = $x + $along * cos($angle) - $across * sin($angle);
			$py = $y + $along * sin($angle) + $across * cos($angle);
			imagettftext($image, $size * 0.75, -$style->angle, (int) round($px), (int) round($py), $color, $this->font($style), $text);
			return;
		}
		// The built-in fonts are single-byte and draw only level or straight up.
		$font = self::bitmapFont($size);
		$ascii = (string) preg_replace('/[^\x20-\x7E]/u', '?', $text);
		$height = imagefontheight($font);
		$across = match ($style->baseline) {
			TextStyle::TOP => 0.0,
			TextStyle::BOTTOM => (float) -$height,
			default => -$height / 2,
		};
		if ($style->angle < -20) {
			imagestringup($image, $font, (int) round($x + $across), (int) round($y - $along), $ascii, $color);
		} else {
			imagestring($image, $font, (int) round($x + $along), (int) round($y + $across), $ascii, $color);
		}
	}

	/**
	 * @param float $size a font size in pixels
	 * @return int the built-in GD font nearest that size
	 */
	private static function bitmapFont(float $size): int
	{
		return match (true) {
			$size < 10 => 1,
			$size < 12 => 2,
			$size < 14 => 3,
			$size < 17 => 4,
			default => 5,
		};
	}
}
