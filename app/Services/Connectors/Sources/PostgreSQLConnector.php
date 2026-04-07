<?php

namespace App\Services\Connectors\Sources;

use App\Services\Connectors\Contracts\SourceConnector;
use Exception;
use Generator;
use PDO;
use PDOException;

class PostgreSQLConnector implements SourceConnector
{
    protected ?PDO $connection = null;

    /**
     * Test the connection with the provided credentials.
     */
    public function testConnection(array $credentials): bool
    {
        try {
            $pdo = $this->createConnection($credentials);

            // Test with a simple query
            $pdo->query('SELECT 1');

            return true;
        } catch (PDOException $e) {
            throw new Exception("PostgreSQL connection failed: " . $e->getMessage());
        }
    }

    /**
     * Discover the schema of the PostgreSQL database.
     */
    public function discoverSchema(array $credentials): array
    {
        $pdo = $this->createConnection($credentials);
        $schema = $credentials['database'] ?? 'public';

        // Query to get all tables and their columns
        $query = "
            SELECT
                t.table_name,
                c.column_name,
                c.data_type,
                c.is_nullable,
                c.column_default
            FROM
                information_schema.tables t
            JOIN
                information_schema.columns c
                ON t.table_name = c.table_name
            WHERE
                t.table_schema = :schema
                AND t.table_type = 'BASE TABLE'
            ORDER BY
                t.table_name, c.ordinal_position
        ";

        $stmt = $pdo->prepare($query);
        $stmt->execute(['schema' => $schema]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Group columns by table
        $tables = [];
        foreach ($results as $row) {
            $tableName = $row['table_name'];

            if (! isset($tables[$tableName])) {
                $tables[$tableName] = [
                    'name' => $tableName,
                    'columns' => [],
                ];
            }

            $tables[$tableName]['columns'][] = [
                'name' => $row['column_name'],
                'type' => $row['data_type'],
                'nullable' => $row['is_nullable'] === 'YES',
                'default' => $row['column_default'],
            ];
        }

        return array_values($tables);
    }

    /**
     * Extract data from PostgreSQL using a query.
     * Yields batches of records for memory efficiency.
     */
    public function extractData(array $credentials, string $query, int $batchSize = 1000): Generator
    {
        $pdo = $this->createConnection($credentials);

        // Set fetch mode to return associative arrays
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        try {
            $stmt = $pdo->prepare($query);
            $stmt->execute();

            $batch = [];
            $count = 0;

            while ($row = $stmt->fetch()) {
                $batch[] = $row;
                $count++;

                // Yield batch when it reaches the batch size
                if ($count >= $batchSize) {
                    yield $batch;
                    $batch = [];
                    $count = 0;
                }
            }

            // Yield remaining records
            if (! empty($batch)) {
                yield $batch;
            }
        } catch (PDOException $e) {
            throw new Exception("PostgreSQL query failed: " . $e->getMessage());
        }
    }

    /**
     * Get the connector type identifier.
     */
    public function getType(): string
    {
        return 'postgresql';
    }

    /**
     * Get the required credential fields.
     */
    public function getRequiredCredentials(): array
    {
        return [
            'host',
            'port',
            'database',
            'username',
            'password',
        ];
    }

    /**
     * Create a PDO connection to PostgreSQL.
     */
    protected function createConnection(array $credentials): PDO
    {
        $this->validateCredentials($credentials);

        $host = $credentials['host'];
        $port = $credentials['port'] ?? 5432;
        $database = $credentials['database'];
        $username = $credentials['username'];
        $password = $credentials['password'];

        // Build DSN with optional SSL mode
        $dsn = "pgsql:host={$host};port={$port};dbname={$database}";

        if (isset($credentials['sslmode'])) {
            $dsn .= ";sslmode={$credentials['sslmode']}";
        }

        try {
            $pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => $credentials['timeout'] ?? 30,
            ]);

            return $pdo;
        } catch (PDOException $e) {
            throw new Exception("Failed to connect to PostgreSQL: " . $e->getMessage());
        }
    }

    /**
     * Validate that all required credentials are present.
     */
    protected function validateCredentials(array $credentials): void
    {
        foreach ($this->getRequiredCredentials() as $field) {
            // Password can be empty for trust authentication
            if ($field === 'password') {
                if (! array_key_exists($field, $credentials)) {
                    throw new Exception("Missing required credential: {$field}");
                }
            } else {
                if (! isset($credentials[$field]) || empty($credentials[$field])) {
                    throw new Exception("Missing required credential: {$field}");
                }
            }
        }
    }
}
