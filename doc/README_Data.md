# Data

`Subway\core\tools\Data` provides static helpers for formatting PHP values as HTML and for optionally including call-location information in debug output.

**Namespace:** `Subway\core\tools`  
**Package:** `Subway`  
**Version:** `0.1.3`  
**License:** CC BY-SA 4.0

## Import

```php
use Subway\core\tools\Data;
```

## Properties

### `public static bool $useVarDump`

Controls whether `display()` and `displayDev()` use `var_dump()` instead of `print_r()`. The default is `false`.

```php
Data::$useVarDump = true;
```

For a more explicit change, use `setVarDump()`:

```php
Data::setVarDump();       // true
Data::setVarDump(true);   // true
Data::setVarDump(false);  // false
```

## Methods

### `setVarDump(bool $useVarDump = true): void`

Changes the class-wide dump mode.

| Parameter | Type | Default | Description |
| --- | --- | --- | --- |
| `$useVarDump` | `bool` | `true` | `true` enables `var_dump()`; `false` enables `print_r()`. |

```php
Data::setVarDump(false);
```

### `display(mixed $value = "", string $tag = "pre", ?string $cssClass = null, ?bool $useVarDump = null): string`

Formats a value with `print_r()` or `var_dump()` inside an HTML element and returns the complete markup as a string.

| Parameter | Type | Default | Description |
| --- | --- | --- | --- |
| `$value` | `mixed` | `""` | Any PHP value to display. |
| `$tag` | `string` | `"pre"` | Supported HTML element: `pre`, `div`, `code`, `p`, or `span`. Matching is case-insensitive. |
| `$cssClass` | `string\|null` | `null` | Optional CSS class attribute value. |
| `$useVarDump` | `bool\|null` | `null` | Per-call override. `true` selects `var_dump()`; `false` or `null` leave it to the class-wide setting. |

Returns HTML in this form:

```html
<pre>
Array
(
    [0] => red
)
</pre>
```

Examples:

```php
echo Data::display($pageTree);
echo Data::display($pageTree, "code", "debug-output");
echo Data::display($value, "div", null, true);
```

The array key, object, scalar, and mixed-value behavior is delegated to `print_r()` or `var_dump()`.

### `displayDev(mixed $value = "", string $tag = "pre", ?string $cssClass = null, ?bool $useVarDump = null): string`

Works like `display()`, but adds the calling file and line as a location header.

```php
echo Data::displayDev($result, "code", "debug-output");
```

A value from a source file under `WB_PATH` is displayed with `~` in place of the WBCE installation path:

```html
<code class="debug-output">
<b>Location: ~/modules/example/call.php ->Line 42</b>
<br>
<!-- formatted value -->
</code>
```

If the backtrace has no file name, the location is `<none>`.

## Dump mode precedence

The effective dump mode is the logical OR of the class setting and the per-call setting:

```php
Data::setVarDump(false);
Data::display($value, "pre", null, false); // print_r()
Data::display($value, "pre", null, true);  // var_dump()

Data::setVarDump(true);
Data::display($value, "pre", null, false); // var_dump()
```

In other words, a per-call `false` does not disable `var_dump()` while `Data::$useVarDump` is `true`.

## NULL values

Both display methods replace `null` with the text:

```text
The value is NULL!
```

## HTML and tag safety

The CSS class is HTML-escaped with `htmlspecialchars()`. The tag name is case-insensitive and restricted to:

- `pre`
- `div`
- `code`
- `p`
- `span`

An unsupported tag throws `InvalidArgumentException`:

| Method | Exception code |
| --- | --- |
| `display()` | `40088` |
| `displayDev()` | `40090` |

```php
try {
    echo Data::display($value, "table");
} catch (\InvalidArgumentException $error) {
    // The tag is not supported.
}
```

## Examples

### Debug an array

```php
$pages = [
    ['page_id' => 1, 'page_title' => 'Home'],
    ['page_id' => 2, 'page_title' => 'About'],
];

echo Data::display($pages);
```

### Use a paragraph with a CSS class

```php
echo Data::display($message, "p", "debug-message");
```

### Temporarily enable `var_dump()`

```php
Data::setVarDump(false);
echo Data::display($object);                 // print_r()
echo Data::display($object, "pre", null, true); // var_dump()
```

### Display a call location

```php
echo Data::displayDev($result, "div", "debug-output");
```

## Requirements

- PHP 8.4.x (the source header recommends PHP 8.3 for compatibility)
- WBCE 1.6.x

`displayDev()` uses `WB_PATH`, so the WBCE runtime must define that constant.

## Related tests

The behavior of this class is covered by `tests/DataTest.php`.
