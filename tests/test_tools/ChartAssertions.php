<?php

/**
 * ChartAssertions trait file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Animation;
use Belisoful\Charts\Render\SvgCanvas;

/**
 * ChartAssertions provides the checks every test of rendered output shares.
 *
 * {@see assertSafeSvg()} is the library's safety claim written as a test: it
 * parses a document with a real XML parser and requires every element and
 * attribute to be on a short list, so anything a hostile label or value
 * managed to add to the markup fails it, whatever form it takes.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
trait ChartAssertions
{
	/** The elements a chart may contain. */
	private const ELEMENTS = ['svg', 'title', 'desc', 'style', 'g', 'rect', 'line', 'circle', 'polygon', 'path', 'text', 'clipPath'];

	/** The attributes a chart may contain. */
	private const ATTRIBUTES = [
		'xmlns', 'width', 'height', 'viewBox', 'role', 'font-family', 'aria-labelledby', 'preserveAspectRatio', 'id',
		'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'points', 'd', 'pathLength', 'fill', 'fill-opacity', 'stroke',
		'stroke-width', 'stroke-opacity', 'stroke-dasharray', 'stroke-linejoin', 'stroke-linecap', 'shape-rendering',
		'class', 'clip-path', 'font-size', 'font-weight', 'text-anchor', 'transform',
	];

	/**
	 * Requires a string to be a well-formed SVG document built only from the
	 * library's own vocabulary.
	 * @param string $svg the document
	 * @return \DOMDocument the parsed document
	 */
	protected function assertSafeSvg(string $svg): \DOMDocument
	{
		$this->assertSame(1, preg_match('//u', $svg), 'the document is valid UTF-8');
		$this->assertDoesNotMatchRegularExpression('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $svg, 'the document holds no control characters');
		$this->assertStringNotContainsString('<!', $svg, 'the document declares no doctype, entity, comment or CDATA section');
		$document = new \DOMDocument();
		$previous = libxml_use_internal_errors(true);
		$loaded = $document->loadXML($svg, LIBXML_NONET);
		$errors = libxml_get_errors();
		libxml_clear_errors();
		libxml_use_internal_errors($previous);
		$this->assertTrue($loaded, 'the document is well-formed XML: ' . ($errors[0]->message ?? ''));
		$this->assertSame('svg', $document->documentElement->localName);
		$this->assertSame('http://www.w3.org/2000/svg', $document->documentElement->namespaceURI);
		foreach ($document->getElementsByTagName('*') as $element) {
			$this->assertContains($element->localName, self::ELEMENTS, "unexpected element <{$element->nodeName}>");
			$this->assertSame('http://www.w3.org/2000/svg', $element->namespaceURI);
			foreach ($element->attributes as $attribute) {
				$this->assertContains($attribute->nodeName, self::ATTRIBUTES, "unexpected attribute {$attribute->nodeName}");
				$value = $attribute->nodeValue;
				switch ($attribute->nodeName) {
					case 'fill':
					case 'stroke':
						$this->assertMatchesRegularExpression('/^(none|#[0-9a-f]{6})$/D', $value);
						break;
					case 'clip-path':
						$this->assertMatchesRegularExpression('/^url\(#[A-Za-z][A-Za-z0-9_-]*-c\d+\)$/D', $value);
						break;
					case 'class':
						$this->assertMatchesRegularExpression('/^pc-a pc-(gu|gd|gr|gl|f|p|dr)( pc-s\d{1,2})?$/D', $value);
						break;
					case 'id':
					case 'aria-labelledby':
						$this->assertMatchesRegularExpression('/^[A-Za-z][A-Za-z0-9_ -]*$/D', $value);
						break;
					case 'transform':
						$this->assertMatchesRegularExpression('/^rotate\(-?[\d.]+ -?[\d.]+ -?[\d.]+\)$/D', $value);
						break;
					case 'd':
						$this->assertMatchesRegularExpression('/^[MLCZ\d .-]+$/D', $value);
						break;
					case 'points':
						$this->assertMatchesRegularExpression('/^[\d ,.-]+$/D', $value);
						break;
					case 'font-family':
						$this->assertMatchesRegularExpression('/^[A-Za-z0-9 _,-]+$/D', $value);
						break;
					case 'xmlns':
					case 'role':
					case 'preserveAspectRatio':
					case 'text-anchor':
					case 'font-weight':
					case 'stroke-linejoin':
					case 'stroke-linecap':
					case 'shape-rendering':
						$this->assertMatchesRegularExpression('/^[A-Za-z0-9 :\/.]+$/D', $value);
						break;
					case 'viewBox':
					case 'stroke-dasharray':
						$this->assertMatchesRegularExpression('/^[\d .]+$/D', $value);
						break;
					default:
						$this->assertMatchesRegularExpression('/^-?\d+(\.\d+)?%?$/D', $value, "attribute {$attribute->nodeName} is a number");
				}
			}
		}
		foreach ($document->getElementsByTagName('style') as $style) {
			$this->assertMatchesRegularExpression('/^@media \(prefers-reduced-motion:no-preference\)\{[A-Za-z0-9 .:;,%(){}@-]+\}$/D', $style->textContent);
			$this->assertStringNotContainsString('url', $style->textContent);
			$this->assertStringNotContainsString('@import', $style->textContent);
		}
		return $document;
	}

	/**
	 * @param \DOMDocument $document a parsed chart
	 * @return list<string> the text of every label, title and tooltip in it
	 */
	protected function svgTexts(\DOMDocument $document): array
	{
		$texts = [];
		foreach (['text', 'title', 'desc'] as $tag) {
			foreach ($document->getElementsByTagName($tag) as $node) {
				$texts[] = $node->textContent;
			}
		}
		return $texts;
	}

	/**
	 * @param \DOMDocument $document a parsed chart
	 * @param string $tag an element name
	 * @return int how many such elements the chart holds
	 */
	protected function svgCount(\DOMDocument $document, string $tag): int
	{
		return $document->getElementsByTagName($tag)->length;
	}

	/**
	 * @return string the animation stylesheet for the default timing
	 */
	protected function defaultStylesheet(): string
	{
		return SvgCanvas::stylesheet(new Animation());
	}
}
