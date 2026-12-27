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
        $retVal = [];

        $stmt = $this->prepare($query);

        if (!$stmt)
        {
            echo sprintf(
                "Sirius - Error (sqlite3) [%d]: %s",
                $this->lastErrorCode(),
                $this->lastErrorMsg()
            );

            return $retVal;
        }
        $numOfparams = $stmt->paramCount();
        if (!is_null($numOfparams))
        {
            foreach ($params as $key =>$value)
            {
                $stmt->bindValue(':'.$key, $value, SQLITE3_TEXT);
            }
        }
        $result = $stmt->execute();
        
        $lastErrorCode = $this->lastErrorCode();
        if ($lastErrorCode == 0)
        {
            while ($row = $result->fetchArray(SQLITE3_ASSOC))
            {
                $retVal[] = $row;
            }
        } else
        {
            echo sprintf(
                    "Sirius - Error (sqlite3) [%d]: %s",
                    $lastErrorCode,
                    $this->lastErrorMsg()
            );
        }
        return $retVal;
    }

    /**
     * Get an indexed list of the tablenames (without the 'sqlite_sequence').
     * 
     * @return array
     */
    public function listTables(): array
    {
        $retVal = [];
        $result = $this->fetchAll("SELECT name FROM sqlite_master WHERE type='table' AND `name` <> 'sqlite_sequence'");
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
        $result = $this->fetchAll("PRAGMA table_info('" . $tablename . "')");

        return $result;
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
}