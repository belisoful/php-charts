<?php

/**
 * InvalidDataException class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Exception;

/**
 * InvalidDataException class.
 *
 * Thrown when a value, option or chart specification is not what the library
 * accepts: a wrong type, an unknown key, a number that is not finite, a colour
 * that does not parse. The message names what was wrong and never repeats the
 * offending value, so it is safe to show to whoever sent the input.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
class InvalidDataException extends \InvalidArgumentException implements ChartException
{
}
