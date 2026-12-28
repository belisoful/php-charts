<?php

/**
 * ChartType enum file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts;

/**
 * ChartType enum.
 *
 * The kinds of chart. The value is the name a specification uses.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
enum ChartType: string
{
	case Line = 'line';
	case Area = 'area';
	case Bar = 'bar';
	case Scatter = 'scatter';
	case Bubble = 'bubble';
	case Pie = 'pie';
	case Donut = 'donut';
	case Radar = 'radar';
	case PolarArea = 'polar-area';
	case Candlestick = 'candlestick';
	case Ohlc = 'ohlc';
	case BoxPlot = 'boxplot';
	case Histogram = 'histogram';
	case Waterfall = 'waterfall';
	case Heatmap = 'heatmap';
	case Gauge = 'gauge';
	case Funnel = 'funnel';
	case Treemap = 'treemap';

	/**
	 * @return bool whether the chart is drawn on a pair of axes
	 */
	public function isCartesian(): bool
	{
		return in_array($this, [self::Line, self::Area, self::Bar, self::Scatter, self::Bubble, self::Candlestick, self::Ohlc, self::BoxPlot, self::Histogram, self::Waterfall], true);
	}

	/**
	 * @return bool whether one series of a chart may be drawn as this type while the others differ
	 */
	public function isMixable(): bool
	{
		return in_array($this, [self::Line, self::Area, self::Bar, self::Scatter], true);
	}

	/**
	 * @return string the {@see Series} data kind a series of this type holds
	 */
	public function dataKind(): string
	{
		return match ($this) {
			self::Scatter => Series::XY,
			self::Bubble => Series::XYZ,
			self::Candlestick, self::Ohlc => Series::OHLC,
			self::BoxPlot => Series::BOX,
			default => Series::Y,
		};
	}
}
