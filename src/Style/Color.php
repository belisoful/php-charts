<?php

/**
 * Color class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Style;

use Belisoful\Charts\Exception\InvalidDataException;

/**
 * Color class.
 *
 * An sRGB colour with an alpha. A colour enters the library as a string only
 * through {@see parse()}, which accepts the hexadecimal, `rgb()`, `hsl()` and
 * named forms and nothing else, and it leaves as `#rrggbb` with the alpha as a
 * separate number. No colour string a caller wrote is ever copied into the
 * output, so a colour cannot carry `url(…)`, a script or a second attribute
 * into a document.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Color
{
	/** The CSS named colours, as 0xRRGGBB. */
	private const array NAMED = [
		'aliceblue' => 0xF0F8FF, 'antiquewhite' => 0xFAEBD7, 'aqua' => 0x00FFFF, 'aquamarine' => 0x7FFFD4,
		'azure' => 0xF0FFFF, 'beige' => 0xF5F5DC, 'bisque' => 0xFFE4C4, 'black' => 0x000000,
		'blanchedalmond' => 0xFFEBCD, 'blue' => 0x0000FF, 'blueviolet' => 0x8A2BE2, 'brown' => 0xA52A2A,
		'burlywood' => 0xDEB887, 'cadetblue' => 0x5F9EA0, 'chartreuse' => 0x7FFF00, 'chocolate' => 0xD2691E,
		'coral' => 0xFF7F50, 'cornflowerblue' => 0x6495ED, 'cornsilk' => 0xFFF8DC, 'crimson' => 0xDC143C,
		'cyan' => 0x00FFFF, 'darkblue' => 0x00008B, 'darkcyan' => 0x008B8B, 'darkgoldenrod' => 0xB8860B,
		'darkgray' => 0xA9A9A9, 'darkgreen' => 0x006400, 'darkgrey' => 0xA9A9A9, 'darkkhaki' => 0xBDB76B,
		'darkmagenta' => 0x8B008B, 'darkolivegreen' => 0x556B2F, 'darkorange' => 0xFF8C00, 'darkorchid' => 0x9932CC,
		'darkred' => 0x8B0000, 'darksalmon' => 0xE9967A, 'darkseagreen' => 0x8FBC8F, 'darkslateblue' => 0x483D8B,
		'darkslategray' => 0x2F4F4F, 'darkslategrey' => 0x2F4F4F, 'darkturquoise' => 0x00CED1, 'darkviolet' => 0x9400D3,
		'deeppink' => 0xFF1493, 'deepskyblue' => 0x00BFFF, 'dimgray' => 0x696969, 'dimgrey' => 0x696969,
		'dodgerblue' => 0x1E90FF, 'firebrick' => 0xB22222, 'floralwhite' => 0xFFFAF0, 'forestgreen' => 0x228B22,
		'fuchsia' => 0xFF00FF, 'gainsboro' => 0xDCDCDC, 'ghostwhite' => 0xF8F8FF, 'gold' => 0xFFD700,
		'goldenrod' => 0xDAA520, 'gray' => 0x808080, 'green' => 0x008000, 'greenyellow' => 0xADFF2F,
		'grey' => 0x808080, 'honeydew' => 0xF0FFF0, 'hotpink' => 0xFF69B4, 'indianred' => 0xCD5C5C,
		'indigo' => 0x4B0082, 'ivory' => 0xFFFFF0, 'khaki' => 0xF0E68C, 'lavender' => 0xE6E6FA,
		'lavenderblush' => 0xFFF0F5, 'lawngreen' => 0x7CFC00, 'lemonchiffon' => 0xFFFACD, 'lightblue' => 0xADD8E6,
		'lightcoral' => 0xF08080, 'lightcyan' => 0xE0FFFF, 'lightgoldenrodyellow' => 0xFAFAD2, 'lightgray' => 0xD3D3D3,
		'lightgreen' => 0x90EE90, 'lightgrey' => 0xD3D3D3, 'lightpink' => 0xFFB6C1, 'lightsalmon' => 0xFFA07A,
		'lightseagreen' => 0x20B2AA, 'lightskyblue' => 0x87CEFA, 'lightslategray' => 0x778899, 'lightslategrey' => 0x778899,
		'lightsteelblue' => 0xB0C4DE, 'lightyellow' => 0xFFFFE0, 'lime' => 0x00FF00, 'limegreen' => 0x32CD32,
		'linen' => 0xFAF0E6, 'magenta' => 0xFF00FF, 'maroon' => 0x800000, 'mediumaquamarine' => 0x66CDAA,
		'mediumblue' => 0x0000CD, 'mediumorchid' => 0xBA55D3, 'mediumpurple' => 0x9370DB, 'mediumseagreen' => 0x3CB371,
		'mediumslateblue' => 0x7B68EE, 'mediumspringgreen' => 0x00FA9A, 'mediumturquoise' => 0x48D1CC, 'mediumvioletred' => 0xC71585,
		'midnightblue' => 0x191970, 'mintcream' => 0xF5FFFA, 'mistyrose' => 0xFFE4E1, 'moccasin' => 0xFFE4B5,
		'navajowhite' => 0xFFDEAD, 'navy' => 0x000080, 'oldlace' => 0xFDF5E6, 'olive' => 0x808000,
		'olivedrab' => 0x6B8E23, 'orange' => 0xFFA500, 'orangered' => 0xFF4500, 'orchid' => 0xDA70D6,
		'palegoldenrod' => 0xEEE8AA, 'palegreen' => 0x98FB98, 'paleturquoise' => 0xAFEEEE, 'palevioletred' => 0xDB7093,
		'papayawhip' => 0xFFEFD5, 'peachpuff' => 0xFFDAB9, 'peru' => 0xCD853F, 'pink' => 0xFFC0CB,
		'plum' => 0xDDA0DD, 'powderblue' => 0xB0E0E6, 'purple' => 0x800080, 'rebeccapurple' => 0x663399,
		'red' => 0xFF0000, 'rosybrown' => 0xBC8F8F, 'royalblue' => 0x4169E1, 'saddlebrown' => 0x8B4513,
		'salmon' => 0xFA8072, 'sandybrown' => 0xF4A460, 'seagreen' => 0x2E8B57, 'seashell' => 0xFFF5EE,
		'sienna' => 0xA0522D, 'silver' => 0xC0C0C0, 'skyblue' => 0x87CEEB, 'slateblue' => 0x6A5ACD,
		'slategray' => 0x708090, 'slategrey' => 0x708090, 'snow' => 0xFFFAFA, 'springgreen' => 0x00FF7F,
		'steelblue' => 0x4682B4, 'tan' => 0xD2B48C, 'teal' => 0x008080, 'thistle' => 0xD8BFD8,
		'tomato' => 0xFF6347, 'turquoise' => 0x40E0D0, 'violet' => 0xEE82EE, 'wheat' => 0xF5DEB3,
		'white' => 0xFFFFFF, 'whitesmoke' => 0xF5F5F5, 'yellow' => 0xFFFF00, 'yellowgreen' => 0x9ACD32,
	];

	/** @var int the red channel, 0 to 255 */
	public readonly int $r;

	/** @var int the green channel, 0 to 255 */
	public readonly int $g;

	/** @var int the blue channel, 0 to 255 */
	public readonly int $b;

	/** @var float the alpha, 0 (clear) to 1 (opaque) */
	public readonly float $a;

	/**
	 * @param int $r the red channel; clamped to 0–255
	 * @param int $g the green channel; clamped to 0–255
	 * @param int $b the blue channel; clamped to 0–255
	 * @param float $a the alpha; clamped to 0–1, and NAN is opaque
	 */
	public function __construct(int $r, int $g, int $b, float $a = 1.0)
	{
		$this->r = max(0, min(255, $r));
		$this->g = max(0, min(255, $g));
		$this->b = max(0, min(255, $b));
		$this->a = is_nan($a) ? 1.0 : max(0.0, min(1.0, $a));
	}

	/**
	 * Reads a colour from text.
	 *
	 * Accepts `#rgb`, `#rgba`, `#rrggbb`, `#rrggbbaa`, `rgb(r, g, b)`,
	 * `rgba(r, g, b, a)`, `hsl(h, s%, l%)`, `hsla(h, s%, l%, a)`, a CSS colour
	 * name and `transparent`, in any letter case.
	 *
	 * @param string $text the colour
	 * @throws InvalidDataException if the text is none of those forms
	 * @return self the colour
	 */
	public static function parse(string $text): self
	{
		if (strlen($text) > 64) {
			throw new InvalidDataException('A colour is not in a recognised form.');
		}
		$text = strtolower(trim($text, " \t"));
		if (isset(self::NAMED[$text])) {
			return self::fromInt(self::NAMED[$text]);
		}
		if ($text === 'transparent') {
			return new self(0, 0, 0, 0.0);
		}
		if (preg_match('/^#([0-9a-f]{3,8})$/D', $text, $m) === 1) {
			$hex = $m[1];
			$length = strlen($hex);
			if ($length === 3 || $length === 4) {
				$hex = implode('', array_map(static fn (string $c): string => $c . $c, str_split($hex)));
			} elseif ($length !== 6 && $length !== 8) {
				throw new InvalidDataException('A colour is not in a recognised form.');
			}
			$alpha = strlen($hex) === 8 ? hexdec(substr($hex, 6, 2)) / 255 : 1.0;
			return new self((int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2)), $alpha);
		}
		$number = '([+-]?(?:\d{1,6}(?:\.\d{0,6})?|\.\d{1,6}))';
		if (preg_match('/^rgba?\(\s*' . $number . '(%?)\s*[, ]\s*' . $number . '(%?)\s*[, ]\s*' . $number . '(%?)\s*(?:[,\/]\s*' . $number . '(%?)\s*)?\)$/D', $text, $m) === 1) {
			// A percentage is scaled by exact integers, so every PHP version rounds it alike.
			$channel = static fn (string $value, string $percent): int => (int) round($percent === '%' ? (float) $value * 255 / 100 : (float) $value);
			return new self($channel($m[1], $m[2]), $channel($m[3], $m[4]), $channel($m[5], $m[6]), self::alpha($m[7] ?? '', $m[8] ?? ''));
		}
		if (preg_match('/^hsla?\(\s*' . $number . '(?:deg)?\s*[, ]\s*' . $number . '%\s*[, ]\s*' . $number . '%\s*(?:[,\/]\s*' . $number . '(%?)\s*)?\)$/D', $text, $m) === 1) {
			return self::hsl((float) $m[1], (float) $m[2] / 100, (float) $m[3] / 100, self::alpha($m[4] ?? '', $m[5] ?? ''));
		}
		throw new InvalidDataException('A colour is not in a recognised form.');
	}

	/**
	 * @param int $rgb the colour as 0xRRGGBB
	 * @param float $alpha the alpha, 0 to 1
	 * @return self the colour
	 */
	public static function fromInt(int $rgb, float $alpha = 1.0): self
	{
		return new self(($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF, $alpha);
	}

	/**
	 * @param float $h the hue in degrees; any value, taken modulo 360
	 * @param float $s the saturation, 0 to 1
	 * @param float $l the lightness, 0 to 1
	 * @param float $alpha the alpha, 0 to 1
	 * @return self the colour
	 */
	public static function hsl(float $h, float $s, float $l, float $alpha = 1.0): self
	{
		$h = is_finite($h) ? fmod(fmod($h, 360.0) + 360.0, 360.0) / 360.0 : 0.0;
		$s = max(0.0, min(1.0, is_nan($s) ? 0.0 : $s));
		$l = max(0.0, min(1.0, is_nan($l) ? 0.0 : $l));
		$q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
		$p = 2 * $l - $q;
		$channel = static function (float $t) use ($p, $q): int {
			$t = $t < 0 ? $t + 1 : ($t > 1 ? $t - 1 : $t);
			$v = match (true) {
				$t < 1 / 6 => $p + ($q - $p) * 6 * $t,
				$t < 1 / 2 => $q,
				$t < 2 / 3 => $p + ($q - $p) * (2 / 3 - $t) * 6,
				default => $p,
			};
			return (int) round($v * 255);
		};
		return new self($channel($h + 1 / 3), $channel($h), $channel($h - 1 / 3), $alpha);
	}

	/**
	 * @return string the colour as `#rrggbb`, without its alpha
	 */
	public function hex(): string
	{
		return sprintf('#%02x%02x%02x', $this->r, $this->g, $this->b);
	}

	/**
	 * @return string the colour as `#rrggbb`, or `#rrggbbaa` when it is not opaque
	 */
	public function __toString(): string
	{
		return $this->a >= 1.0 ? $this->hex() : $this->hex() . sprintf('%02x', (int) round($this->a * 255));
	}

	/**
	 * @param float $alpha the new alpha, 0 to 1
	 * @return self this colour with that alpha
	 */
	public function withAlpha(float $alpha): self
	{
		return new self($this->r, $this->g, $this->b, $alpha);
	}

	/**
	 * Blends this colour toward another.
	 * @param self $other the colour to blend toward
	 * @param float $t how far: 0 is this colour, 1 is the other
	 * @return self the blend
	 */
	public function mix(self $other, float $t): self
	{
		$t = is_nan($t) ? 0.0 : max(0.0, min(1.0, $t));
		return new self(
			(int) round($this->r + ($other->r - $this->r) * $t),
			(int) round($this->g + ($other->g - $this->g) * $t),
			(int) round($this->b + ($other->b - $this->b) * $t),
			$this->a + ($other->a - $this->a) * $t,
		);
	}

	/**
	 * @return float the relative luminance (WCAG 2), 0 for black to 1 for white
	 */
	public function luminance(): float
	{
		$linear = static function (int $channel): float {
			$c = $channel / 255;
			return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
		};
		return 0.2126 * $linear($this->r) + 0.7152 * $linear($this->g) + 0.0722 * $linear($this->b);
	}

	/**
	 * @return self black or white, whichever reads better on this colour
	 */
	public function contrasting(): self
	{
		return $this->luminance() > 0.179 ? new self(0, 0, 0) : new self(255, 255, 255);
	}

	/**
	 * @param string $value the alpha as captured, or '' when absent
	 * @param string $percent '%' when the alpha was a percentage
	 * @return float the alpha, 0 to 1
	 */
	private static function alpha(string $value, string $percent): float
	{
		return $value === '' ? 1.0 : (float) $value / ($percent === '%' ? 100 : 1);
	}
}
