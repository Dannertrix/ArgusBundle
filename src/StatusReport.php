<?php

namespace Dannertrix\ArgusBundle;

use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ConnectionRegistry;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpKernel\Kernel;

/**
 * Never add secrets, error messages or other values of the configuration: they would leave the application.
 */
final readonly class StatusReport
{
    /** Argus rejects a report with another format. */
    private const FORMAT = 1;

    public function __construct(
        private InstalledPackages $packages,
        private ?ConnectionRegistry $doctrine,
        private ?LoggerInterface $logger,
        private string $environment,
        private bool $debug,
        private string $projectDir,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function create(): array
    {
        return [
            'argus' => self::FORMAT,
            'php' => \PHP_VERSION,
            'symfony' => Kernel::VERSION,
            'environment' => $this->environment,
            'debug' => $this->debug,
            'database' => $this->isDatabaseReachable(),
            'disk' => $this->getDisk(),
        ] + ($this->packages->find() ?? []);
    }

    /**
     * @return bool|null null without a database
     */
    private function isDatabaseReachable(): ?bool
    {
        $isReachable = null;
        foreach ($this->doctrine?->getConnections() ?? [] as $name => $connection) {
            if (!$connection instanceof Connection) {
                continue;
            }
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
     * @return array{free: int, total: int}|null null if the hosting provider has disabled the functions
     */
    private function getDisk(): ?array
    {
        $free = \function_exists('disk_free_space') ? @disk_free_space($this->projectDir) : false;
        $total = \function_exists('disk_total_space') ? @disk_total_space($this->projectDir) : false;

        return $free !== false && $total ? ['free' => (int) $free, 'total' => (int) $total] : null;
    }
}
