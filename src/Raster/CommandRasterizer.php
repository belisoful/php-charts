<?php

/**
 * CommandRasterizer class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/belisoful/php-charts
 * @license https://github.com/belisoful/php-charts/blob/master/LICENSE
 */

namespace Belisoful\Charts\Raster;

use Belisoful\Charts\Exception\InvalidDataException;
use Belisoful\Charts\Exception\LimitExceededException;
use Belisoful\Charts\Exception\RenderException;
use Belisoful\Charts\ImageFormat;

/**
 * CommandRasterizer class.
 *
 * Draws charts by handing their SVG to a converter program the application
 * names, such as `rsvg-convert`: the document goes to the program's standard
 * input and the image is read from its standard output.
 *
 * Starting a program is something an application decides, so this rasterizer
 * is never chosen on its own: pass it to
 * {@see \Belisoful\Charts\Chart::toImage()} or to {@see Rasterizers::prefer()}.
 * It is built to be safe to decide on:
 *
 * - The program is an absolute path, started directly and never through a
 *   shell; nothing is looked up along `PATH`.
 * - Its arguments are fixed when the rasterizer is made. The only parts that
 *   vary are the placeholders `{format}`, `{width}` and `{height}`, which
 *   become the format's own name and two whole numbers. No text of a chart is
 *   ever an argument.
 * - It is given an environment of its own, empty unless the application fills
 *   it, and no file: the SVG it reads is the library's own, with the same
 *   fixed vocabulary as any chart's and no reference to anything outside it.
 * - It is stopped when it runs past its time limit, and what it writes is read
 *   only up to {@see \Belisoful\Charts\Limits::$maxOutputBytes}.
 *
 * Fonts are the converter's business: it sets text in what it finds for the
 * chart's font family, and a font file passed to the chart is not used.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 */
final class CommandRasterizer implements Rasterizer
{
	/** @var list<string> the directories {@see rsvgConvert()} looks in; a constant, never the process's `PATH` */
	private const array PROGRAM_DIRECTORIES = ['/usr/bin', '/usr/local/bin', '/opt/homebrew/bin', '/opt/local/bin'];

	/** @var list<string> the program and its arguments */
	private array $command;

	/** @var list<ImageFormat> the formats the command writes */
	private array $formats;

	/** @var array<string, string> the environment the program is given */
	private array $environment = [];

	/**
	 * @param string $name a short lower-case name for the rasterizer: a letter, then letters, digits, `-` or `_`
	 * @param array<mixed> $command the absolute path of the program, then its arguments, each a string; `{format}`, `{width}` and `{height}` in an argument become the format's name and the image's size in pixels
	 * @param array<mixed> $formats the raster formats the command can write, each an {@see ImageFormat}
	 * @param float $timeout how many seconds the program may run, from 0.1 to 300
	 * @param array<mixed> $environment the environment variables the program is given, as names and string values; it inherits none
	 * @throws InvalidDataException if the name, the command, the formats, the timeout or the environment is not acceptable
	 */
	public function __construct(
		private readonly string $name,
		array $command,
		array $formats = [ImageFormat::Png],
		private readonly float $timeout = 10.0,
		array $environment = [],
	) {
		if (preg_match('/^[a-z][a-z0-9_-]{0,31}$/D', $name) !== 1) {
			throw new InvalidDataException('A rasterizer name is a lower-case letter followed by letters, digits, "-" or "_".');
		}
		if ($command === [] || count($command) > 64) {
			throw new InvalidDataException('A command is a program and up to 63 arguments.');
		}
		foreach ($command as $part) {
			if (!is_string($part) || $part === '' || strlen($part) > 4096 || str_contains($part, "\0")) {
				throw new InvalidDataException('Each part of a command is a non-empty string.');
			}
		}
		$command = array_values($command);
		if (preg_match('~^(/|[A-Za-z]:[\\\\/])~', $command[0]) !== 1) {
			throw new InvalidDataException('The program of a command is an absolute path.');
		}
		foreach ($formats as $format) {
			if (!$format instanceof ImageFormat || $format === ImageFormat::Svg) {
				throw new InvalidDataException('A command writes raster formats.');
			}
		}
		if (!is_finite($timeout) || $timeout < 0.1 || $timeout > 300) {
			throw new InvalidDataException('A timeout is from 0.1 to 300 seconds.');
		}
		foreach ($environment as $key => $value) {
			if (!is_string($key) || preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/D', $key) !== 1 || !is_string($value) || strlen($value) > 4096 || str_contains($value, "\0")) {
				throw new InvalidDataException('An environment variable has a plain name and a string value.');
			}
			$this->environment[$key] = $value;
		}
		$this->command = $command;
		$this->formats = array_values($formats);
	}

	/**
	 * Makes a rasterizer that converts with librsvg's `rsvg-convert`, which
	 * writes PNG.
	 * @param null|string $program the absolute path of `rsvg-convert`; null looks for it in `/usr/bin`, `/usr/local/bin`, `/opt/homebrew/bin` and `/opt/local/bin`
	 * @param float $timeout how many seconds the program may run
	 * @throws InvalidDataException if the path or the timeout is not acceptable
	 * @return self the rasterizer, which {@see isAvailable()} says is usable or not
	 */
	public static function rsvgConvert(?string $program = null, float $timeout = 10.0): self
	{
		if ($program === null) {
			$program = self::PROGRAM_DIRECTORIES[0] . '/rsvg-convert';
			if ((string) ini_get('open_basedir') === '') {
				foreach (self::PROGRAM_DIRECTORIES as $directory) {
					if (is_file($directory . '/rsvg-convert')) {
						$program = $directory . '/rsvg-convert';
						break;
					}
				}
			}
		}
		return new self('rsvg-convert', [$program, '--format={format}', '--width={width}', '--height={height}'], [ImageFormat::Png], $timeout);
	}

	/**
	 * {@inheritDoc}
	 */
	public function name(): string
	{
		return $this->name;
	}

	/**
	 * {@inheritDoc}
	 */
	public function isAvailable(): bool
	{
		return function_exists('proc_open') && (string) ini_get('open_basedir') === '' && is_file($this->command[0]) && is_executable($this->command[0]);
	}

	/**
	 * {@inheritDoc}
	 */
	public function supports(ImageFormat $format): bool
	{
		return in_array($format, $this->formats, true) && $this->isAvailable();
	}

	/**
	 * {@inheritDoc}
	 * @throws RenderException if the program cannot be started, fails, runs out of time or writes nothing
	 * @throws LimitExceededException if the program writes more than the limits allow
	 */
	public function rasterize(RasterJob $job): string
	{
		if (!$this->supports($job->format)) {
			throw new RenderException('The converter cannot write the ' . $job->format->value . ' format here.');
		}
		$svg = $job->svg();
		$command = str_replace(
			['{format}', '{width}', '{height}'],
			[$job->format->value, (string) $job->pixelWidth(), (string) $job->pixelHeight()],
			$this->command,
		);
		$process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $this->environment, ['bypass_shell' => true]);
		if (!is_resource($process)) {
			throw new RenderException('The converter could not be started.');
		}
		$deadline = microtime(true) + $this->timeout;
		$output = null;
		$exit = null;
		try {
			$output = $this->exchange($pipes, $svg, $job->limits->maxOutputBytes, $deadline);
			// The program has closed its output; it has what is left of its time to end.
			while ($output !== null) {
				$status = proc_get_status($process);
				if (!$status['running']) {
					$exit = $status['exitcode'];
					break;
				}
				if (microtime(true) >= $deadline) {
					break;
				}
				usleep(1000);
			}
		} finally {
			foreach ($pipes as $pipe) {
				if (is_resource($pipe)) {
					fclose($pipe);
				}
			}
			if ($exit === null) {
				proc_terminate($process, 9);
			}
			proc_close($process);
		}
		if ($output === null || $exit === null) {
			throw new RenderException('The converter did not finish in time.');
		}
		if ($exit !== 0 || $output === '') {
			throw new RenderException('The converter failed.');
		}
		return $output;
	}

	/**
	 * Writes the document to the program and reads its answer, without ever
	 * waiting on a pipe the program is not ready for.
	 * @param array<int, resource> $pipes the program's standard input, output and error
	 * @param string $input what to write to its standard input
	 * @param int $most the most bytes of output to accept
	 * @param float $deadline the time, as microtime() tells it, by which the program must be done
	 * @throws LimitExceededException if the program writes more than that
	 * @return null|string what the program wrote to its standard output, or null if it ran out of time
	 */
	private function exchange(array &$pipes, string $input, int $most, float $deadline): ?string
	{
		foreach ($pipes as $pipe) {
			stream_set_blocking($pipe, false);
		}
		$output = '';
		$written = 0;
		$open = [1 => true, 2 => true];
		while ($open !== []) {
			$left = $deadline - microtime(true);
			if ($left <= 0) {
				return null;
			}
			$read = [];
			foreach (array_keys($open) as $index) {
				$read[$index] = $pipes[$index];
			}
			$write = is_resource($pipes[0]) ? [$pipes[0]] : [];
			$except = null;
			$seconds = (int) floor($left);
			if (stream_select($read, $write, $except, $seconds, (int) (($left - $seconds) * 1_000_000)) === false) {
				return null;
			}
			if ($write !== []) {
				$sent = fwrite($pipes[0], substr($input, $written, 65536));
				$written += (int) $sent;
				if ($sent === false || $written >= strlen($input)) {
					fclose($pipes[0]);
				}
			}
			foreach ($read as $index => $pipe) {
				$chunk = fread($pipe, 65536);
				if ($index === 1 && is_string($chunk)) {
					$output .= $chunk;
					if (strlen($output) > $most) {
						throw new LimitExceededException('maxOutputBytes', $most);
					}
				}
				if ($chunk === false || feof($pipe)) {
					unset($open[$index]);
				}
			}
		}
		return $output;
	}
}
