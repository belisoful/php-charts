<?php

/**
 * Table class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Data;

use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\Limits;
use Belisoful\Charts\Series;
use Belisoful\Charts\Text\Text;

/**
 * Table class.
 *
 * A data source: rows of named fields, from wherever an application keeps
 * them. A table is read from an array or any iterable of rows (a database
 * result, a generator), from a set of columns, or from CSV text, and turns its
 * fields into the categories and {@see Series} of a chart.
 *
 * Reading stops, with an exception, at the row that passes the limits, so an
 * endless or enormous source costs no more than the limit allows.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class Table
{
	/** The most fields one row may hold. */
	public const int MAX_FIELDS = 512;

	/**
	 * @param list<array<array-key, mixed>|\ArrayAccess<array-key, mixed>> $rows the rows
	 * @param Limits $limits the limits in force
	 */
	private function __construct(private array $rows, private Limits $limits)
	{
	}

	/**
	 * Reads a table from rows.
	 * @param iterable<mixed> $rows the rows, each an array, an {@see \ArrayAccess} or an object whose public properties are its fields
	 * @param null|Limits $limits the limits to respect; null uses the defaults
	 * @throws InvalidDataException if a row is none of those
	 * @throws LimitExceededException if there are more rows than `maxPointsPerSeries`
	 * @return self the table
	 */
	public static function fromRows(iterable $rows, ?Limits $limits = null): self
	{
		$limits ??= new Limits();
		$kept = [];
		foreach ($rows as $row) {
			if (count($kept) >= $limits->maxPointsPerSeries) {
				throw new LimitExceededException('maxPointsPerSeries', $limits->maxPointsPerSeries);
			}
			if (is_object($row) && !$row instanceof \ArrayAccess) {
				$row = $row instanceof \Traversable ? iterator_to_array(new \LimitIterator(new \IteratorIterator($row), 0, self::MAX_FIELDS + 1)) : get_object_vars($row);
			}
			if (is_array($row) && count($row) > self::MAX_FIELDS) {
				throw new InvalidDataException('A row holds at most ' . self::MAX_FIELDS . ' fields.');
			}
			if (!is_array($row) && !$row instanceof \ArrayAccess) {
				throw new InvalidDataException('A row must be an array or an object.');
			}
			$kept[] = $row;
		}
		return new self($kept, $limits);
	}

	/**
	 * Reads a table from columns.
	 * @param array<array-key, iterable<mixed>> $columns the columns by field name; a short column is padded with gaps
	 * @param null|Limits $limits the limits to respect; null uses the defaults
	 * @throws InvalidDataException if there are too many columns
	 * @throws LimitExceededException if a column is longer than `maxPointsPerSeries`
	 * @return self the table
	 */
	public static function fromColumns(array $columns, ?Limits $limits = null): self
	{
		$limits ??= new Limits();
		if (count($columns) > self::MAX_FIELDS) {
			throw new InvalidDataException('A table holds at most ' . self::MAX_FIELDS . ' fields.');
		}
		$rows = [];
		$fields = array_keys($columns);
		foreach ($columns as $field => $column) {
			$index = 0;
			foreach ($column as $value) {
				if ($index >= $limits->maxPointsPerSeries) {
					throw new LimitExceededException('maxPointsPerSeries', $limits->maxPointsPerSeries);
				}
				$rows[$index] ??= array_fill_keys($fields, null);
				$rows[$index++][$field] = $value;
			}
		}
		return new self(array_values($rows), $limits);
	}

	/**
	 * Reads a table from CSV text.
	 * @param string $csv the CSV document, in UTF-8
	 * @param bool $header whether the first row names the fields; without one, fields are numbered from 0
	 * @param string $delimiter the field delimiter: a comma, a semicolon, a tab or a vertical bar
	 * @param null|Limits $limits the limits to respect; null uses the defaults
	 * @throws InvalidDataException if the delimiter is not one of those, or a row is too wide
	 * @throws LimitExceededException if the text is longer than `maxSpecBytes` or has more rows than `maxPointsPerSeries`
	 * @return self the table
	 */
	public static function fromCsv(string $csv, bool $header = true, string $delimiter = ',', ?Limits $limits = null): self
	{
		$limits ??= new Limits();
		$limits->check('maxSpecBytes', strlen($csv));
		if (!in_array($delimiter, [',', ';', "\t", '|'], true)) {
			throw new InvalidDataException('A CSV delimiter is a comma, a semicolon, a tab or a vertical bar.');
		}
		if (str_starts_with($csv, "\xEF\xBB\xBF")) {
			$csv = substr($csv, 3);
		}
		$stream = fopen('php://memory', 'w+b');
		if ($stream === false) {
			throw new InvalidDataException('The CSV text could not be read.');
		}
		try {
			fwrite($stream, $csv);
			rewind($stream);
			$fields = null;
			$rows = [];
			while (($record = fgetcsv($stream, null, $delimiter, '"', '')) !== false) {
				if ($record === [null]) {
					continue;
				}
				if (count($record) > self::MAX_FIELDS) {
					throw new InvalidDataException('A row holds at most ' . self::MAX_FIELDS . ' fields.');
				}
				if ($header && $fields === null) {
					$fields = array_map(static fn (?string $name): string => Text::clean((string) $name), $record);
					continue;
				}
				if (count($rows) >= $limits->maxPointsPerSeries) {
					throw new LimitExceededException('maxPointsPerSeries', $limits->maxPointsPerSeries);
				}
				$row = [];
				foreach ($record as $index => $value) {
					$row[$fields[$index] ?? $index] = $value;
				}
				$rows[] = $row;
			}
		} finally {
			fclose($stream);
		}
		return new self($rows, $limits);
	}

	/**
	 * @return int the number of rows
	 */
	public function count(): int
	{
		return count($this->rows);
	}

	/**
	 * @param int|string $field a field name
	 * @return list<mixed> the field's value in each row; null where a row lacks it
	 */
	public function column(int|string $field): array
	{
		$column = [];
		foreach ($this->rows as $row) {
			$column[] = self::value($row, $field);
		}
		return $column;
	}

	/**
	 * Reads a field as category labels.
	 * @param int|string $field a field name
	 * @throws InvalidDataException if a value cannot be written as text
	 * @return list<string> the cleaned label of each row
	 */
	public function labels(int|string $field): array
	{
		return array_map(fn (mixed $value): string => self::label($value, $this->limits), $this->column($field));
	}

	/**
	 * Reads a field as a series with one value per row.
	 * @param string $name the name of the series
	 * @param int|string $field the field holding the values
	 * @return Series the series
	 */
	public function series(string $name, int|string $field): Series
	{
		return Series::of($name, $this->column($field), $this->limits);
	}

	/**
	 * Reads fields as a series of points.
	 * @param string $name the name of the series
	 * @param int|string $x the field holding x
	 * @param int|string $y the field holding y
	 * @param null|int|string $size the field holding a bubble's size, or null for plain points
	 * @return Series the series
	 */
	public function points(string $name, int|string $x, int|string $y, int|string|null $size = null): Series
	{
		$points = [];
		foreach ($this->rows as $row) {
			$points[] = $size === null ? [self::value($row, $x), self::value($row, $y)] : [self::value($row, $x), self::value($row, $y), self::value($row, $size)];
		}
		return $size === null ? Series::xy($name, $points, $this->limits) : Series::bubble($name, $points, $this->limits);
	}

	/**
	 * Turns "long" rows, one per observation, into categories and series.
	 *
	 * Categories and series appear in the order they are first seen. Where
	 * several rows fall on the same category of the same series their values
	 * are added, and a category a series never mentions is a gap.
	 *
	 * @param int|string $category the field naming each row's category
	 * @param int|string $series the field naming each row's series
	 * @param int|string $value the field holding each row's value
	 * @throws LimitExceededException if there are more categories or series than the limits allow
	 * @return array{categories: list<string>, series: list<Series>} the categories and the series
	 */
	public function pivot(int|string $category, int|string $series, int|string $value): array
	{
		$categories = [];
		$cells = [];
		foreach ($this->rows as $row) {
			$number = Number::orNull(self::value($row, $value), $this->limits);
			$label = self::label(self::value($row, $category), $this->limits);
			$name = self::label(self::value($row, $series), $this->limits);
			if (!isset($categories[$label])) {
				$this->limits->check('maxCategories', count($categories) + 1);
				$categories[$label] = count($categories);
			}
			if (!isset($cells[$name])) {
				$this->limits->check('maxSeries', count($cells) + 1);
				$cells[$name] = [];
			}
			if ($number !== null) {
				$cells[$name][$categories[$label]] = ($cells[$name][$categories[$label]] ?? 0.0) + $number;
			}
		}
		$this->limits->check('maxTotalPoints', count($categories) * count($cells));
		$built = [];
		foreach ($cells as $name => $values) {
			$filled = [];
			for ($i = 0, $n = count($categories); $i < $n; $i++) {
				$filled[] = $values[$i] ?? null;
			}
			$built[] = Series::of((string) $name, $filled, $this->limits);
		}
		return ['categories' => array_map(strval(...), array_keys($categories)), 'series' => $built];
	}

	/**
	 * @param array<array-key, mixed>|\ArrayAccess<array-key, mixed> $row a row
	 * @param int|string $field a field name
	 * @return mixed the field's value, or null when the row lacks it
	 */
	private static function value(array|\ArrayAccess $row, int|string $field): mixed
	{
		if (is_array($row)) {
			return $row[$field] ?? null;
		}
		return $row[$field] ?? null;
	}

	/**
	 * @param mixed $value a field value
	 * @param Limits $limits the limits in force
	 * @throws InvalidDataException if the value cannot be written as text
	 * @return string the value as a cleaned label
	 */
	private static function label(mixed $value, Limits $limits): string
	{
		if ($value instanceof \DateTimeInterface) {
			return $value->format('Y-m-d');
		}
		if ($value === null || is_scalar($value) || $value instanceof \Stringable) {
			return Text::clean(is_bool($value) ? ($value ? 'true' : 'false') : (string) $value, $limits);
		}
		throw new InvalidDataException('A label must be text or a number.');
	}
}
