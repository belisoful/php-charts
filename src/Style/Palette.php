<?php

/**
 * Palette class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Style;

use Belisoful\Charts\Exception\InvalidDataException;

/**
 * Palette class.
 *
 * The colours series and slices take in turn. The default, {@see okabeIto()},
 * is the Okabe–Ito set, chosen so its colours stay distinguishable under the
 * common forms of colour-vision deficiency; a palette of similar reds and
 * greens is one of the oldest ways a chart fails part of its audience.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Palette
{
	/** The most colours a palette may hold. */
	public const int MAX_COLORS = 64;

	/** The palettes {@see named()} knows. */
	public const array NAMES = ['okabe-ito', 'tableau', 'pastel', 'vivid', 'grayscale'];

	/** @var list<Color> the colours, in order */
	private array $colors;

	/**
	 * @param array<array-key, mixed> $colors the colours, each a {@see Color} or text {@see Color::parse()} accepts
	 * @throws InvalidDataException if there are no colours, too many, or one does not parse
	 */
	public function __construct(array $colors)
	{
		if ($colors === [] || count($colors) > self::MAX_COLORS) {
			throw new InvalidDataException('A palette holds from 1 to ' . self::MAX_COLORS . ' colours.');
		}
		$this->colors = [];
		foreach ($colors as $color) {
			if (is_string($color)) {
				$color = Color::parse($color);
			} elseif (!$color instanceof Color) {
				throw new InvalidDataException('A palette colour must be a Color or a colour string.');
			}
			$this->colors[] = $color;
		}
	}

	/**
	 * @param string $name one of {@see NAMES}
	 * @throws InvalidDataException if the name is not a known palette
	 * @return self the palette
	 */
	public static function named(string $name): self
	{
		return match ($name) {
			'okabe-ito' => self::okabeIto(),
			'tableau' => self::fromInts([0x4E79A7, 0xF28E2B, 0xE15759, 0x76B7B2, 0x59A14F, 0xEDC948, 0xB07AA1, 0xFF9DA7, 0x9C755F, 0xBAB0AC]),
			'pastel' => self::fromInts([0xA1C9F4, 0xFFB482, 0x8DE5A1, 0xFF9F9B, 0xD0BBFF, 0xDEBB9B, 0xFAB0E4, 0xCFCFCF, 0xFFFEA3, 0xB9F2F0]),
			'vivid' => self::fromInts([0x0077BB, 0xEE7733, 0x009988, 0xCC3311, 0x33BBEE, 0xEE3377, 0xBBBBBB]),
			'grayscale' => self::fromInts([0x252525, 0x636363, 0x969696, 0xBDBDBD, 0xD9D9D9]),
			default => throw new InvalidDataException('Unknown palette name.'),
		};
	}

	/**
	 * @return self the Okabe–Ito colour-blind-safe palette
	 */
	public static function okabeIto(): self
	{
		return self::fromInts([0x0072B2, 0xE69F00, 0x009E73, 0xCC79A7, 0x56B4E9, 0xD55E00, 0xF0E442, 0x999999]);
	}

	/**
	 * @param int $index the position of a series or slice, from 0; the palette repeats past its end
	 * @return Color the colour for that position
	 */
	public function color(int $index): Color
	{
		return $this->colors[abs($index) % count($this->colors)];
	}

	/**
	 * @return list<Color> the colours, in order
	 */
	public function colors(): array
	{
		return $this->colors;
	}

	/**
	 * @param list<int> $values colours as 0xRRGGBB
	 * @return self the palette
	 */
	private static function fromInts(array $values): self
	{
		return new self(array_map(Color::fromInt(...), $values));
	}
}
