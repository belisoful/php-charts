<?php

/**
 * ChartException interface file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Exception;

/**
 * ChartException interface.
 *
 * Marks every exception this library throws on purpose, so a caller that renders
 * a chart from input it does not trust can catch the one type and know that
 * anything else is a defect.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
interface ChartException extends \Throwable
{
}
