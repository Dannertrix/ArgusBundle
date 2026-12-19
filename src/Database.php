<?php

namespace Dannertrix\ArgusBundle;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Persistence\ConnectionRegistry;
use Psr\Log\LoggerInterface;

final readonly class Database
{
    public function __construct(
        private ?ConnectionRegistry $doctrine,
        private ?DependencyFactory $migrations,
        private ?LoggerInterface $logger,
    ) {
    }

    /**
     * @return bool|null null without a database
     */
    public function isReachable(): ?bool
    {
        $isReachable = null;
        foreach ($this->getConnections() as $name => $connection) {
            try {
                $connection->executeQuery($connection->getDatabasePlatform()->getDummySelectSQL())->free();
                $isReachable ??= true;
            } catch (\Throwable $e) {
                $isReachable = false;
                $this->logger?->error('Argus can\'t reach the database connection "{name}".', ['name' => $name, 'exception' => $e]);
            }
        }

        return $isReachable;
    }

    /**
     * @return array{name: string, version: string}|null of the default connection
     */
    public function getServer(): ?array
    {
        try {
            $connection = $this->getConnections()[$this->doctrine?->getDefaultConnectionName()] ?? null;
            $platform = $connection?->getDatabasePlatform();
            [$name, $sql] = match (true) {
                $platform instanceof AbstractMySQLPlatform => ['MySQL', 'SELECT VERSION()'],
                $platform instanceof PostgreSQLPlatform => ['PostgreSQL', 'SHOW server_version'],
                $platform instanceof SQLitePlatform => ['SQLite', 'SELECT sqlite_version()'],
                default => [null, null],
            };
            if (null === $sql) {
                return null;
            }
            $version = (string) $connection->fetchOne($sql);
        } catch (\Throwable $e) {
            $this->logger?->error('Argus can\'t read the version of the database.', ['exception' => $e]);

            return null;
        }

        // For example "11.8.6-MariaDB-ubu2404" or "16.4 (Debian 16.4-1)"
        return preg_match('/\d+(\.\d+)+/', $version, $matches) ? ['name' => false !== stripos($version, 'mariadb') ? 'MariaDB' : $name, 'version' => $matches[0]] : null;
    }

    /**
     * @return int|null null without Doctrine Migrations
     */
    public function countPendingMigrations(): ?int
    {
        try {
            return $this->migrations?->getMigrationStatusCalculator()->getNewMigrations()->count();
        } catch (\Throwable $e) {
            $this->logger?->error('Argus can\'t count the pending migrations.', ['exception' => $e]);

            return null;
        }
    }

    /**
     * Runs a callback that must not change the database.
     *
     * @template T
     *
     * @param callable(): T $callback
     *
     * @return T
     */
    public function rollBackAfter(callable $callback): mixed
    {
        $started = [];
        try {
            foreach ($this->getConnections() as $connection) {
                $connection->beginTransaction();
                $started[] = $connection;
            }

            return $callback();
        } finally {
            foreach ($started as $connection) {
                $connection->rollBack();
            }
        }
    }

    /**
     * @return array<string, Connection>
     */
    private function getConnections(): array
    {
        return array_filter($this->doctrine?->getConnections() ?? [], static fn (object $connection) => $connection instanceof Connection);
    }
}
