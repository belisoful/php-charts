<?php

/**
 * RenderException class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Exception;

/**
 * RenderException class.
 *
 * Thrown when a chart cannot be drawn for a reason that is not the data: the
 * extension a raster format needs is not loaded, or the graphics library
 * refused an image.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
class RenderException extends \RuntimeException implements ChartException
{
}
