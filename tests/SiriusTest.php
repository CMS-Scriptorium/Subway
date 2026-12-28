<?php

declare(strict_types=1);

namespace Subway\Tests;

use PHPUnit\Framework\TestCase;
use Subway\core\sql\Sirius;
use Subway\core\sql\SiriusExecutionException;

require_once __DIR__ . '/../core/sql/Sirius.php';
require_once __DIR__ . '/../core/sql/SiriusExecutionException.php';

class SiriusTest extends TestCase
{
    private Sirius $db;
    private string $databaseFile;

    protected function setUp(): void
    {
        $this->databaseFile = tempnam(sys_get_temp_dir(), 'subway-sirius-');
        $this->db = new Sirius($this->databaseFile);
    }

    protected function tearDown(): void
    {
        $this->db->close();
        @unlink($this->databaseFile);
    }

    public function testFetchAllSupportsNamedParametersAndNativeTypes(): void
    {
        $this->db->exec(
            'CREATE TABLE items (id INTEGER PRIMARY KEY, name TEXT, price REAL, active INTEGER)'
        );

        $statement = $this->db->prepare(
            'INSERT INTO items (name, price, active) VALUES (:name, :price, :active)'
        );
        $statement->bindValue(':name', 'Widget', SQLITE3_TEXT);
        $statement->bindValue(':price', 12.5, SQLITE3_FLOAT);
        $statement->bindValue(':active', true, SQLITE3_INTEGER);
        $statement->execute();

        $rows = $this->db->fetchAll(
            'SELECT id, name, price, active FROM items WHERE name = :name',
            ['name' => 'Widget']
        );

        $this->assertSame([
            ['id' => 1, 'name' => 'Widget', 'price' => 12.5, 'active' => 1],
        ], $rows);
        $this->assertSame(1, $this->db->lastInsertID());
    }

    public function testFetchAllSupportsPositionalParameters(): void
    {
        $this->db->exec('CREATE TABLE items (id INTEGER PRIMARY KEY, name TEXT)');
        $this->db->exec("INSERT INTO items (name) VALUES ('Widget')");

        $rows = $this->db->fetchAll(
            'SELECT name FROM items WHERE id = ?',
            [1]
        );

        $this->assertSame([['name' => 'Widget']], $rows);
    }

    public function testListTablesExcludesSqliteSequence(): void
    {
        $this->db->exec('CREATE TABLE zebra (id INTEGER PRIMARY KEY AUTOINCREMENT)');
        $this->db->exec('CREATE TABLE alpha (id INTEGER)');

        $this->assertSame(['alpha', 'zebra'], $this->db->listTables());
    }

    public function testGetTableInfoSafelyHandlesQuotedTableName(): void
    {
        $this->db->exec('CREATE TABLE "odd""name" (value TEXT)');

        $rows = $this->db->getTableInfo('odd"name');

        $this->assertCount(1, $rows);
        $this->assertSame('value', $rows[0]['name']);
    }

    public function testFetchAllThrowsForInvalidQuery(): void
    {
        try {
            $this->db->fetchAll('SELECT * FROM missing_table');
            $this->fail('Expected invalid SQL to throw.');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('Unable to prepare statement', $error->getMessage());
        }
    }

    public function testFetchAllThrowsSiriusExecutionExceptionWhenExecutionFails(): void
    {
        $this->db->exec('CREATE TABLE items (id INTEGER PRIMARY KEY)');
        $this->db->exec('INSERT INTO items (id) VALUES (1)');

        $this->expectException(SiriusExecutionException::class);
        $this->db->fetchAll('INSERT INTO items (id) VALUES (1)');
    }

    public function testFetchAllReturnsEmptyArrayWhenQueryHasNoRows(): void
    {
        $this->db->exec('CREATE TABLE items (id INTEGER)');

        $this->assertSame([], $this->db->fetchAll('SELECT id FROM items'));
    }

    public function testFetchAllDoesNotRepeatStatementsWithoutResultColumns(): void
    {
        $this->db->exec('CREATE TABLE items (id INTEGER)');

        $this->assertSame([], $this->db->fetchAll('INSERT INTO items (id) VALUES (1)'));
        $this->assertSame(1, $this->db->querySingle('SELECT COUNT(*) FROM items'));
    }
}
