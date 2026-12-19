<?php

namespace Dannertrix\ArgusBundle\Tests;

use Dannertrix\ArgusBundle\Database;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\Migrations\Configuration\Connection\ExistingConnection;
use Doctrine\Migrations\Configuration\Migration\ConfigurationArray;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Persistence\ConnectionRegistry;
use PHPUnit\Framework\TestCase;

final class DatabaseTest extends TestCase
{
    public function testPendingMigrationsDontChangeTheDatabase(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $migration = new class($connection, new \Psr\Log\NullLogger()) extends AbstractMigration {
            public function up(\Doctrine\DBAL\Schema\Schema $schema): void
            {
            }
        };
        $factory = DependencyFactory::fromConnection(new ConfigurationArray(['migrations' => [$migration::class]]), new ExistingConnection($connection));

        self::assertSame(1, (new Database(null, $factory, null))->countPendingMigrations());
        self::assertSame([], $this->findTables($connection));
        self::assertNull((new Database(null, null, null))->countPendingMigrations());
    }

    public function testRollBack(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $doctrine = $this->createStub(ConnectionRegistry::class);
        $doctrine->method('getConnections')->willReturn(['default' => $connection]);

        $result = (new Database($doctrine, null, null))->rollBackAfter(static fn () => $connection->executeStatement('CREATE TABLE messages (id INT)') + 5);

        self::assertSame(5, $result);
        self::assertSame([], $this->findTables($connection));
        self::assertFalse($connection->isTransactionActive());
    }

    /**
     * @return list<string>
     */
    private function findTables(Connection $connection): array
    {
        return $connection->fetchFirstColumn("SELECT name FROM sqlite_master WHERE type = 'table'");
    }
}
