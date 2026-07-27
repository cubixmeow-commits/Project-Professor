<?php

declare(strict_types=1);

namespace Professor;

use PDO;

final class Database
{
    private PDO $pdo;

    public function __construct(?string $path = null)
    {
        $path ??= APP_ROOT . '/data/professor.sqlite';
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create the data directory.');
        }

        $this->pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->migrate();
    }

    public function connection(): PDO
    {
        return $this->pdo;
    }

    private function migrate(): void
    {
        $schema = file_get_contents(APP_ROOT . '/database/schema.sql');
        if ($schema === false) {
            throw new \RuntimeException('Unable to read the database schema.');
        }
        $this->pdo->exec($schema);

        // Additive column migrations for databases created by an earlier schema.
        // CREATE TABLE IF NOT EXISTS never alters an existing table, so columns
        // added after V1 are backfilled here, guarded so re-running is safe.
        $this->addColumnIfMissing('projects', 'frameworks_json', "TEXT NOT NULL DEFAULT '[]'");
        $this->addColumnIfMissing('projects', 'analysis_scope', 'TEXT');
    }

    private function addColumnIfMissing(string $table, string $column, string $definition): void
    {
        $statement = $this->pdo->query('PRAGMA table_info(' . $table . ')');
        $existing = $statement === false ? [] : array_column($statement->fetchAll(), 'name');
        if (!in_array($column, $existing, true)) {
            $this->pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $definition);
        }
    }
}
