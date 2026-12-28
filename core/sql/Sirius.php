<?php

declare(strict_types=1);

/**
 * @package         Subway
 * @version         0.1.2
 * @authors         Kant (Aldus)
 * @license         CC BY-SA 4.0
 * @license_terms   https://creativecommons.org/licenses/by-sa/4.0/
 * @platform        WBCE 1.6.x
 * @requirements    PHP 8.4.x (8.3 recommented)
 */

namespace Subway\core\sql;

/**
 * For details abount SQLite3 see
 *
 * See: https://www.php.net/manual/de/class.sqlite3.php
 * See: https://www.sqlite.org/docs.html
 */
use SQLite3;
use InvalidArgumentException;
use SQLite3Result;
use SQLite3Stmt;

class Sirius extends SQLite3
{
    /**
     * Constructor of the class.
     *
     * @param string    $dbFile
     * @param int       $flags
     * @param string    $encryptionKey
     */
    #[Override]
    public function __construct(
        string  $dbFile,
        int     $flags = SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE,
        string  $encryptionKey = ""
    ){
        // call the constructor of the parent
        $this->open($dbFile, $flags, $encryptionKey);
    }

    /**
     *
     * @param string $query
     * @return array
     */
    public function fetchAll(string $query, array $params = []): array
    {
        $stmt = $this->prepare($query);
        if (!$stmt instanceof SQLite3Stmt)
        {
            throw new SiriusExecutionException(sprintf(
                "[Sirius] Unable to prepare statement [%d]: %s",
                $this->lastErrorCode(),
                $this->lastErrorMsg()
            ));
        }

        try {
            $position = 1;
            foreach ($params as $key => $value) {
                $parameter = is_int($key)
                    ? $position
                    : self::prepareKey($key);

                if (!$stmt->bindValue($parameter, $value, $this->getSqliteType($value))) {
                    throw new SiriusExecutionException(sprintf(
                        "[Sirius] Unable to bind parameter [%s] [%d]: %s",
                        (string) $parameter,
                        $this->lastErrorCode(),
                        $this->lastErrorMsg()
                    ));
                }

                $position++;
            }

            $result = $stmt->execute();
            if ($result === false) {
                throw new SiriusExecutionException(sprintf(
                    "[Sirius] Unable to execute statement [%d]: %s",
                    $this->lastErrorCode(),
                    $this->lastErrorMsg()
                ));
            }

            if (!$result instanceof SQLite3Result) {
                return [];
            }

            try {
                return self::getRows($result);
            } finally {
                $result->finalize();
            }
        }
        catch(SiriusExecutionException $e){
            echo $e;
        }
        finally {
            if (method_exists($stmt, 'close')) {
                $stmt->close();
            }
        }
    }

    /**
     * Get an indexed list of the tablenames (without the 'sqlite_sequence').
     *
     * @return array
     */
    public function listTables(): array
    {
        $retVal = [];
        $result = $this->fetchAll(
            "SELECT name FROM sqlite_master
             WHERE type = 'table' AND name <> :excluded
             ORDER BY name",
            ['excluded' => 'sqlite_sequence']
        );
        foreach ($result as $temp)
        {
            $retVal[] = $temp['name'];
        }
        return $retVal;
    }

    /**
     * Get a list if the details of the fields of a given table.
     *
     * @param   string $tablename
     * @return  array
     */
    public function getTableInfo(string $tablename): array
    {
        $quotedTableName = '"' . str_replace('"', '""', $tablename) . '"';
        return $this->fetchAll('PRAGMA table_info(' . $quotedTableName . ')');
    }

    /**
     * Returns the lastInsertRowID().
     *
     * @return int
     */
    public function lastInsertID(): int
    {
        return $this->lastInsertRowID();
    }

    /**
     * Insert a row.
     *
     * @param string    $table  A valid tablename.
     * @param array     $values An asssoc array with the values to insert.
     * @return bool     At this time always true.
     */
    public function insert(string $table, array $values): bool
    {
        $keys = array_keys($values);
        $query = "INSERT INTO `" . $table . "` (`"
            . implode("`, `", $keys) . "`) VALUES (:"
            . implode(", :", $keys) . ");";

        $this->fetchAll($query, $values);

        return true;
    }

    /**
     * Update a row.
     *
     * @param string    $table
     * @param array     $values
     * @param string    $where
     * @return bool
     */
    public function update(string $table, array $values, string $where = ""): bool
    {
        $query = "UPDATE `" . $table . "` SET ";
        $query .= implode(", ", array_map(fn($field) => "`" . $field . "` = :" . $field, array_keys($values)));
        
        if (!empty($where))
        {
            $query .= " WHERE " . $where;
        }

        $this->fetchAll($query, $values);
        
        return true;
    }

    /**
     * Delete a row.
     *
     * @param string $table
     * @param string $where
     * @return bool
     */
    public function delete(string $table, string $where = ""): bool
    {
        $query = "DELETE FROM `".$table."`";
        if (!empty($where))
        {
            $query .= " WHERE ".$where;
        }
        $this->query($query);

        return true;
    }

    /**
     * Part 1.1
     * @param string $key
     * @return string
     */
    public static function prepareKey(string $key): string
    {
        return self::testKey($key) ? $key : ':' . $key;
    }

    /**
     * Part 1.2
     * @param string $key
     * @return bool
     */
    public static function testKey(string $key): bool
    {
        $lookUp = [':','@','$'];
        foreach ($lookUp as $term)
        {
            if (str_starts_with($key, $term))
            {
                return true;
            }
        }
        return false;
    }

    public static function getRows(SQLite3Result $result): array
    {
        $rows = [];
        if ($result->numColumns() === 0) {
            return $rows;
        }

        while (($row = $result->fetchArray(SQLITE3_ASSOC)) !== false) {
            $rows[] = $row;
        }
        return $rows;
    }

    /**
     * Resolve a PHP value to its corresponding SQLite3 binding type.
     */
    private function getSqliteType(mixed $value): int
    {
        return match (true) {
            $value === null => SQLITE3_NULL,
            is_int($value) || is_bool($value) => SQLITE3_INTEGER,
            is_float($value) => SQLITE3_FLOAT,
            is_string($value) => SQLITE3_TEXT,
            default => throw new InvalidArgumentException(
                'Unsupported SQLite3 parameter type: ' . get_debug_type($value)
            ),
        };
    }
}
