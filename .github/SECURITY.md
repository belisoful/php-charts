# Security policy

php-charts is meant to be handed data, labels and whole chart descriptions written by
strangers. Input that makes it emit something that can run or load, read or write a file,
hang, exhaust memory, or throw an error of a type the documentation does not promise is a
security bug, not an edge case.

## Reporting a vulnerability

Please report privately rather than in a public issue:

**<https://github.com/belisoful/php-charts/security/advisories/new>**

That opens a private advisory only the maintainer can see. If you cannot use it, write to the
author instead: Brad Anderson <belisoful@icloud.com>.

A useful report says:

- the version or commit you tested, your PHP version and `memory_limit`;
- what happened: markup in the output that was not escaped, an element or attribute outside
  the vocabulary the README lists, a hang, memory exhaustion, a PHP warning, or an exception
  that does not implement `ChartException`;
- the chart specification or the script that shows it. Small is better.

[prado-charts](https://github.com/belisoful/prado-charts) wraps this library. A flaw in what
the charts contain belongs here; a flaw in how the PRADO control binds or writes them
belongs there. If you are not sure, report it here.

## What to expect

This is a one-maintainer project. Reports are acknowledged as they are read and credited in
the changelog unless you would rather not be named. Please give a fix the chance to ship
before publishing details.

## Supported versions

The library is pre-1.0. Fixes land in the next release; earlier releases are not patched.

## What the library defends, and what it leaves to you

Defended, and tested as such:

- **The output.** SVG is assembled from a fixed set of elements and attributes; every string
  is cleaned and escaped, every colour and number parsed and re-written. No input reaches a
  script, a handler, a link, a stylesheet or a file path.
- **Resources.** `Limits` bounds the canvas, the raster buffer, the number of series, points,
  categories, annotations and ticks, the length of text, the size and depth of a
  specification, and the size of the output. Use `Limits::strict()` for anything that comes
  from a request; `Chart::fromJson()` and `Chart::fromArray()` use it unless told otherwise.
- **Specifications.** Unknown keys and wrong types are refused. Nothing in a specification
  names a file, a class, a function or a URL.
- **Errors.** Every exception implements `ChartException`, and no message repeats the input.

Left to the application:

- **Where the chart is served.** Send `ImageFormat::headers()` with a chart served on its own.
  An SVG pasted inline into a page inherits that page's content security policy.
- **How many charts are drawn.** One chart is bounded; a thousand requests are not. Rate-limit
  and cache as you would any endpoint that does work.
- **The font file** given to raster output, and any **formatter closure** given to an axis:
  both are application code and are trusted.
- **PHP's own limits.** `memory_limit` and `max_execution_time` remain the backstop.
