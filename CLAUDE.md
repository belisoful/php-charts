# php-charts

Server-side charts for PHP with no runtime dependencies: eighteen chart types drawn as
script-free SVG (optionally CSS-animated) or, through ext-gd, as PNG/JPEG/WebP/GIF.
Namespace `Belisoful\Charts\` (PSR-4 → `src/`). PHP 8.3 is the floor; CI runs 8.3–8.6.
[prado-charts](https://github.com/belisoful/prado-charts) wraps this library as a PRADO
control and depends on its public API.

## Version

- **Current version: v0.1.0** (initial release, unreleased). Source docblocks carry **no
  `@since` tags**; do not add them.
- Pre-release: backward compatibility is not a constraint. Prefer the better design, and
  update prado-charts in the same change when the public API moves.

## Layout

- `Chart` is the fluent front door: setters return `$this`, `toSvg()`/`toImage()`/
  `toDataUri()`/`render(Canvas)` draw, `toArray()` writes a specification and
  `fromArray()`/`fromJson()` read one through `Spec\SpecReader`.
- `Series` holds points of one kind (`Y`, `XY`, `XYZ`, `OHLC`, `BOX`); `ChartType::dataKind()`
  says which kind a type takes. `Axis`, `Annotation`, `Accuracy`, `Animation`, `Limits` are
  the other value objects.
- `Data\Number` is the only place a value becomes a number; `Data\Table` the only place
  rows, columns and CSV are read.
- `Text\Text` cleans and escapes text; `Style\Color` parses colours.
- `Scale\*` map values to positions and choose ticks. `Plot\*` lay a chart type out and
  draw it on a `Render\Canvas`; `Render\Renderer` draws what every chart shares (title,
  legend) and hands the rest to the plot. `SvgCanvas` and `GdCanvas` are the two canvases.

## Invariants: do not break these

The library's promise is that hostile data, labels and specifications cannot make it emit
anything active, touch a file, run away with memory or time, or fail in an undocumented way.

1. **Text reaches output only through `Text::clean()` (on the way in) and `Text::escape()`
   (on the way out).** Never concatenate input into markup.
2. **Colours are emitted only from a parsed `Color`**, as `#rrggbb` plus a separate opacity.
   Font stacks only through `Theme::fontFamily()`.
3. **`SvgCanvas` has a fixed vocabulary**: `svg`, `title`, `desc`, `style`, `g`, `rect`,
   `line`, `circle`, `polygon`, `path`, `text`, `clipPath`. No `script`, `foreignObject`,
   `a`, `use`, `image`, event attributes, `href`, `style` attributes or external references.
   Adding an element or attribute means adding it to the allowlist in
   `tests/test_tools/ChartAssertions.php` on purpose.
4. **The stylesheet is a constant.** `SvgCanvas::stylesheet()` takes two validated integers
   from `Animation` and nothing else. No input may reach CSS.
5. **Every coordinate goes through `SvgCanvas::n()`**: finite, clamped, fixed decimals,
   locale-independent.
6. **Every count and size is checked against `Limits` while reading**, before memory is
   spent, so an endless iterator stops at the limit. New inputs need a limit.
7. **Numbers come in through `Data\Number`**, which refuses `NAN`, `INF`, magnitudes over
   `maxAbsValue` and strings that are not plain decimals.
8. **A specification is data.** `SpecReader` refuses unknown keys and wrong types. No key
   may ever name a file, class, function, callable or URL. Closures and the GD font file
   exist only in the PHP API.
9. **Everything thrown implements `Exception\ChartException`**, and no message repeats
   input. `Chart::render()` turns a stray `\ArithmeticError` into a `RenderException` as a
   last line of defence; the fuzz tests assert its `getPrevious()` is null, so such a fault
   still fails the suite. Fix the arithmetic; do not rely on the net.
10. **No warnings, notices or deprecations on any supported PHP.** `phpunit.xml` fails on
    all three. Watch float-to-int casts (PHP 8.5 warns when the float is out of range),
    division (PHP 8 throws on zero) and `round()` (results changed in PHP 8.4).

## Accuracy corrections

`Accuracy` holds eight switches, all on by default. A new correction gets a switch, a
default of on, a row in the README table, a warning through `Frame` when it overrides
something the caller asked for, and a test that draws the chart both ways. Corrections
that are not optional (log scale drops non-positive values, time placed by true distance)
warn but have no switch.

## Tests

```bash
composer unittest
```

- `tests/unit/RenderTest.php` has the provider of every chart variant; other tests reuse
  it. A new chart type or option goes into that provider first.
- `tests/unit/AdversarialTest.php` renders every type with injection payloads in every
  text field and extreme numbers in every value, and runs random and mutated
  specifications. `ChartAssertions::assertSafeSvg()` parses each result and checks every
  element, attribute and value pattern against an allowlist.
- Raster tests carry `#[RequiresPhpExtension('gd')]`; the suite must pass without GD.
- CI enforces a line-coverage floor (`tests/test_tools/coverage-gate.php`), PHPStan level 6
  and php-cs-fixer on `src`, `tests` and `examples`.

Run the suite on every PHP you have before finishing a change; behaviour differs between
8.3 and 8.6 in ways that only show up as warnings.

## Style

Tabs. `@PSR12` plus the extras in `.php-cs-fixer.dist.php`. Every file opens with the
header docblock (`@author`, `@link`, `@license`); every public method has a docblock that
says what it does in plain words and names what it throws.
