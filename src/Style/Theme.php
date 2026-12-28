<?php

/**
 * Theme class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Style;

use Belisoful\Charts\Exception\InvalidDataException;

/**
 * Theme class.
 *
 * The colours and type a chart is drawn in, apart from its data. A theme is
 * immutable; the `with…` methods copy it with one thing changed.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Theme
{
	/** The themes {@see named()} knows. */
	public const array NAMES = ['light', 'dark', 'print'];

	/** The font stack used when none is set. */
	public const string DEFAULT_FONT = 'Helvetica, Arial, sans-serif';

	/**
	 * @param Color $background the colour behind the whole chart; a clear colour draws no background
	 * @param Color $text the colour of titles and labels
	 * @param Color $muted the colour of secondary text: subtitles, tick labels
	 * @param Color $axis the colour of axis lines and ticks
	 * @param Color $grid the colour of grid lines
	 * @param Palette $palette the colours of series and slices
	 * @param string $fontFamily the font stack, as {@see fontFamily()} returns it
	 * @param float $fontSize the size of labels; titles scale from it
	 */
	public function __construct(
		public readonly Color $background,
		public readonly Color $text,
		public readonly Color $muted,
		public readonly Color $axis,
		public readonly Color $grid,
		public readonly Palette $palette,
		public readonly string $fontFamily = self::DEFAULT_FONT,
		public readonly float $fontSize = 12.0,
	) {
	}

	/**
	 * @return self dark text on white
	 */
	public static function light(): self
	{
		return new self(Color::fromInt(0xFFFFFF), Color::fromInt(0x1F2328), Color::fromInt(0x59636E), Color::fromInt(0x8C959F), Color::fromInt(0xE3E6EA), Palette::okabeIto());
	}

	/**
	 * @return self light text on near-black
	 */
	public static function dark(): self
	{
		return new self(Color::fromInt(0x15181C), Color::fromInt(0xE6EDF3), Color::fromInt(0x9DA7B3), Color::fromInt(0x6E7781), Color::fromInt(0x2B3138), Palette::okabeIto());
	}

	/**
	 * @return self black on a clear background with grey series, for paper
	 */
	public static function print(): self
	{
		return new self(new Color(0, 0, 0, 0.0), Color::fromInt(0x000000), Color::fromInt(0x333333), Color::fromInt(0x000000), Color::fromInt(0xCCCCCC), Palette::named('grayscale'));
	}

	/**
	 * @param string $name one of {@see NAMES}
	 * @throws InvalidDataException if the name is not a known theme
	 * @return self the theme
	 */
	public static function named(string $name): self
	{
		return match ($name) {
			'light' => self::light(),
			'dark' => self::dark(),
			'print' => self::print(),
			default => throw new InvalidDataException('Unknown theme name.'),
		};
	}

	/**
	 * @param Palette $palette the colours of series and slices
	 * @return self this theme with that palette
	 */
	public function withPalette(Palette $palette): self
	{
		return $this->copy(['palette' => $palette]);
	}

	/**
	 * @param Color $background the colour behind the chart
	 * @return self this theme with that background
	 */
	public function withBackground(Color $background): self
	{
		return $this->copy(['background' => $background]);
	}

	/**
	 * @param string $family a font stack; see {@see fontFamily()}
	 * @throws InvalidDataException if the stack is not acceptable
	 * @return self this theme with that font stack
	 */
	public function withFontFamily(string $family): self
	{
		return $this->copy(['fontFamily' => self::fontFamily($family)]);
	}

	/**
	 * @param float $size the size of labels, from 6 to 48
	 * @throws InvalidDataException if the size is out of range
	 * @return self this theme with that label size
	 */
	public function withFontSize(float $size): self
	{
		if (!is_finite($size) || $size < 6 || $size > 48) {
			throw new InvalidDataException('A font size must be from 6 to 48.');
		}
		return $this->copy(['fontSize' => $size]);
	}

	/**
	 * Checks and normalises a font stack.
	 *
	 * A stack is one to six family names separated by commas. A name is
	 * letters, digits, spaces, hyphens and underscores, which covers every real
	 * family and generic name while leaving no room for a quote, a semicolon or
	 * a `url(`.
	 *
	 * @param string $family the font stack
	 * @throws InvalidDataException if the stack is not acceptable
	 * @return string the stack with single spaces after its commas
	 */
	public static function fontFamily(string $family): string
	{
		if (strlen($family) > 300) {
			throw new InvalidDataException('A font family is not acceptable.');
		}
		$names = array_map(static fn (string $name): string => trim($name, " \t\"'"), explode(',', $family));
		if (count($names) > 6) {
			throw new InvalidDataException('A font family is not acceptable.');
		}
		foreach ($names as $name) {
			if (preg_match('/^[A-Za-z0-9][A-Za-z0-9 _-]{0,47}$/D', $name) !== 1) {
				throw new InvalidDataException('A font family is not acceptable.');
			}
		}
		return implode(', ', $names);
	}

	/**
	 * @param array<string, mixed> $changes the properties to replace
	 * @return self the changed theme
	 */
	private function copy(array $changes): self
	{
		return new self(...array_merge(get_object_vars($this), $changes));
	}
}
