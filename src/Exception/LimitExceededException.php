<?php

/**
 * LimitExceededException class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Exception;

/**
 * LimitExceededException class.
 *
 * Thrown when input or output is larger than the {@see \Belisoful\Charts\Limits}
 * in force allow: too many series or points, a canvas that is too large, a
 * specification that is too deep, an output that grew past its cap.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
class LimitExceededException extends \LengthException implements ChartException
{
	/**
	 * @param string $limit the name of the {@see \Belisoful\Charts\Limits} property that was exceeded
	 * @param float|int $allowed the value of that limit
	 */
	public function __construct(private string $limit, private int|float $allowed)
	{
		parent::__construct("The chart exceeds the '{$limit}' limit of {$allowed}.");
	}

	/**
	 * @return string the name of the limit that was exceeded
	 */
	public function getLimit(): string
	{
		return $this->limit;
	}

	/**
	 * @return float|int the value the limit allowed
	 */
	public function getAllowed(): int|float
	{
		return $this->allowed;
	}
}
