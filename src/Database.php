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
    }
}
