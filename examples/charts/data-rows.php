<?php

/**
 * Rows
 *
 * Rows from a query, a generator or anything else that can be looped over:
 * name the column of labels and the column of each series.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;

// What $pdo->query('SELECT month, units, returns FROM sales') would give.
$rows = [
	['month' => 'Jan', 'units' => 120, 'returns' => 8],
	['month' => 'Feb', 'units' => 150, 'returns' => 11],
	['month' => 'Mar', 'units' => 90, 'returns' => 14],
	['month' => 'Apr', 'units' => 220, 'returns' => 9],
];

return Chart::of(ChartType::Bar)
	->setTitle('Sales')
	->bind($rows, 'month', ['Units' => 'units', 'Returns' => 'returns']);
