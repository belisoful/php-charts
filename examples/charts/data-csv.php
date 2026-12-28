<?php

/**
 * CSV
 *
 * CSV text is read into a table first, with the same limits as any other data.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\ChartType;
use Belisoful\Charts\Data\Table;

$csv = <<<CSV
	quarter,hardware,software,services
	Q1,210,340,120
	Q2,190,380,150
	Q3,240,410,170
	Q4,300,450,210
	CSV;

return Chart::of(ChartType::Area)
	->setTitle('Revenue by line of business')
	->bind(Table::fromCsv($csv), 'quarter', ['Hardware' => 'hardware', 'Software' => 'software', 'Services' => 'services']);
