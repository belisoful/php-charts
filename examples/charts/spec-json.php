<?php

/**
 * A chart described in JSON
 *
 * A saved dashboard or a request body. The reader refuses anything it does not
 * know, and nothing in a description can name a file, a class, a function or
 * an address.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

use Belisoful\Charts\Chart;
use Belisoful\Charts\Limits;

$json = <<<JSON
	{
		"type": "bar",
		"title": "Revenue and margin",
		"categories": ["Jan", "Feb", "Mar", "Apr"],
		"series": [
			{"name": "Revenue", "data": [12000, 15000, 9000, 22000]},
			{"name": "Margin", "data": [3100, 4200, 1800, 6400], "type": "line", "color": "#d55e00"}
		],
		"yAxis": {"format": {"prefix": "$", "compact": true}},
		"options": {"showValues": true}
	}
	JSON;

return Chart::fromJson($json, Limits::strict());
