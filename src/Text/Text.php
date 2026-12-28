<?php

/**
 * Text class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Text;

use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\Limits;

/**
 * Text class.
 *
 * Everything the library does to a string before it is stored, measured or
 * written. A title, a label and a series name all pass through {@see clean()}
 * on the way in, so every string a chart holds is well-formed UTF-8 on one
 * line with no character an XML document may not carry and none that reorders
 * the text around it. {@see escape()} is the one place markup characters are
 * neutralised on the way out.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Text
{
	/**
	 * Advance widths of the printable ASCII characters in a Helvetica-like face,
	 * in thousandths of the font size, from U+0020.
	 */
	private const array ASCII_WIDTHS = [
		278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
		556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
		1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
		667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
		333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
		556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
	];

	/**
	 * Makes a string safe to keep as chart text.
	 *
	 * Ill-formed UTF-8 becomes U+FFFD. Line breaks and tabs become spaces. The
	 * characters XML 1.0 forbids, the other C0 and C1 controls, the Unicode
	 * noncharacters and the bidirectional controls (which can make a label read
	 * as something other than what it holds) are removed. Runs of spaces
	 * collapse and the ends are trimmed.
	 *
	 * @param string $text the text as supplied
	 * @param null|Limits $limits the limits whose `maxTextLength` the result must fit; null does not check
	 * @throws LimitExceededException if the cleaned text is longer than the limit
	 * @return string the cleaned text
	 */
	public static function clean(string $text, ?Limits $limits = null): string
	{
		if ($limits !== null && strlen($text) > $limits->maxTextLength * 4 + 64) {
			// Refused before any scan: four bytes is the longest character.
			throw new LimitExceededException('maxTextLength', $limits->maxTextLength);
		}
		if ($text !== '' && preg_match('//u', $text) !== 1) {
			// ENT_SUBSTITUTE replaces each ill-formed sequence with U+FFFD.
			$text = htmlspecialchars_decode(htmlspecialchars($text, ENT_NOQUOTES | ENT_SUBSTITUTE | ENT_XML1, 'UTF-8'), ENT_NOQUOTES | ENT_XML1);
			if (preg_match('//u', $text) !== 1) {
				throw new InvalidDataException('Text is not valid UTF-8.');
			}
		}
		$text = preg_replace(
			[
				'/[\t\n\r\x{0085}\x{2028}\x{2029}]+/u',
				'/[\x00-\x1F\x7F-\x{009F}\x{061C}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FDD0}-\x{FDEF}\x{FEFF}\x{FFF9}-\x{FFFB}\x{FFFE}\x{FFFF}]/u',
				'/[\x{1FFFE}\x{1FFFF}\x{2FFFE}\x{2FFFF}\x{3FFFE}\x{3FFFF}\x{4FFFE}\x{4FFFF}\x{5FFFE}\x{5FFFF}\x{6FFFE}\x{6FFFF}\x{7FFFE}\x{7FFFF}\x{8FFFE}\x{8FFFF}\x{9FFFE}\x{9FFFF}\x{AFFFE}\x{AFFFF}\x{BFFFE}\x{BFFFF}\x{CFFFE}\x{CFFFF}\x{DFFFE}\x{DFFFF}\x{E0001}\x{E0020}-\x{E007F}\x{EFFFE}\x{EFFFF}\x{FFFFE}\x{FFFFF}\x{10FFFE}\x{10FFFF}]/u',
				'/ {2,}/',
			],
			[' ', '', '', ' '],
			$text,
		);
		if ($text === null) {
			throw new InvalidDataException('Text could not be read.');
		}
		$text = trim($text, ' ');
		if ($limits !== null && self::length($text) > $limits->maxTextLength) {
			throw new LimitExceededException('maxTextLength', $limits->maxTextLength);
		}
		return $text;
	}

	/**
	 * Escapes text for an XML text node or a quoted attribute value.
	 * @param string $text the text, which need not have been cleaned
	 * @return string the text with `&`, `<`, `>`, `"` and `'` as references
	 */
	public static function escape(string $text): string
	{
		return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_XML1, 'UTF-8');
	}

	/**
	 * @param string $text well-formed UTF-8
	 * @return int the number of characters (code points)
	 */
	public static function length(string $text): int
	{
		if (function_exists('mb_strlen')) {
			return mb_strlen($text, 'UTF-8');
		}
		return (int) preg_match_all('/./us', $text);
	}

	/**
	 * Splits text into its characters.
	 * @param string $text well-formed UTF-8
	 * @return list<string> the code points
	 */
	public static function chars(string $text): array
	{
		$chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
		return $chars === false ? [] : $chars;
	}

	/**
	 * Estimates how wide text is when drawn.
	 *
	 * An SVG renderer has no font to ask, so the width comes from the metrics of
	 * a Helvetica-like face for ASCII and from the character's class otherwise:
	 * nothing for a combining mark, a full em for a wide East Asian character
	 * or an emoji, and a little over half an em for the rest.
	 *
	 * @param string $text cleaned text
	 * @param float $size the font size
	 * @param bool $bold whether the text is bold
	 * @return float the estimated width, in the unit of the size
	 */
	public static function width(string $text, float $size, bool $bold = false): float
	{
		$units = 0;
		if (strlen($text) === strspn($text, ' !"#$%&\'()*+,-./0123456789:;<=>?@ABCDEFGHIJKLMNOPQRSTUVWXYZ[\\]^_`abcdefghijklmnopqrstuvwxyz{|}~')) {
			for ($i = 0, $n = strlen($text); $i < $n; $i++) {
				$units += self::ASCII_WIDTHS[ord($text[$i]) - 32];
			}
		} else {
			foreach (self::chars($text) as $char) {
				$units += self::charUnits($char);
			}
		}
		return $units * $size / 1000 * ($bold ? 1.07 : 1.0);
	}

	/**
	 * Shortens text to fit a width, ending it with an ellipsis when it was cut.
	 * @param string $text cleaned text
	 * @param float $maxWidth the width to fit
	 * @param float $size the font size
	 * @param bool $bold whether the text is bold
	 * @return string the text, or its beginning followed by an ellipsis; empty if not even the ellipsis fits
	 */
	public static function fit(string $text, float $maxWidth, float $size, bool $bold = false): string
	{
		if (self::width($text, $size, $bold) <= $maxWidth) {
			return $text;
		}
		$scale = $size / 1000 * ($bold ? 1.07 : 1.0);
		$room = $maxWidth - 1000 * $scale;
		if ($room <= 0) {
			return '';
		}
		$kept = '';
		$used = 0.0;
		foreach (self::chars($text) as $char) {
			$used += self::charUnits($char) * $scale;
			if ($used > $room) {
				break;
			}
			$kept .= $char;
		}
		$kept = rtrim($kept, ' ');
		return $kept === '' ? '' : $kept . "\u{2026}";
	}

	/**
	 * @param string $char one character
	 * @return int its advance width in thousandths of the font size
	 */
	private static function charUnits(string $char): int
	{
		if (strlen($char) === 1) {
			$code = ord($char);
			return $code >= 32 && $code < 127 ? self::ASCII_WIDTHS[$code - 32] : 0;
		}
		if (preg_match('/^[\p{Mn}\p{Me}\p{Cf}]$/u', $char) === 1) {
			return 0;
		}
		if (preg_match('/^[\x{1100}-\x{115F}\x{2E80}-\x{A4CF}\x{AC00}-\x{D7A3}\x{F900}-\x{FAFF}\x{FE30}-\x{FE4F}\x{FF00}-\x{FF60}\x{FFE0}-\x{FFE6}\x{1F300}-\x{1FAFF}\x{20000}-\x{3FFFD}]$/u', $char) === 1) {
			return 1000;
		}
		return 600;
	}
}
