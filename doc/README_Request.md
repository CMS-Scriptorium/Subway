# Request

`Subway\core\Request` reads, normalizes, and optionally validates values from PHP's request-related superglobals. The class is a singleton and uses `$_POST`, `$_GET`, `$_REQUEST`, `$_SESSION`, `$_SERVER`, or `$_ENV` as its lookup sources.

**Namespace:** `Subway\core`  
**Package:** `Subway`  
**Version:** `0.1.3`  
**License:** CC BY-SA 4.0

## Import

```php
use Subway\core\Request;
```

## Singleton access

The constructor is protected. Obtain the shared instance with `getInstance()`:

```php
$request = Request::getInstance();
```

`getInstance()` is provided by the `Subway\core\traits\Singleton` trait.

## Constants

| Constant | Lookup source | PHP global |
| --- | --- | --- |
| `Request::USE_POST` | Post data | `$_POST` |
| `Request::USE_GET` | Query-string data | `$_GET` |
| `Request::USE_REQUEST` | Combined request data | `$_REQUEST` |
| `Request::USE_SESSION` | Session data | `$_SESSION` |
| `Request::USE_SERVER` | Server and execution data | `$_SERVER` |
| `Request::USE_ENV` | Environment variables | `$_ENV` |

## Method

### `getInstance(): static`

Returns the singleton instance for the calling class.

```php
$request = Request::getInstance();
```

The trait stores the instance in the public static property `$instance`. The constructor is protected and performs no setup.

### `getValue(string $where, string $name, string $type, mixed $default, array $options = []): mixed`

Reads `$name` from the selected lookup source and normalizes or validates it according to `$type`. If the name is missing, or if the value does not match the requested scalar type, `$default` is returned.

| Parameter | Type | Default | Description |
| --- | --- | --- | --- |
| `$where` | `string` | Required | One of the `USE_*` constants. |
| `$name` | `string` | Required | Key to read from the selected superglobal. |
| `$type` | `string` | Required | Conversion or validation type. Matching is case-insensitive for the built-in conversions. |
| `$default` | `mixed` | Required | Value returned when the key is missing or validation fails. |
| `$options` | `array` | `[]` | Optional range, padding, pattern, allowed-tag, or default behavior. |

Returns the normalized value or `$default`.

```php
$id = Request::getInstance()->getValue(
    Request::USE_GET,
    'id',
    'integer',
    0,
    ['min' => 1, 'max' => 999]
);
```

## Supported types

| Type name | Behavior |
| --- | --- |
| `i`, `int`, `int+`, `i+`, `integer`, `integer+` | Converts numeric values with `intval()`; otherwise returns `$default`. |
| `s`, `str`, `strip`, `string` | Accepts strings, removes HTML tags, and HTML-escapes the result. Otherwise returns `$default`. |
| `email` | Trims the value and validates it with `FILTER_VALIDATE_EMAIL`. Invalid values return `$default`. |
| Any other string | Leaves the value unchanged. |

The `strip` type is different when used with options: `testValue()` initially strips all tags, then `handleOptions()` may apply `allowed` tags through `strip_tags()`.

## Options

Options are applied only when the returned value is not identical to `$default`.

### Integer options

Integer option handling is available for the exact lowercase or mixed-case `i`, `int`, and `integer` type strings. It does not dispatch `int+`, `i+`, or `integer+` because option handling uses the original type string.

| Option | Description |
| --- | --- |
| `min` | Integer minimum. Values below the minimum become `options['default']` or `$default`. |
| `max` | Integer maximum. Values above the maximum become `options['default']` or `$default`. |
| `default` | Replacement value used instead of `$default` for range failures. |

```php
$page = $request->getValue(
    Request::USE_GET,
    'page',
    'integer',
    1,
    ['min' => 1, 'max' => 100, 'default' => 1]
);
```

### String options

String range handling is available for `s` and `string`.

| Option | Description |
| --- | --- |
| `max` | Maximum length. The value is truncated with `substr()`. |
| `min` | Minimum length. The value is padded to reach this length. |
| `fill` | String used as padding; defaults to a space. |
| `prepend` | When `true`, padding is inserted before the value. Otherwise it is appended. |
| `default` | When truthy, replaces the value with `$default`. |

```php
$name = $request->getValue(
    Request::USE_POST,
    'name',
    'string',
    'Anonymous',
    ['max' => 40]
);
```

### Tag filtering

For type `strip`, the `allowed` option is passed to `strip_tags()`:

```php
$html = $request->getValue(
    Request::USE_POST,
    'content',
    'strip',
    '',
    ['allowed' => '<p><a><i>']
);
```

### Regular expressions

For type `regexpr`, provide a `pattern` accepted by `preg_match()`:

| Option | Description |
| --- | --- |
| `pattern` | Regex pattern, including delimiters. |
| `default` | Replacement value when the regex produces no match; otherwise `$default`. |

```php
$slug = $request->getValue(
    Request::USE_POST,
    'slug',
    'regexpr',
    '',
    ['pattern' => '~^[a-z0-9-]+$~', 'default' => 'default-slug']
);
```

### Email options

Email values are validated once in `testValue()`. Email option handling can revalidate the value and use an option-level fallback:

```php
$email = $request->getValue(
    Request::USE_POST,
    'email',
    'email',
    '',
    ['default' => 'invalid@example.invalid']
);
```

## Lookup behavior

- A missing key returns `$default` without throwing an exception.
- The lookup source can be selected with a `USE_*` constant or with a matching string such as `"post"` or `"get"`.
- `$_REQUEST`, `$_SESSION`, `$_SERVER`, and `$_ENV` may contain values managed by PHP or the application runtime.
- An unsupported `$where` value is fatal: `Request` calls `trigger_error()`, prints `ERROR: Unsupported lookup: <value>`, and terminates with `die()`.

## Examples

### Read an integer query parameter

```php
$id = Request::getInstance()->getValue(
    Request::USE_GET,
    'id',
    'integer',
    0,
    ['min' => 1]
);
```

### Read and sanitize a POST string

```php
$title = Request::getInstance()->getValue(
    Request::USE_POST,
    'title',
    'string',
    '',
    ['max' => 120]
);
```

### Read a session value

```php
$userId = Request::getInstance()->getValue(
    Request::USE_SESSION,
    'user_id',
    'integer',
    0
);
```

### Validate an email address

```php
$email = Request::getInstance()->getValue(
    Request::USE_POST,
    'email',
    'email',
    ''
);
```

## Traits

`Request` composes functionality from two traits:

- `Subway\core\traits\RequestNumbers` provides integer range handling.
- `Subway\core\traits\RequestStrings` provides string range, regular-expression, and email handling.

## Requirements

- PHP 8.4.x (the source header recommends PHP 8.3 for compatibility)
- WBCE 1.6.x

## Related tests

The behavior of this class is covered by `tests/RequestTest.php`.
