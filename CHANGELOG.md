# Changelog

## 0.1.0 (unreleased)

Initial release.

- Eighteen chart types: line, area, bar, scatter, bubble, pie, donut, radar, polar area,
  candlestick, OHLC, box plot, histogram, waterfall, heatmap, gauge, funnel and treemap;
  sparklines; combinations of bars, lines, areas and points on one or two value axes;
  stacking and stacking to 100 %; horizontal layout; smooth and stepped lines.
- Linear, logarithmic, time and category axes with number and time formats; annotations;
  light, dark and print themes; colour-blind-safe palettes and perceptual colour ramps.
- SVG output from a fixed, script-free vocabulary, optionally animated with CSS that
  honours reduced-motion preferences. The same chart is the same document on every
  supported PHP.
- PNG, JPEG, WebP, GIF and AVIF output through a `Rasterizer`: the GD extension or
  ImageMagick (ext-imagick), whichever the process has; an SVG converter program the
  application names (`CommandRasterizer`); or an application's own. `Rasterizers` holds
  the order of preference. Text is drawn in a font file the application passes or in a
  sans-serif font the system installed.
- Accuracy corrections, on by default and individually switchable: zero baseline for bars
  and areas, area-proportional bubbles, lines broken at gaps, monotone smoothing,
  percentages that total 100, grouping of small slices, distinct marker shapes and
  translucent overlapping marks. `Chart::getWarnings()` reports what a chart left out.
- Data sources: arrays, any iterable of rows, columns, CSV, wide and long ("pivot")
  layouts, and points.
- A strict reader for chart specifications as arrays or JSON, and `Chart::toArray()` to
  write them.
- `Limits` on every dimension of input and output, with `Limits::strict()` for untrusted
  input.
- Examples in `examples/charts`, with their pictures in `docs/examples`; the README is
  written from them and the tests keep the three in step.
- Supports PHP 8.3, 8.4, 8.5 and 8.6.
