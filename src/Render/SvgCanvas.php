<?php

/**
 * SvgCanvas class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Render;

use Belisoful\Charts\Animation;
use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\Exception\RenderException;
use Belisoful\Charts\Limits;
use Belisoful\Charts\Text\Text;

/**
 * SvgCanvas class.
 *
 * Draws a chart as an SVG document. The document is assembled from a fixed
 * vocabulary, and the only things that vary are numbers this class formats,
 * colours it writes as `#rrggbb`, identifiers it generates, and text it
 * escapes. It therefore never contains a script, an event attribute, a
 * `style` attribute, a link, an image, a `foreignObject` or a reference to
 * anything outside itself, whatever the chart's data and labels hold.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class SvgCanvas implements Canvas
{
	/** The most animation turns that get a delay of their own. */
	private const int MAX_STEPS = 30;

	/** @var list<string> the document body, in pieces */
	private array $parts = [];

	/** @var int the length of the body so far, in bytes */
	private int $bytes = 0;

	/** @var int the clip paths defined so far */
	private int $clips = 0;

	/** @var int the groups and clips currently open */
	private int $depth = 0;

	/**
	 * @param float $width the width of the drawing
	 * @param float $height the height of the drawing
	 * @param Limits $limits the limits whose `maxOutputBytes` the document must fit
	 * @param string $idPrefix the prefix of every identifier in the document: a letter, then letters, digits, hyphens or underscores
	 * @param null|Animation $animation the entrance animation, or null for a still chart
	 * @param bool $tooltips whether groups carry their tooltip as a `<title>`
	 */
	public function __construct(
		private float $width,
		private float $height,
		private Limits $limits,
		private string $idPrefix = 'chart',
		private ?Animation $animation = null,
		private bool $tooltips = true,
	) {
		if (preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,39}$/D', $idPrefix) !== 1) {
			throw new RenderException('An SVG identifier prefix is a letter followed by up to 39 letters, digits, hyphens or underscores.');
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
		$this->add('<rect x="' . $this->n($x) . '" y="' . $this->n($y) . '" width="' . $this->n($w) . '" height="' . $this->n($h) . '"' . $this->paint($style) . '/>');
	}

	/**
	 * {@inheritDoc}
	 */
	public function line(float $x1, float $y1, float $x2, float $y2, Style $style): void
	{
		$this->add('<line x1="' . $this->n($x1) . '" y1="' . $this->n($y1) . '" x2="' . $this->n($x2) . '" y2="' . $this->n($y2) . '"' . $this->paint($style, false) . '/>');
	}

	/**
	 * {@inheritDoc}
	 */
	public function circle(float $cx, float $cy, float $r, Style $style): void
	{
		$this->add('<circle cx="' . $this->n($cx) . '" cy="' . $this->n($cy) . '" r="' . $this->n(max(0.0, $r)) . '"' . $this->paint($style) . '/>');
	}

	/**
	 * {@inheritDoc}
	 */
	public function polygon(array $points, Style $style): void
	{
		if (count($points) < 2) {
			return;
		}
		$list = [];
		foreach ($points as [$x, $y]) {
			$list[] = $this->n($x) . ',' . $this->n($y);
		}
		$this->add('<polygon points="' . implode(' ', $list) . '"' . $this->paint($style) . '/>');
	}

	/**
	 * {@inheritDoc}
	 */
	public function path(Path $path, Style $style): void
	{
		if ($path->isEmpty()) {
			return;
		}
		$d = '';
		foreach ($path->commands() as $command) {
			$d .= $command[0];
			for ($i = 1, $n = count($command); $i < $n; $i++) {
				$d .= ($i > 1 ? ' ' : '') . $this->n($command[$i]);
			}
		}
		$length = $this->animation !== null && $style->motion === Motion::Draw && $style->dash === [] ? ' pathLength="1"' : '';
		$this->add('<path d="' . $d . '"' . $length . $this->paint($style) . '/>');
	}

	/**
	 * {@inheritDoc}
	 */
	public function text(float $x, float $y, string $text, TextStyle $style): void
	{
		if ($text === '') {
			return;
		}
		// Placed by arithmetic: renderers disagree about dominant-baseline.
		$dy = match ($style->baseline) {
			TextStyle::TOP => $style->size * 0.8,
			TextStyle::BOTTOM => -$style->size * 0.22,
			default => $style->size * 0.34,
		};
		$attributes = ' x="' . $this->n($x) . '" y="' . $this->n($y + $dy) . '" font-size="' . $this->n($style->size) . '" fill="' . $style->color->hex() . '"';
		if ($style->color->a < 1.0) {
			$attributes .= ' fill-opacity="' . $this->n($style->color->a) . '"';
		}
		if ($style->anchor !== TextStyle::START) {
			$attributes .= ' text-anchor="' . ($style->anchor === TextStyle::END ? 'end' : 'middle') . '"';
		}
		if ($style->bold) {
			$attributes .= ' font-weight="bold"';
		}
		if ($style->angle !== 0.0) {
			$attributes .= ' transform="rotate(' . $this->n($style->angle) . ' ' . $this->n($x) . ' ' . $this->n($y) . ')"';
		}
		$this->add('<text' . $attributes . '>' . Text::escape($text) . '</text>');
	}

	/**
	 * {@inheritDoc}
	 */
	public function textWidth(string $text, TextStyle $style): float
	{
		return Text::width($text, $style->size, $style->bold);
	}

	/**
	 * {@inheritDoc}
	 */
	public function beginGroup(string $tooltip = ''): void
	{
		$this->depth++;
		$this->add('<g>' . ($tooltip !== '' && $this->tooltips ? '<title>' . Text::escape($tooltip) . '</title>' : ''));
	}

	/**
	 * {@inheritDoc}
	 */
	public function endGroup(): void
	{
		if ($this->depth > 0) {
			$this->depth--;
			$this->add('</g>');
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function beginClip(float $x, float $y, float $w, float $h): void
	{
		$id = $this->idPrefix . '-c' . ++$this->clips;
		$this->depth++;
		$this->add('<clipPath id="' . $id . '"><rect x="' . $this->n($x) . '" y="' . $this->n($y) . '" width="' . $this->n(max(0.0, $w)) . '" height="' . $this->n(max(0.0, $h)) . '"/></clipPath><g clip-path="url(#' . $id . ')">');
	}

	/**
	 * {@inheritDoc}
	 */
	public function endClip(): void
	{
		$this->endGroup();
	}

	/**
	 * Closes the drawing and returns the document.
	 * @param string $title cleaned text naming the chart, for assistive technology
	 * @param string $description cleaned text describing the chart
	 * @param string $fontFamily a font stack {@see \Belisoful\Charts\Style\Theme::fontFamily()} has checked
	 * @param bool $xmlDeclaration whether the document starts with an XML declaration, as a stand-alone file does
	 * @param bool $responsive whether the document scales to its container instead of stating a fixed size
	 * @param int $scale how many times the chart's own size the document says it is, for a converter that draws it as pixels
	 * @throws LimitExceededException if the document is longer than the limits allow
	 * @return string the SVG document
	 */
	public function finish(string $title, string $description, string $fontFamily, bool $xmlDeclaration = false, bool $responsive = false, int $scale = 1): string
	{
		while ($this->depth > 0) {
			$this->endGroup();
		}
		$head = $xmlDeclaration ? "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n" : '';
		$head .= '<svg xmlns="http://www.w3.org/2000/svg" '
			. ($responsive ? 'width="100%" preserveAspectRatio="xMidYMid meet"' : 'width="' . $this->n($this->width * $scale) . '" height="' . $this->n($this->height * $scale) . '"')
			. ' viewBox="0 0 ' . $this->n($this->width) . ' ' . $this->n($this->height) . '" role="img" font-family="' . Text::escape($fontFamily) . '"';
		$labels = [];
		$body = '';
		if ($title !== '') {
			$labels[] = $this->idPrefix . '-title';
			$body .= '<title id="' . $this->idPrefix . '-title">' . Text::escape($title) . '</title>';
		}
		if ($description !== '') {
			$labels[] = $this->idPrefix . '-desc';
			$body .= '<desc id="' . $this->idPrefix . '-desc">' . Text::escape($description) . '</desc>';
		}
		$head .= ($labels === [] ? '' : ' aria-labelledby="' . implode(' ', $labels) . '"') . '>';
		if ($this->animation !== null) {
			$body .= '<style>' . self::stylesheet($this->animation) . '</style>';
		}
		$document = $head . $body . implode('', $this->parts) . '</svg>';
		$this->limits->check('maxOutputBytes', strlen($document));
		return $document;
	}

	/**
	 * Builds the animation stylesheet. Its only variable parts are whole
	 * numbers of milliseconds.
	 * @param Animation $animation the animation settings
	 * @return string the stylesheet
	 */
	public static function stylesheet(Animation $animation): string
	{
		$css = '@media (prefers-reduced-motion:no-preference){'
			. '.pc-a{animation-duration:' . $animation->duration . 'ms;animation-timing-function:cubic-bezier(.2,.8,.2,1);animation-fill-mode:both;transform-box:fill-box}'
			. '.pc-gu{animation-name:pc-gy;transform-origin:50% 100%}'
			. '.pc-gd{animation-name:pc-gy;transform-origin:50% 0}'
			. '.pc-gr{animation-name:pc-gx;transform-origin:0 50%}'
			. '.pc-gl{animation-name:pc-gx;transform-origin:100% 50%}'
			. '.pc-f{animation-name:pc-f}'
			. '.pc-p{animation-name:pc-p;transform-origin:50% 50%}'
			. '.pc-dr{animation-name:pc-dr;stroke-dasharray:1;animation-duration:' . ($animation->duration * 2) . 'ms}';
		if ($animation->stagger > 0) {
			for ($step = 1; $step <= self::MAX_STEPS; $step++) {
				$css .= '.pc-s' . $step . '{animation-delay:' . ($step * $animation->stagger) . 'ms}';
			}
		}
		return $css
			. '@keyframes pc-gy{from{transform:scaleY(0)}}'
			. '@keyframes pc-gx{from{transform:scaleX(0)}}'
			. '@keyframes pc-f{from{opacity:0}}'
			. '@keyframes pc-p{from{transform:scale(0)}}'
			. '@keyframes pc-dr{from{stroke-dashoffset:1}}'
			. '}';
	}

	/**
	 * @param Style $style how a shape is painted
	 * @param bool $fillable whether the shape has an inside to fill
	 * @return string the presentation attributes, each preceded by a space
	 */
	private function paint(Style $style, bool $fillable = true): string
	{
		$attributes = '';
		if ($fillable) {
			if ($style->fill === null) {
				$attributes .= ' fill="none"';
			} else {
				$attributes .= ' fill="' . $style->fill->hex() . '"';
				if ($style->fill->a < 1.0) {
					$attributes .= ' fill-opacity="' . $this->n($style->fill->a) . '"';
				}
			}
		}
		if ($style->stroke !== null) {
			$attributes .= ' stroke="' . $style->stroke->hex() . '" stroke-width="' . $this->n(max(0.0, $style->width)) . '"';
			if ($style->stroke->a < 1.0) {
				$attributes .= ' stroke-opacity="' . $this->n($style->stroke->a) . '"';
			}
			if ($style->dash !== []) {
				$attributes .= ' stroke-dasharray="' . implode(' ', array_map(fn (float|int $length): string => $this->n(max(0.0, (float) $length)), array_slice($style->dash, 0, 8))) . '"';
			}
			if (!$style->crisp) {
				$attributes .= ' stroke-linejoin="round" stroke-linecap="round"';
			}
		}
		if ($style->crisp) {
			$attributes .= ' shape-rendering="crispEdges"';
		}
		if ($this->animation !== null && $style->motion !== null && !($style->motion === Motion::Draw && $style->dash !== [])) {
			$step = max(0, min(self::MAX_STEPS, $style->step));
			$attributes .= ' class="pc-a pc-' . $style->motion->value . ($step > 0 && $this->animation->stagger > 0 ? ' pc-s' . $step : '') . '"';
		}
		return $attributes;
	}

	/**
	 * Formats a coordinate: two decimals at most, bounded, never anything but a number.
	 * @param float $value the coordinate
	 * @throws RenderException if the value is not finite
	 * @return string the coordinate as text
	 */
	private function n(float $value): string
	{
		if (!is_finite($value)) {
			throw new RenderException('A coordinate is not a finite number.');
		}
		// Formatted, not rounded and then formatted: round() settles a value that lies
		// between two hundredths differently from one PHP version to the next, and
		// the same chart should be the same document on all of them.
		$text = rtrim(rtrim(sprintf('%.2F', max(-1.0e6, min(1.0e6, $value))), '0'), '.');
		return $text === '-0' ? '0' : $text;
	}

	/**
	 * @param string $markup a piece of the document body
	 * @throws LimitExceededException if the document has outgrown the limits
	 */
	private function add(string $markup): void
	{
		$this->bytes += strlen($markup);
		if ($this->bytes > $this->limits->maxOutputBytes) {
			throw new LimitExceededException('maxOutputBytes', $this->limits->maxOutputBytes);
		}
		$this->parts[] = $markup;
	}
}
