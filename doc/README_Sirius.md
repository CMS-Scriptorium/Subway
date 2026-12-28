# Sirius SQLite wrapper

`Subway\core\sql\Sirius` is a small convenience wrapper around PHP's built-in `SQLite3` class. It adds parameter binding for `fetchAll()` and helpers for listing tables and inspecting table columns. Since it extends `SQLite3`, the native SQLite3 methods are also available.

The SQLite3 PHP extension must be enabled. The constructor opens the database file, creating it by default when it does not exist.

## Creating a connection

```php
use Subway\core\sql\Sirius;

$db = new Sirius(__DIR__ . '/data.sqlite');

try {
    $db->exec(
        'CREATE TABLE IF NOT EXISTS notes (
            id INTEGER PRIMARY KEY,
            title TEXT NOT NULL
        )'
    );
} finally {
    $db->close();
}
```

The constructor accepts the database file path, SQLite3 open flags, and an optional encryption key:

```php
new Sirius($dbFile, $flags, $encryptionKey);
```

The defaults are `SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE` and an empty key.

## `fetchAll()`

```php
public function fetchAll(string $query, array $params = []): array
```

Executes a prepared statement and returns its rows as an indexed array of associative arrays. Use named or positional placeholders for values; do not interpolate values into SQL.

### Named parameters

Parameter array keys can include a SQLite prefix (`:`, `@`, or `$`) or omit it. Sirius adds `:` when a named key has no prefix.

```php
$rows = $db->fetchAll(
    'SELECT id, title FROM notes WHERE title = :title',
    ['title' => 'Meeting notes']
);
```

### Positional parameters

A numerically indexed parameter array is bound to positional placeholders in order, starting at SQLite parameter index 1.

```php
$rows = $db->fetchAll(
    'SELECT id, title FROM notes WHERE id = ?',
    [12]
);
```

Supported parameter values are `null`, booleans, integers, floats, and strings. They are bound using the corresponding SQLite3 type; booleans are stored as integers. Unsupported PHP values (such as arrays or objects) raise `InvalidArgumentException`.

`fetchAll()` returns `[]` when a successful statement produces no rows (or no result set). Preparation and binding failures throw `RuntimeException`; execution failures throw `SiriusExecutionException`, a subtype of `RuntimeException`. Unsupported PHP parameter types throw `InvalidArgumentException`.

Catch execution failures specifically when needed:

```php
use Subway\core\sql\SiriusExecutionException;

try {
    $db->fetchAll('INSERT INTO notes (title) VALUES (:title)', ['title' => 'Draft']);
} catch (SiriusExecutionException $error) {
    // Handle a statement that could not be executed.
}
```

## Other Sirius methods

| Method | Description |
| --- | --- |
| `listTables(): array` | Returns table names in alphabetical order, excluding SQLite's `sqlite_sequence` table. |
| `getTableInfo(string $tablename): array` | Returns the rows from SQLite's `PRAGMA table_info` for the named table. The identifier is quoted and embedded double quotes are escaped. |
| `lastInsertID(): int` | Returns SQLite's last inserted row ID (`lastInsertRowID()`). |
| `insert(string $table, array $values): bool` | Builds an `INSERT` statement and binds the supplied values. Currently returns `true` without reporting whether the insert succeeded. |
| `update(string $table, array $values, string $where = ''): bool` | Builds an `UPDATE` statement and binds the supplied values. Currently returns `true` without reporting whether the update succeeded. |
| `delete(string $table, string $where = ''): bool` | Executes a `DELETE` statement. Currently returns `true` without reporting whether the delete succeeded. |

Example table inspection:

```php
$tables = $db->listTables();
$columns = $db->getTableInfo('notes');
```

## SQL and identifier safety

Bind values with `fetchAll()` rather than concatenating them into SQL. The table and column names supplied to `insert()` and `update()` are interpolated into the query, not bound parameters; use only trusted identifiers. The `$where` arguments for `update()` and `delete()` are raw SQL fragments and are not parameterized. Do not include untrusted input in them.

`insert()`, `update()`, and `delete()` currently report `true` even if the underlying SQL fails. Use native `SQLite3` methods such as `prepare()` and `execute()` directly when the caller needs to inspect execution errors or affected rows.
